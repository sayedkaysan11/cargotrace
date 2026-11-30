<?php

namespace App\Services;

use App\Models\ExternalNewsArticle;
use App\Models\ExternalNewsSource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class ExternalNewsService
{
    private array $recentTitles = [];

    private bool $recentTitlesLoaded = false;

    /**
     * Fetch each configured publisher independently so one failing provider
     * never prevents the other sources from updating.
     *
     * @return array{successful: list<string>, failed: array<string, string>, imported: int}
     */
    public function sync(): array
    {
        $successful = [];
        $failed = [];
        $imported = 0;
        $imageLookups = 0;

        foreach (config('news.feeds', []) as $feed) {
            if (($feed['enabled'] ?? true) !== true) {
                continue;
            }

            $result = $this->syncRssSource($feed, $imageLookups);
            $this->recordSource($feed['source'], 'rss', $feed['url'], true, $result);
            $this->recordResult($feed['source'], $result, $successful, $failed, $imported);
        }

        foreach (config('news.apis', []) as $provider => $api) {
            $configured = ($api['enabled'] ?? false) && filled($api['key'] ?? null);
            $endpoint = $api['url'];

            if (! $configured) {
                $this->recordSource($api['name'], 'api', $endpoint, false, null);

                continue;
            }

            $source = ExternalNewsSource::query()->where('name', $api['name'])->first();
            $intervalMinutes = max(15, (int) ($api['interval_minutes'] ?? 60));
            if ($source?->last_synced_at?->greaterThan(now()->subMinutes($intervalMinutes))) {
                continue;
            }

            $result = $this->syncApiSource($provider, $api, $imageLookups);
            if (isset($result['skipped'])) {
                continue;
            }

            $this->recordSource($api['name'], 'api', $endpoint, true, $result);
            $this->recordResult($api['name'], $result, $successful, $failed, $imported);
        }

        cache()->put('news_last_sync_at', now()->toIso8601String(), now()->addDays(30));
        cache()->put('news_last_sync_sources', $successful, now()->addDays(30));
        cache()->put('news_last_sync_failures', array_keys($failed), now()->addDays(30));
        Cache::forget('news:statistics');

        return ['successful' => $successful, 'failed' => $failed, 'imported' => $imported];
    }

    private function syncRssSource(array $feed, int &$imageLookups): array
    {
        try {
            $response = Http::accept('application/rss+xml, application/atom+xml, application/xml, text/xml')
                ->timeout(8)
                ->retry(1, 150)
                ->get($feed['url']);
            $response->throw();
            if (strlen($response->body()) > 5_000_000) {
                throw new RuntimeException('The feed response exceeded the size limit.');
            }

            $items = $this->parseFeed($response->body(), $feed['trusted_publishers_only'] ?? false);

            return ['imported' => $this->storeItems(array_slice($items, 0, 50), $feed['source'], $imageLookups)];
        } catch (Throwable $exception) {
            return ['error' => $exception->getMessage()];
        }
    }

    private function syncApiSource(string $provider, array $api, int &$imageLookups): array
    {
        try {
            if ($provider === 'gnews' && ! $this->reserveGNewsRequest()) {
                Log::notice('GNews daily request safety limit reached; request skipped.');

                return ['skipped' => true];
            }

            $request = Http::acceptJson()->timeout(10);
            if ($provider === 'gnews') {
                $request = $request->withOptions(['allow_redirects' => false]);
            } else {
                $request = $request->retry(1, 250);
            }

            $response = $request->get($api['url'], $this->apiParameters($provider, $api));
            $response->throw();
            if (strlen($response->body()) > 2_000_000) {
                throw new RuntimeException('The API response exceeded the size limit.');
            }

            $items = $this->parseApiResponse($provider, $response->json());

            return ['imported' => $this->storeItems(array_slice($items, 0, 50), $api['name'], $imageLookups)];
        } catch (Throwable $exception) {
            $message = str_replace(
                [(string) $api['key'], urlencode((string) $api['key']), rawurlencode((string) $api['key'])],
                '[redacted]',
                $exception->getMessage(),
            );

            return ['error' => Str::limit($message, 250, '')];
        }
    }

    private function reserveGNewsRequest(): bool
    {
        return DB::transaction(function (): bool {
            $now = now('UTC');
            $usageDate = $now->toDateString();

            DB::table('external_news_api_usage')->upsert([
                [
                    'provider' => 'gnews',
                    'usage_date' => $usageDate,
                    'requests' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ], ['provider', 'usage_date'], ['updated_at']);

            return DB::table('external_news_api_usage')
                ->where('provider', 'gnews')
                ->where('usage_date', $usageDate)
                ->where('requests', '<', 90)
                ->increment('requests', 1, ['updated_at' => $now]) === 1;
        });
    }

    private function apiParameters(string $provider, array $api): array
    {
        $query = match ($provider) {
            'gnews' => [
                'q' => 'logistics OR shipping OR maritime OR "supply chain" OR ports',
                'lang' => 'en',
                'max' => 10,
                'sortby' => 'publishedAt',
            ],
            'newsdata' => [
                'q' => 'logistics OR shipping OR maritime OR supply chain OR ports',
                'language' => 'en',
                'size' => 10,
            ],
            'newsapi' => [
                'q' => 'logistics OR shipping OR maritime OR "supply chain" OR ports',
                'language' => 'en',
                'pageSize' => 20,
                'sortBy' => 'publishedAt',
            ],
            'guardian' => [
                'q' => 'logistics OR shipping OR maritime OR supply chain OR ports',
                'page-size' => 20,
                'order-by' => 'newest',
                'show-fields' => 'thumbnail,trailText',
            ],
            default => throw new RuntimeException('Unsupported news API provider.'),
        };

        $query[$api['key_parameter']] = $api['key'];

        return $query;
    }

    private function parseApiResponse(string $provider, mixed $payload): array
    {
        if (! is_array($payload)) {
            throw new RuntimeException('The API returned an invalid response.');
        }

        $entries = match ($provider) {
            'gnews' => $payload['articles'] ?? [],
            'newsdata' => $payload['results'] ?? [],
            'newsapi' => $payload['articles'] ?? [],
            'guardian' => $payload['response']['results'] ?? [],
            default => [],
        };
        if (! is_array($entries)) {
            throw new RuntimeException('The API returned an invalid article list.');
        }

        $items = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $fields = is_array($entry['fields'] ?? null) ? $entry['fields'] : [];
            $title = html_entity_decode(
                trim(strip_tags((string) ($entry['title'] ?? $entry['webTitle'] ?? ''))),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8',
            );
            $url = trim((string) ($entry['url'] ?? $entry['link'] ?? $entry['webUrl'] ?? ''));
            $published = (string) ($entry['publishedAt'] ?? $entry['pubDate'] ?? $entry['webPublicationDate'] ?? '');
            $sourceValue = $entry['source'] ?? null;
            $source = trim((string) (is_array($sourceValue)
                ? ($sourceValue['name'] ?? '')
                : ($entry['source_name'] ?? (is_string($sourceValue) ? $sourceValue : ''))));
            $summary = html_entity_decode(
                trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($entry['description'] ?? $fields['trailText'] ?? ''))) ?? ''),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8',
            );
            $image = $entry['image'] ?? $entry['image_url'] ?? $fields['thumbnail'] ?? null;

            if ($title === '' || ! $this->isHttpsUrl($url) || $published === '') {
                continue;
            }

            try {
                $publishedAt = Carbon::parse($published);
            } catch (Throwable) {
                continue;
            }
            if ($publishedAt->lt(now()->subDays(14))) {
                continue;
            }

            $items[] = [
                'title' => Str::limit($title, 500, ''),
                'summary' => Str::limit($summary, 2000, ''),
                'source' => $source,
                'category' => $this->categoryForText($title.' '.$summary),
                'url' => $url,
                'image' => is_string($image) && $this->isHttpsUrl($image) ? $image : null,
                'published_at' => $publishedAt,
            ];
        }

        return $items;
    }

    private function storeItems(array $items, string $source, int &$imageLookups): int
    {
        $imported = 0;
        foreach ($items as $item) {
            if ($item['image'] === null && $imageLookups < 8 && $this->needsArticleImage($item)) {
                $cacheKey = $this->articleImageCacheKey($item['url']);
                if (! Cache::has($cacheKey)) {
                    $imageLookups++;
                }

                $item['image'] = $this->fetchArticleImage($item['url']);
            }

            if ($this->store($item, $source)) {
                $imported++;
            }
        }

        return $imported;
    }

    private function recordSource(string $name, string $type, string $endpoint, bool $active, ?array $result): void
    {
        $source = ExternalNewsSource::query()->firstOrNew(['name' => $name]);
        $source->type = $type;
        $source->endpoint = $endpoint;
        $source->is_active = $active;

        if ($result !== null) {
            $source->status = isset($result['error']) ? 'failed' : 'active';
            $source->last_synced_at = now();
            $source->articles_imported = (int) $source->articles_imported + (int) ($result['imported'] ?? 0);
            $source->last_error = isset($result['error']) ? Str::limit($result['error'], 250, '') : null;
        } elseif ($source->status === null || $source->status === 'pending') {
            $source->status = 'not_configured';
        }

        $source->save();
    }

    private function recordResult(string $name, array $result, array &$successful, array &$failed, int &$imported): void
    {
        if (isset($result['error'])) {
            $failed[$name] = $result['error'];
            Log::warning('External news source could not be synchronized.', [
                'source' => $name,
                'message' => $result['error'],
            ]);

            return;
        }

        $successful[] = $name;
        $imported += (int) ($result['imported'] ?? 0);
    }

    /**
     * @return list<array{title: string, summary: string, source: string, category: string, url: string, image: ?string, published_at: Carbon}>
     */
    private function parseFeed(string $xml, bool $trustedPublishersOnly): array
    {
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $feed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if (! $feed instanceof SimpleXMLElement) {
                throw new RuntimeException('The feed returned invalid XML.');
            }

            $entries = isset($feed->channel->item) ? $feed->channel->item : $feed->entry;
            $items = [];

            foreach ($entries as $entry) {
                $title = trim(html_entity_decode(strip_tags((string) $entry->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $url = $this->entryUrl($entry);
                $published = (string) ($entry->pubDate ?? $entry->published ?? $entry->updated ?? '');
                $source = $this->entrySource($entry);

                if ($title === '' || ! $this->isHttpsUrl($url) || $published === ''
                    || ($trustedPublishersOnly && ! $this->isTrustedPublisher($source))) {
                    continue;
                }

                try {
                    $publishedAt = Carbon::parse($published);
                } catch (Throwable) {
                    continue;
                }

                if ($publishedAt->lt(now()->subDays(14))) {
                    continue;
                }

                $summary = html_entity_decode(
                    trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($entry->description ?? $entry->summary ?? ''))) ?? ''),
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8',
                );
                $headlineContext = $title.' '.$summary;

                $items[] = [
                    'title' => Str::limit($title, 500, ''),
                    'summary' => Str::limit($summary, 2000, ''),
                    'source' => $source,
                    'category' => $this->category($entry, $headlineContext),
                    'url' => $url,
                    'image' => $this->entryImage($entry),
                    'published_at' => $publishedAt,
                ];
            }

            return $items;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }
    }

    private function store(array $item, string $fallbackSource): bool
    {
        $source = Str::limit(trim($item['source']) ?: $fallbackSource, 120, '');
        $normalizedUrl = $this->normalizedUrl($item['url']);
        $titleHash = hash('sha256', Str::lower(Str::squish($item['title'])));
        $urlHash = hash('sha256', $normalizedUrl);
        $existing = ExternalNewsArticle::query()
            ->where('url_hash', $urlHash)
            ->orWhere('title_hash', $titleHash)
            ->first();

        $existing ??= $this->similarArticle($item['title']);
        if ($existing) {
            if (! $existing->image_url && $item['image']) {
                $existing->update(['image_url' => $item['image']]);
            }

            return false;
        }

        $article = ExternalNewsArticle::query()->create([
            'title' => $item['title'],
            'summary' => $item['summary'],
            'source' => $source,
            'category' => $item['category'],
            'article_url' => $item['url'],
            'image_url' => $item['image'],
            'url_hash' => $urlHash,
            'title_hash' => $titleHash,
            'published_at' => $item['published_at'],
            'synced_at' => now(),
        ]);
        $this->rememberTitle($article->title);

        return $article->wasRecentlyCreated;
    }

    private function similarArticle(string $title): ?ExternalNewsArticle
    {
        $normalized = $this->normalizedTitle($title);
        if ($normalized === '') {
            return null;
        }

        $this->loadRecentTitles();
        $tokens = array_unique(explode(' ', $normalized));

        foreach ($this->recentTitles as $recent) {
            $candidate = $this->normalizedTitle($recent->title);
            if ($candidate === '') {
                continue;
            }

            $candidateTokens = array_unique(explode(' ', $candidate));
            $overlap = count(array_intersect($tokens, $candidateTokens)) / max(1, count(array_unique(array_merge($tokens, $candidateTokens))));
            if ($overlap < 0.75) {
                continue;
            }

            similar_text($normalized, $candidate, $similarity);

            if ($similarity >= 84) {
                return $recent;
            }
        }

        return null;
    }

    private function loadRecentTitles(): void
    {
        if ($this->recentTitlesLoaded) {
            return;
        }

        $this->recentTitles = ExternalNewsArticle::query()
            ->where('published_at', '>=', now()->subDays(14))
            ->latest('published_at')
            ->limit(500)
            ->get(['id', 'title', 'image_url'])
            ->all();
        $this->recentTitlesLoaded = true;
    }

    private function rememberTitle(string $title): void
    {
        $this->loadRecentTitles();
        $this->recentTitles[] = new ExternalNewsArticle(['title' => $title]);
    }

    private function normalizedTitle(string $title): string
    {
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', Str::lower(Str::squish($title))) ?? '');
    }

    private function needsArticleImage(array $item): bool
    {
        $urlHash = hash('sha256', $this->normalizedUrl($item['url']));
        $titleHash = hash('sha256', Str::lower(Str::squish($item['title'])));

        return ! ExternalNewsArticle::query()
            ->where(function ($query) use ($urlHash, $titleHash): void {
                $query->where('url_hash', $urlHash)->orWhere('title_hash', $titleHash);
            })
            ->whereNotNull('image_url')
            ->exists();
    }

    private function fetchArticleImage(string $articleUrl): ?string
    {
        $cacheKey = $this->articleImageCacheKey($articleUrl);

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($articleUrl): ?string {
            $currentUrl = $articleUrl;

            try {
                for ($redirect = 0; $redirect <= 5; $redirect++) {
                    if (! $this->isTrustedArticleUrl($currentUrl)) {
                        return null;
                    }

                    $response = Http::withHeaders(['User-Agent' => 'CargoTraceNewsBot/1.0 (+article metadata preview)'])
                        ->withOptions(['allow_redirects' => false])
                        ->timeout(4)
                        ->get($currentUrl);

                    if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                        $location = trim($response->header('Location'));
                        if ($location === '') {
                            return null;
                        }

                        $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);

                        continue;
                    }

                    if (! $response->successful() || strlen($response->body()) > 2_000_000) {
                        return null;
                    }

                    return $this->extractArticleImage($response->body());
                }
            } catch (Throwable $exception) {
                Log::debug('News article image could not be fetched.', [
                    'url' => $articleUrl,
                    'message' => $exception->getMessage(),
                ]);
            }

            return null;
        });
    }

    private function articleImageCacheKey(string $articleUrl): string
    {
        return 'news:article-image:'.hash('sha256', $articleUrl);
    }

    private function extractArticleImage(string $html): ?string
    {
        $previousErrorSetting = libxml_use_internal_errors(true);
        $document = new \DOMDocument;

        try {
            if (! $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return null;
            }

            $xpath = new \DOMXPath($document);
            $images = $xpath->query(
                '//meta[translate(@property,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="og:image" or translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="twitter:image" or translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="twitter:image:src"]/@content'
            );

            foreach ($images ?: [] as $image) {
                $url = trim($image->nodeValue ?? '');
                if (str_starts_with($url, '//')) {
                    $url = 'https:'.$url;
                }

                if ($this->isHttpsUrl($url)) {
                    return $url;
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        return null;
    }

    private function resolveRedirectUrl(string $currentUrl, string $location): string
    {
        if ($this->isHttpsUrl($location)) {
            return $location;
        }

        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }

        if (str_starts_with($location, '/')) {
            return 'https://'.parse_url($currentUrl, PHP_URL_HOST).$location;
        }

        return '';
    }

    private function isTrustedArticleUrl(string $url): bool
    {
        if (! $this->isHttpsUrl($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (config('news.article_hosts', []) as $trustedHost) {
            if ($host === $trustedHost || str_ends_with($host, '.'.$trustedHost)) {
                return true;
            }
        }

        return false;
    }

    private function entryUrl(SimpleXMLElement $entry): string
    {
        if (isset($entry->link)) {
            $link = $entry->link;
            $attributes = $link->attributes();
            if (isset($attributes['href'])) {
                return (string) $attributes['href'];
            }

            return trim((string) $link);
        }

        return '';
    }

    private function entrySource(SimpleXMLElement $entry): string
    {
        if (isset($entry->source)) {
            return trim((string) $entry->source);
        }

        $googleNews = $entry->children('http://search.yahoo.com/mrss/');
        if (isset($googleNews->source)) {
            return trim((string) $googleNews->source);
        }

        return '';
    }

    private function entryImage(SimpleXMLElement $entry): ?string
    {
        $media = $entry->children('http://search.yahoo.com/mrss/');
        foreach (['content', 'thumbnail'] as $element) {
            foreach ($media->{$element} ?? [] as $mediaItem) {
                $attributes = $mediaItem->attributes();
                $url = (string) ($attributes['url'] ?? '');
                if ($this->isHttpsUrl($url)) {
                    return $url;
                }
            }
        }

        if (isset($entry->enclosure)) {
            $enclosure = $entry->enclosure;
            $attributes = $enclosure->attributes();
            $url = (string) ($attributes['url'] ?? '');
            if (str_starts_with((string) ($attributes['type'] ?? ''), 'image/') && $this->isHttpsUrl($url)) {
                return $url;
            }
        }

        $markupCandidates = [
            (string) ($entry->description ?? ''),
            (string) ($entry->summary ?? ''),
            (string) ($entry->content ?? ''),
        ];

        $contentNamespace = $entry->children('http://purl.org/rss/1.0/modules/content/');
        if (isset($contentNamespace->encoded)) {
            $markupCandidates[] = (string) $contentNamespace->encoded;
        }

        $atomNamespace = $entry->children('http://www.w3.org/2005/Atom');
        if (isset($atomNamespace->content)) {
            $markupCandidates[] = (string) $atomNamespace->content;
        }

        $articleUrl = $this->entryUrl($entry);
        foreach ($markupCandidates as $markup) {
            $image = $this->imageFromFeedMarkup($markup, $articleUrl);
            if ($image !== null) {
                return $image;
            }
        }

        return null;
    }

    private function imageFromFeedMarkup(string $markup, string $articleUrl): ?string
    {
        $markup = html_entity_decode($markup, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (! str_contains($markup, '<')) {
            return null;
        }

        $previousErrorSetting = libxml_use_internal_errors(true);
        $document = new \DOMDocument;

        try {
            if (! $document->loadHTML('<?xml encoding="UTF-8"><div>'.$markup.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return null;
            }

            $xpath = new \DOMXPath($document);
            $images = $xpath->query('//img/@src | //img/@data-src | //img/@srcset | //source/@srcset');

            foreach ($images ?: [] as $image) {
                $url = trim($image->nodeValue ?? '');
                if (str_contains($url, ',')) {
                    $url = trim(explode(',', $url, 2)[0]);
                }
                if (str_contains($url, ' ')) {
                    $url = trim(explode(' ', $url, 2)[0]);
                }
                $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if (str_starts_with($url, '//')) {
                    $url = 'https:'.$url;
                } elseif (str_starts_with($url, '/')) {
                    $url = $this->resolveRedirectUrl($articleUrl, $url);
                }

                if ($this->isHttpsUrl($url)) {
                    return $url;
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        return null;
    }

    private function category(SimpleXMLElement $entry, string $text): string
    {
        return $this->categoryForText($text);
    }

    private function categoryForText(string $text): string
    {
        return match (true) {
            preg_match('/maritime|vessel|seafarer|naval|shipyard/i', $text) === 1 => 'Maritime',
            preg_match('/port|harbou?r|terminal|infrastructure|canal|dock/i', $text) === 1 => 'Port & Infrastructure',
            preg_match('/airline|airport|aviation|aircraft|air cargo/i', $text) === 1 => 'Aviation & Freight',
            preg_match('/shipping|\bship\b|container|carrier|freight/i', $text) === 1 => 'Shipping',
            preg_match('/supply.chain|logistic|warehouse|cargo|distribution/i', $text) === 1 => 'Global Logistics',
            preg_match('/trade|tariff|export|import|customs|sanction/i', $text) === 1 => 'International Trade',
            preg_match('/econom|inflation|currency|market|gdp|recession/i', $text) === 1 => 'Global Economy',
            preg_match('/geopolitic|\bwar\b|conflict|diplomac|election|government/i', $text) === 1 => 'Geopolitics',
            preg_match('/world|global|international|country|nation/i', $text) === 1 => 'World News',
            default => 'World News',
        };
    }

    private function isTrustedPublisher(string $source): bool
    {
        return preg_match('/^(reuters|bbc(?: news)?|cnn(?: international)?|al jazeera(?: english)?)(?:\b|$)/i', trim($source)) === 1;
    }

    private function normalizedUrl(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower(preg_replace('/^www\./i', '', $parts['host'] ?? '') ?? '');
        $path = rtrim($parts['path'] ?? '/', '/') ?: '/';

        return $host.$path;
    }

    private function isHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';

        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower($parts['scheme'] ?? '') === 'https'
            && $host !== ''
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && filter_var($host, FILTER_VALIDATE_IP) === false;
    }
}

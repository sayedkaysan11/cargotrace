@extends('layouts.portal')

@section('title', 'News')

@section('content')
    <div class="page-heading news-heading">
        <div><h1>News &amp; Aktivitas</h1><p>International headlines from configured publishers, alongside CargoTrace shipment activity.</p></div>
        <span class="news-live-indicator {{ $isLive ? 'is-live' : 'is-stale' }}" id="news-live-indicator" title="Indicates recent successful source synchronization; publisher publication delays may apply." aria-live="polite">
            <i aria-hidden="true"></i>{{ $isLive ? 'LIVE' : 'FEED OFFLINE' }}
        </span>
    </div>

    <section class="news-overview" aria-label="Global news overview">
        <article class="news-stat-card"><span>Total stories</span><strong data-news-stat="total">{{ number_format($stats['total']) }}</strong><small>Available headlines</small></article>
        <article class="news-stat-card"><span>Active sources</span><strong data-news-stat="active_sources">{{ number_format($stats['active_sources']) }}</strong><small>RSS and configured APIs</small></article>
        <article class="news-stat-card"><span>Published today</span><strong data-news-stat="today">{{ number_format($stats['today']) }}</strong><small>Based on source publication time</small></article>
        <article class="news-stat-card"><span>Categories</span><strong data-news-stat="categories">{{ number_format($stats['categories']) }}</strong><small>International coverage</small></article>
    </section>

    <section class="panel news-panel">
        <div class="panel-head news-feed-heading">
            <div><span class="news-section-label">LATEST HEADLINES</span><h2>Global Logistics Headlines</h2></div>
            <span class="news-sync-meta">
                <span id="news-last-updated">Last synchronized: {{ $lastUpdatedAt ? \Illuminate\Support\Carbon::parse($lastUpdatedAt)->format('d M Y · H:i:s') : 'Waiting for first sync' }}</span>
                <span>Refresh check every {{ config('news.refresh_minutes') }} min</span>
                <span>Publisher publication delays may apply</span>
                <span>{{ count($successfulFeeds) }} sources successful{{ count($failedFeeds) ? ' · '.count($failedFeeds).' unavailable' : '' }}</span>
            </span>
        </div>
        <div class="panel-body">
            <form class="news-filters" method="GET" action="{{ route('news.index') }}" id="news-filter-form">
                <label class="news-filter-search">Search headlines
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Title or keyword">
                </label>
                <label>Category
                    <select name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Publisher
                    <select name="source">
                        <option value="">All publishers</option>
                        @foreach ($articleSources as $source)
                            <option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ $source }}</option>
                        @endforeach
                    </select>
                </label>
                <label>From
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
                </label>
                <label>To
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
                </label>
                <label>Sort
                    <select name="sort">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest first</option>
                        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
                    </select>
                </label>
                <button class="btn primary" type="submit">Apply filters</button>
                <a class="btn subtle" href="{{ route('news.index') }}">Clear filters</a>
            </form>

            <nav class="news-category-nav" aria-label="News categories">
                <a class="{{ empty($filters['category']) ? 'active' : '' }}" href="{{ route('news.index', request()->except('category', 'cursor')) }}">All topics</a>
                @foreach ($categories as $category)
                    <a class="{{ ($filters['category'] ?? '') === $category ? 'active' : '' }}" href="{{ route('news.index', array_merge(request()->except('cursor'), ['category' => $category])) }}">{{ $category }}</a>
                @endforeach
            </nav>

            <div class="external-news-grid" id="external-news-grid"
                 data-next-url="{{ $articles->nextCursor() ? route('news.articles', array_merge($filters, ['cursor' => $articles->nextCursor()->encode()])) : '' }}"
                 data-latest-url="{{ route('news.latest') }}">
                @include('portal.partials.external-news-cards', ['articles' => $articles, 'featuredArticleId' => $articles->first()?->id])
            </div>
            <div class="news-loading-skeleton" id="news-loading-skeleton" hidden aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            @if ($articles->isEmpty())
                <div class="empty news-empty" id="news-empty">
                    No headlines match these filters. Clear filters or check again after the next scheduled source sync.
                </div>
            @endif
            <p class="news-load-status" id="news-load-status" role="status" aria-live="polite"></p>
            <button class="btn subtle news-load-more" id="news-load-more" type="button" @if (! $articles->hasMorePages()) hidden @endif>
                Load more stories
            </button>
        </div>
    </section>

    <details class="panel news-source-panel">
        <summary class="panel-head news-source-summary"><h2>Source information</h2><span>{{ count($newsSources) }} configured sources</span></summary>
        <div class="panel-body">
            <div class="news-source-list">
                @foreach ($newsSources as $source)
                    <article class="news-source-row" data-source-name="{{ $source['name'] }}">
                        <span class="news-source-kind">{{ strtoupper($source['type']) }}</span>
                        <span class="news-source-name"><strong>{{ $source['name'] }}</strong><small>{{ parse_url($source['endpoint'], PHP_URL_HOST).(parse_url($source['endpoint'], PHP_URL_PATH) ?? '') }}</small></span>
                        <span class="news-source-status status-{{ $source['status'] }}" data-source-status>{{ str_replace('_', ' ', ucfirst($source['status'])) }}</span>
                        <span class="news-source-count" data-source-count>{{ number_format($source['articles_imported']) }} stories</span>
                        <time class="news-source-time" data-source-time>{{ $source['last_synced_at']?->timezone('UTC')->format('d M Y · H:i').' UTC' ?? 'Not synchronized yet' }}</time>
                    </article>
                @endforeach
            </div>
        </div>
    </details>

    <section class="panel news-activity-panel">
        <div class="panel-head"><h2>Shipment Activity</h2><span class="text-link">{{ number_format($events->total()) }} updates</span></div>
        <div class="panel-body">
            <div class="news-feed">
                @forelse ($events as $event)
                    @php
                        $headline = $event->description ?: str($event->event_type->value)->replace('_', ' ')->title().' — '.$event->shipment->shipment_number;
                        $location = $event->location?->city ?? $event->location?->name ?? 'Rute logistik';
                    @endphp
                    <a class="news-feed-item" href="{{ route('news.show', $event) }}">
                        <img src="{{ $event->newsImage() }}" alt="" loading="lazy">
                        <span class="news-feed-copy">
                            <span class="news-feed-meta">{{ $event->occurred_at->format('d M Y · H:i') }} · {{ $location }}</span>
                            <strong>{{ $headline }}</strong>
                            <span class="news-feed-route">{{ $event->shipment->origin?->city }} → {{ $event->shipment->destination?->city }}</span>
                        </span>
                        <span class="news-feed-chevron">›</span>
                    </a>
                @empty
                    <div class="empty">Belum ada aktivitas shipment untuk ditampilkan.</div>
                @endforelse
            </div>
        </div>
        @if ($events->hasPages())
            <div class="pagination">{{ $events->links() }}</div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const grid = document.getElementById('external-news-grid');
            const loadButton = document.getElementById('news-load-more');
            const loadStatus = document.getElementById('news-load-status');
            const loadingSkeleton = document.getElementById('news-loading-skeleton');
            const liveIndicator = document.getElementById('news-live-indicator');
            const lastUpdated = document.getElementById('news-last-updated');
            let latestId = {{ (int) $latestArticleId }};
            let loadingMore = false;
            const displayedIds = new Set([...grid.querySelectorAll('[data-article-id]')].map((card) => card.dataset.articleId));

            const setFeedStatus = (isLive) => {
                liveIndicator.classList.toggle('is-live', isLive);
                liveIndicator.classList.toggle('is-stale', !isLive);
                liveIndicator.innerHTML = `<i aria-hidden="true"></i>${isLive ? 'LIVE' : 'FEED OFFLINE'}`;
            };

            const formatUpdatedAt = (value) => {
                if (!value) return;
                lastUpdated.textContent = `Last synchronized: ${new Intl.DateTimeFormat(undefined, {
                    dateStyle: 'medium',
                    timeStyle: 'medium'
                }).format(new Date(value))}`;
            };

            const insertUnique = (html, position) => {
                const template = document.createElement('template');
                template.innerHTML = html;
                const cards = [...template.content.querySelectorAll('[data-article-id]')]
                    .filter((card) => !displayedIds.has(card.dataset.articleId));
                cards.forEach((card) => displayedIds.add(card.dataset.articleId));
                const fragment = document.createDocumentFragment();
                cards.forEach((card) => fragment.append(card));
                if (position === 'before') grid.prepend(fragment);
                else grid.append(fragment);
                return cards.length;
            };

            const sortDisplayedCards = (sort) => {
                const cards = [...grid.querySelectorAll('[data-article-id]')];
                cards.sort((left, right) => {
                    const difference = new Date(left.dataset.publishedAt) - new Date(right.dataset.publishedAt);
                    return sort === 'oldest' ? difference : -difference;
                });
                cards.forEach((card) => grid.append(card));
            };

            const loadMore = async () => {
                const nextUrl = grid.dataset.nextUrl;
                if (!nextUrl || loadingMore) return;
                loadingMore = true;
                loadButton.disabled = true;
                loadingSkeleton.hidden = false;
                loadStatus.textContent = 'Loading more stories…';

                try {
                    const response = await fetch(nextUrl, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error(`News pagination failed (${response.status}).`);
                    const data = await response.json();
                    insertUnique(data.html, 'after');
                    grid.dataset.nextUrl = data.next || '';
                    loadButton.hidden = !data.next;
                    loadStatus.textContent = data.next ? '' : 'You have reached the end of the available headlines.';
                } catch (error) {
                    loadStatus.textContent = 'Could not load more stories. Please try again.';
                    console.error(error);
                } finally {
                    loadingMore = false;
                    loadButton.disabled = false;
                    loadingSkeleton.hidden = true;
                }
            };

            loadButton.addEventListener('click', loadMore);

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) loadMore();
                }, { rootMargin: '250px' });
                observer.observe(loadButton);
            }

            const refreshNews = async () => {
                try {
                    const url = new URL(grid.dataset.latestUrl, window.location.origin);
                    url.searchParams.set('after_id', latestId);
                    const filters = new FormData(document.getElementById('news-filter-form'));
                    for (const [key, value] of filters.entries()) {
                        if (value) url.searchParams.set(key, value);
                    }

                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store'
                    });
                    if (!response.ok) throw new Error(`News refresh failed (${response.status}).`);
                    const data = await response.json();
                    const oldHeight = grid.getBoundingClientRect().height;
                    const insertedCount = insertUnique(data.html, 'before');
                    if (insertedCount > 0) document.getElementById('news-empty')?.remove();
                    const newHeight = grid.getBoundingClientRect().height;
                    if (window.scrollY > grid.getBoundingClientRect().top + window.scrollY) {
                        window.scrollBy(0, newHeight - oldHeight);
                    }
                    latestId = data.latest_id;
                    setFeedStatus(data.is_live);
                    formatUpdatedAt(data.last_updated_at);
                    const sort = new FormData(document.getElementById('news-filter-form')).get('sort') || 'newest';
                    sortDisplayedCards(sort);
                    for (const [key, value] of Object.entries(data.stats || {})) {
                        const stat = document.querySelector(`[data-news-stat="${key}"]`);
                        if (stat) stat.textContent = new Intl.NumberFormat().format(value);
                    }
                    for (const source of data.sources || []) {
                        const row = [...document.querySelectorAll('.news-source-row')].find((item) => item.dataset.sourceName === source.name);
                        if (!row) continue;
                        const status = row.querySelector('[data-source-status]');
                        status.textContent = source.status.replaceAll('_', ' ');
                        status.className = `news-source-status status-${source.status}`;
                        row.querySelector('[data-source-count]').textContent = `${new Intl.NumberFormat().format(source.articles_imported)} stories`;
                        row.querySelector('[data-source-time]').textContent = source.last_synced_at
                            ? `${new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(source.last_synced_at))}`
                            : 'Not synchronized yet';
                    }
                } catch (error) {
                    loadStatus.textContent = 'Headlines could not be refreshed. Automatic retry is scheduled.';
                    console.error(error);
                }
            };

            window.setInterval(refreshNews, {{ (int) config('news.refresh_minutes') * 60 * 1000 }});
        })();
    </script>
@endpush

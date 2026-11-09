@foreach ($articles as $article)
    <article class="external-news-card" data-article-id="{{ $article->id }}" data-published-at="{{ $article->published_at->toIso8601String() }}">
        <a class="external-news-image" href="{{ $article->article_url }}" target="_blank" rel="noopener noreferrer" aria-label="Read {{ $article->title }}">
            @if ($article->image())
                <img src="{{ $article->image() }}" alt="{{ $article->title }}" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.remove();this.nextElementSibling.hidden=false">
            @endif
            <span class="external-news-placeholder" @if ($article->image()) hidden @endif aria-hidden="true"><strong>CargoTrace</strong><small>Global News</small></span>
            @if (isset($featuredArticleId) && $article->id === $featuredArticleId)
                <span class="external-news-image-label">FEATURED</span>
            @endif
        </a>
        <div class="external-news-copy">
            <span class="external-news-meta">
                <strong>{{ $article->source }}</strong>
                <time datetime="{{ $article->published_at->toIso8601String() }}">{{ $article->published_at->timezone('UTC')->format('d M Y · H:i').' UTC' }}</time>
            </span>
            <span class="external-news-category">{{ $article->category }}</span>
            <h3 class="external-news-title">{{ $article->title }}</h3>
            @if ($article->summary)
                <p class="external-news-summary">{{ $article->summary }}</p>
            @endif
            <a class="external-news-read" href="{{ $article->article_url }}" target="_blank" rel="noopener noreferrer">Read original article <span aria-hidden="true">↗</span></a>
        </div>
    </article>
@endforeach

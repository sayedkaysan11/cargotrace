<?php

return [
    'feeds' => [
        [
            'source' => 'Google News · Logistics',
            'trusted_publishers_only' => true,
            'url' => 'https://news.google.com/rss/search?q=shipping+OR+logistics+OR+maritime+OR+%22supply+chain%22+when%3A7d&hl=en-US&gl=US&ceid=US%3Aen',
        ],
        [
            'source' => 'Reuters · Google News',
            'url' => 'https://news.google.com/rss/search?q=site%3Areuters.com+%28shipping+OR+logistics+OR+maritime+OR+%22supply+chain%22%29+when%3A7d&hl=en-US&gl=US&ceid=US%3Aen',
        ],
        [
            'source' => 'CNN · Google News',
            'url' => 'https://news.google.com/rss/search?q=site%3Acnn.com+%28shipping+OR+logistics+OR+maritime+OR+%22supply+chain%22%29&hl=en-US&gl=US&ceid=US%3Aen',
        ],
        [
            'source' => 'BBC News',
            'url' => 'https://feeds.bbci.co.uk/news/world/rss.xml',
        ],
        [
            'source' => 'Al Jazeera',
            'url' => 'https://www.aljazeera.com/xml/rss/all.xml',
        ],
        [
            'source' => 'gCaptain',
            'url' => 'https://gcaptain.com/feed/',
        ],
        [
            'source' => 'Splash 247',
            'url' => 'https://splash247.com/feed/',
        ],
        [
            'source' => 'Logistics Viewpoints',
            'url' => 'https://logisticsviewpoints.com/feed/',
        ],
    ],
    'apis' => [
        'gnews' => [
            'name' => 'GNews',
            'type' => 'api',
            'url' => 'https://gnews.io/api/v4/search',
            'key' => env('NEWS_GNEWS_API_KEY'),
            'enabled' => (bool) env('NEWS_GNEWS_ENABLED', false),
            'interval_minutes' => 60,
            'key_parameter' => 'token',
        ],
        'newsdata' => [
            'name' => 'NewsData.io',
            'type' => 'api',
            'url' => 'https://newsdata.io/api/1/latest',
            'key' => env('NEWSDATA_API_KEY'),
            'enabled' => (bool) env('NEWSDATA_ENABLED', false),
            'interval_minutes' => 60,
            'key_parameter' => 'apikey',
        ],
        'newsapi' => [
            'name' => 'NewsAPI',
            'type' => 'api',
            'url' => 'https://newsapi.org/v2/everything',
            'key' => env('NEWSAPI_API_KEY'),
            'enabled' => (bool) env('NEWSAPI_ENABLED', false),
            'interval_minutes' => 60,
            'key_parameter' => 'apiKey',
        ],
        'guardian' => [
            'name' => 'The Guardian Open Platform',
            'type' => 'api',
            'url' => 'https://content.guardianapis.com/search',
            'key' => env('GUARDIAN_API_KEY'),
            'enabled' => (bool) env('GUARDIAN_ENABLED', false),
            'interval_minutes' => 60,
            'key_parameter' => 'api-key',
        ],
    ],
    'categories' => [
        'Global Logistics',
        'Maritime',
        'Shipping',
        'Supply Chain',
        'International Trade',
        'Global Economy',
        'Port & Infrastructure',
        'Aviation & Freight',
        'Geopolitics',
        'World News',
    ],
    'refresh_minutes' => 2,
    'page_size' => 12,
    'article_hosts' => [
        'news.google.com',
        'reuters.com',
        'bbc.com',
        'bbc.co.uk',
        'cnn.com',
        'aljazeera.com',
        'gcaptain.com',
        'splash247.com',
        'logisticsviewpoints.com',
    ],
];

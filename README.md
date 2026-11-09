<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

## CargoTrace News

The News page imports linked headlines and metadata from BBC News, Al Jazeera,
Google News searches (including Reuters and CNN coverage), gCaptain, Splash 247,
and Logistics Viewpoints RSS feeds. Laravel's scheduler checks RSS feeds every
two minutes, stores and deduplicates results, and the authenticated page supports
server-filtered search, cursor-based infinite scrolling, and dynamic refresh.
Reuters and CNN are currently reached through Google News search feeds, not
through a claimed official publisher RSS endpoint.

Optional GNews, NewsData.io, NewsAPI, and The Guardian Open Platform integrations
are disabled by default. To enable one, obtain a key under that provider's
current terms, set its `*_ENABLED=true` flag and API key in `.env`, then clear
Laravel's config cache. API checks are rate-limited to at most once per hour by
default; the scheduler's two-minute interval applies to RSS. Free/developer
plans have different quotas and production/commercial-use restrictions; review
plan details checked on 9 November 2026 include [GNews Free](https://gnews.io/pricing)
at 100 requests/day (10 articles/request, delayed by 12 hours),
[NewsData.io Free](https://newsdata.io/pricing) at 200 credits/day (12-hour
delay), and [Guardian Developer](https://open-platform.theguardian.com/access/)
at 500 calls/day (non-commercial). [NewsAPI Developer](https://newsapi.org/pricing)
is restricted to development/testing and is not permitted in staging or
production. These plans/terms can change; confirm current quotas and get any
required commercial approval before enabling a provider in production.
API keys are only used by backend sync jobs and are never exposed to the News
page. Missing API keys do not affect RSS.

Run `php artisan migrate` before starting the application. The local
`composer run dev` command starts the web server, queue worker, Vite, and scheduler
worker together. Pail is not included because it requires the `pcntl` PHP extension,
which is unavailable in standard Windows PHP builds; local logs are written to
`storage/logs`. In production, configure Laravel's scheduler to run
`php artisan schedule:run` once per minute and keep a Laravel queue worker
running for scheduled sync jobs. You can run `php artisan news:sync` for an
immediate fetch and to see per-source failures.

Feeds and their terms can change. Google News RSS is restricted to personal,
non-commercial use; commercial deployments must disable those feeds and use
properly licensed publisher feeds or API plans. Publisher names, headline
metadata, and original article links are retained; article content is not
scraped for republication.

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

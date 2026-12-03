# CargoTrace

**Shipment visibility and logistics operations in one place.** CargoTrace brings shipment tracking, operational monitoring, delay insights, and logistics news into one Laravel application.

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.2 or newer">
  <img src="https://img.shields.io/badge/License-MIT-green.svg" alt="MIT License">
</p>

## Overview

CargoTrace is a role-aware workspace for logistics teams and their customers. Operations staff can manage shipments and tracking events, while customers can follow shipments associated with their accounts. The dashboard combines shipment KPIs, map data, exception monitoring, analytics, and logistics news.

## Features

- **Shipment lifecycle:** create and update shipments, manage shipment items, and record milestone events.
- **Live visibility:** shipment timelines, status tracking, route maps, and map-based dashboard data.
- **Role-based access:** Admin, Operator, and Customer roles with shipment visibility policies.
- **Operations dashboard:** shipment KPIs, exceptions, reports, analytics, and currency rates.
- **Delay insights:** a logistic-regression model trained on delivered shipment history; predictions become available when there are at least 20 qualifying samples with both on-time and late outcomes.
- **Logistics news:** scheduled RSS aggregation with deduplication, search, filtering, and optional news-provider APIs.
- **Invoices:** shipment billing records and a simulated payment flow for demonstration purposes.
- **API:** authenticated JSON endpoints secured with Laravel Sanctum.

## Tech stack

| Area | Technology |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12, Laravel Sanctum |
| Frontend | Blade, Vite, Tailwind CSS 4, JavaScript |
| Maps and visualization | Leaflet, Leaflet MarkerCluster, Three.js |
| Database | SQLite by default; PostgreSQL supported for deployment |
| Background work | Laravel Scheduler and database queue |

## Quick start

### Requirements

- PHP 8.2 or newer with the extensions required by Laravel
- Composer
- Node.js and npm

### Install

```bash
git clone https://github.com/sayedkaysan11/cargotrace.git
cd cargotrace
composer install
```

Create your local environment file and application key:

```bash
cp .env.example .env
php artisan key:generate
```

The example environment uses SQLite. Ensure `database/database.sqlite` exists, then run migrations and build the frontend:

```bash
php artisan migrate --seed
npm install
npm run build
```

Start all local services (web server, queue listener, Vite, and scheduler):

```bash
composer run dev
```

Open the URL shown by Laravel, usually `http://localhost:8000`.

> `php artisan migrate --seed` creates sample users, carriers, locations, and shipments. Every seeded account uses the password `password`; change these credentials before exposing a seeded environment.

### Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@cargotrace.test` | `password` |
| Operator | `operator1@cargotrace.test` | `password` |
| Customer | `customer1@example.test` | `password` |

The seeder resets the password for seeded accounts each time it runs. Use these credentials only for local demonstrations.

## API

API routes are prefixed with `/api`. Register or log in to obtain a Sanctum token, then send it as a bearer token:

```http
Authorization: Bearer YOUR_TOKEN
Accept: application/json
```

| Method | Endpoint | Access |
| --- | --- | --- |
| `POST` | `/api/register` | Public |
| `POST` | `/api/login` | Public |
| `GET` | `/api/user` | Authenticated |
| `GET` | `/api/shipments` | Authenticated; results follow the caller's role |
| `GET` | `/api/shipments/{shipment}` | Authenticated; policy checked |
| `GET` | `/api/shipments/{shipment}/tracking` | Authenticated; policy checked |
| `POST` | `/api/shipments` | Admin or Operator |
| `POST` | `/api/shipments/{shipment}/tracking-events` | Admin or Operator |
| `GET` | `/api/carriers`, `/api/locations` | Admin or Operator |

Administrators can also manage carriers and locations and delete shipments. See [`routes/api.php`](routes/api.php) for the complete route and access definitions.

## Logistics news configuration

RSS ingestion works without API keys. In production, configure a scheduler to run `php artisan schedule:run` once per minute. RSS sources are checked every two minutes; enabled provider APIs are checked at most once per hour by default. Run a one-off sync with:

```bash
php artisan news:sync
```

Optional providers are disabled by default. Set the relevant enable flag and key in `.env`, then clear cached configuration:

| Provider | Enable flag | API key |
| --- | --- | --- |
| GNews | `NEWS_GNEWS_ENABLED` | `NEWS_GNEWS_API_KEY` |
| NewsData.io | `NEWSDATA_ENABLED` | `NEWSDATA_API_KEY` |
| NewsAPI | `NEWSAPI_ENABLED` | `NEWSAPI_API_KEY` |
| The Guardian | `GUARDIAN_ENABLED` | `GUARDIAN_API_KEY` |

Review each provider's current quotas and license terms before using it. Google News RSS is intended for personal, non-commercial use; commercial deployments should use appropriately licensed sources. CargoTrace stores headlines, metadata, and links to original articles; it does not scrape article text for republication. Missing API keys do not affect RSS ingestion.

## Deployment

Deployment instructions for Railway, including app and scheduler services, are in [`RAILWAY_DEPLOY.md`](RAILWAY_DEPLOY.md).

## Contributing

Issues and pull requests are welcome. Please describe the change and include steps to reproduce or review it. Run the project checks before submitting:

```bash
composer test
npm run build
```

## License

The Composer package currently declares the MIT License; see [`composer.json`](composer.json).

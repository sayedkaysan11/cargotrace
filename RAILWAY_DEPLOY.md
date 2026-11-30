# Deploy CargoTrace on Railway

CargoTrace is a Laravel application. Railway's Laravel builder can detect it
from the GitHub repository and run it with PHP-FPM and Caddy.

## App service

1. In Railway, create a project and add a PostgreSQL service.
2. Add a service from the GitHub repository `sayedkaysan11/cargotrace`, branch
   `main`.
3. Set the build command to `npm run build`.
4. Set the pre-deploy command to
   `chmod +x railway/init-app.sh && ./railway/init-app.sh`.
5. Add the variables below. Replace `Postgres` in the database reference if
   the Railway database service has a different name.
6. In the app service's Networking settings, generate a public domain and set
   `APP_URL` to that HTTPS URL.

| Variable | Value |
| --- | --- |
| `APP_NAME` | `CargoTrace` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Generate locally with `php artisan key:generate --show`; set the result in Railway only. |
| `APP_URL` | The generated Railway HTTPS domain. |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | `${{Postgres.DATABASE_URL}}` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `DB_QUEUE_RETRY_AFTER` | `150` |
| `LOG_CHANNEL` | `stderr` |

Do not put `APP_KEY`, database credentials, or other secrets in GitHub or this
file. The pre-deploy script runs database migrations and Laravel's production
caches. It does not seed demo users or shipments.

## Background tasks

The News page's scheduled synchronization requires a scheduler service, and
queued sync jobs require a worker service. Create two more services from the
same GitHub repository and set their start commands to:

- Worker: `chmod +x railway/run-worker.sh && ./railway/run-worker.sh`
- Scheduler: `chmod +x railway/run-cron.sh && ./railway/run-cron.sh`

Give both services the same database, application key, environment, and queue
variables as the app service. Do not generate public domains for them.

## Demo accounts

After the first successful deployment, seed the sample accounts and shipments
once from your computer with the Railway CLI:

```powershell
railway ssh --service <app-service-name> -- php artisan db:seed --force
```

The seeded accounts use the demo password `password`. Change those passwords
before sharing the public URL. Do not run the seeder again after users have
changed their passwords because it resets them.

## Cost and free-tier limits

Railway usage is billed based on the selected plan and resources. Check the
current Railway pricing and project usage before deploying additional services.
The app, PostgreSQL, worker, and scheduler are separate services and can each
consume resources.

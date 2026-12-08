# Deployment & operations

E-Libro runs as three Render resources defined in `render.yaml`:

| Resource | Type | Purpose |
|---|---|---|
| `elibro-web` | Docker web service (Laravel 12, PHP 8.4) | Public site, member area, admin |
| `elibro-python` | Python web service (FastAPI) | Recommendations, analytics, search, import |
| `elibro-db` | Render Postgres | Shared database for both services |

Pushing to `main` redeploys both services (blueprint auto-sync).

## Boot sequence (`docker/start.sh`)

1. `storage:link`, `migrate --force`, `db:seed --force` (idempotent admin account).
2. `config:cache`, `route:cache`, `view:cache`.
3. If no categories exist yet, `books:import` runs **in the background** to fill or backfill
   the catalogue from Open Library. Public-domain reading links are verified against
   Internet Archive metadata. The first run takes about 3–6 minutes. The site is usable meanwhile.
4. `php artisan serve` on `$PORT`.

## Environment variables

| Variable | Service | Notes |
|---|---|---|
| `APP_KEY` | web | Secret. Set in the Render dashboard (`sync: false`). |
| `APP_URL` | web | Set to the public origin (e.g. `https://library.example.org`) once a custom domain is used. |
| `APP_NAME` | web | `E-Libro`. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | web | Secrets. Admin created on first boot only; change the password after first login. |
| `DB_CONNECTION`, `DB_URL` | web | Postgres connection from `elibro-db`. |
| `PYTHON_SERVICE_URL` | web | **Public** URL of the Python service. Free instances cannot receive private-network traffic. |
| `PYTHON_SERVICE_TIMEOUT` | web | Seconds; default 3, set to 8 on Render (cold starts). |
| `DATABASE_URL`, `SERVICE_TOKEN` | python | DB connection and token for `POST /import`. |

Never commit real values. Local development uses process environment variables.

## Custom domain & HTTPS

1. Render dashboard → `elibro-web` → Settings → Custom Domains → add the domain.
2. Create the DNS records Render shows (CNAME for subdomains, A/ALIAS for apex).
3. Render issues and renews the TLS certificate automatically.
4. Set `APP_URL` to the `https://` origin and redeploy. In production the app forces
   `https` URLs, so canonical tags and the sitemap use the correct host.

## Free-tier limits (read before a real launch)

- **Free Postgres expires after 30 days** and has no backups. Upgrade to a paid plan before real users sign up.
- Free web services **sleep after ~15 minutes idle**. The first request after sleep takes 30–60 s.
- **Uploaded cover images are lost on every deploy** (ephemeral disk). Imported covers are external
  URLs and are not affected. For uploads, attach a Render Disk at `storage/app/public` or move
  uploads to object storage (S3/R2).

## Backups & restore

```bash
# Backup (connection string from Render → elibro-db → Connect → External)
pg_dump "$EXTERNAL_DATABASE_URL" --format=custom --file=elibro-$(date +%F).dump
# Restore into an empty database
pg_restore --clean --no-owner --dbname "$TARGET_DATABASE_URL" elibro-YYYY-MM-DD.dump
```

Paid Render Postgres plans include daily backups and point-in-time recovery.

## Health checks & monitoring

- Laravel: `GET /up` (used by Render health checks).
- Python: `GET /health`.
- Logs: Render dashboard → service → Logs.
- Uptime: point an external monitor (e.g. UptimeRobot) at `/up`. This also keeps a free instance awake.
- If the Python service is down, the site still works: book pages fall back to same-category
  suggestions, and the admin dashboard shows database counts with a notice.

## Rollback

Render dashboard → service → Events → pick a previous successful deploy → **Rollback**.
Database migrations in this project only add tables and columns, so code from an older
deploy keeps working against the newer schema.

## Maintenance commands

```bash
php artisan books:import --subjects=classics,poetry --limit=50   # add or backfill books
php artisan migrate --force
```

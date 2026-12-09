# Deployment & operations

E-Libro runs as three Render resources defined in `render.yaml`:

| Resource | Type | Purpose |
|---|---|---|
| `elibro-web` | Docker web service (Laravel 12, PHP 8.4) | Public site, member area, admin |
| `elibro-python` | Python web service (FastAPI) | Recommendations, analytics, search, import |
| Supabase Postgres (external, project `elibro`, us-west-1) | Supabase Free plan | Shared database for both services |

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
| `DB_CONNECTION`, `DB_URL` | web | Supabase session-pooler connection string (`aws-1-us-west-1.pooler.supabase.com:5432`, user `elibro.<project-ref>`, `?sslmode=require`), set by hand in the dashboard. Keep the database in a US West region: Render runs in Oregon, and a Singapore database made every request take ~8 s. The Python service reads the same value from `DATABASE_URL`. |
| `PYTHON_SERVICE_URL` | web | **Public** URL of the Python service. Free instances cannot receive private-network traffic. |
| `PYTHON_SERVICE_TIMEOUT` | web | Seconds; default 3, set to 8 on Render (cold starts). |
| `DATABASE_URL`, `SERVICE_TOKEN` | python | DB connection and token for `POST /import`. |
| `LIBRARY_TIMEZONE` | web | Timezone for counting late calendar days; default `Asia/Jakarta`. |
| `LIBRARY_LOAN_DAYS` | web | Loan length in days; default 7. |
| `LIBRARY_FINE_PER_DAY` | web | Late fine in rupiah per calendar day past the due date; default 1000. |
| `LIBRARY_LOST_BOOK_FEE` | web | Replacement fee in rupiah for a lost book, added to the late fine; default 50000. |
| `LIBRARY_HOLD_DAYS` | web | Days a returned book is held for the first reserver; default 3. |
| `LIBRARY_MAX_RESERVATIONS` | web | Active reservations allowed per member; default 3. |

Never commit real values. Local development uses process environment variables.

## Email notifications (optional)

Circulation notices (approved, declined, due soon, fines, reservation ready) always appear in the
in-app bell. To also email them, set these on `elibro-web` and redeploy:

| Variable | Value |
|---|---|
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` | `smtp-relay.brevo.com` |
| `MAIL_PORT` | `2525` (Render Free blocks outbound 25, 465 and 587) |
| `MAIL_USERNAME` | Brevo SMTP login (Settings > SMTP & API > SMTP) |
| `MAIL_PASSWORD` | Brevo **SMTP key**, not the API key. Secret: set it in the dashboard only. |
| `MAIL_FROM_ADDRESS` | A sender verified in Brevo |
| `MAIL_FROM_NAME` | `E-Libro` |
| `LIBRARY_MAIL_NOTIFICATIONS` | `true` |

Emails are sent after the response, so a mail failure is logged and never blocks the action.
Without a verified domain, messages sent from a free webmail address may land in spam.

## Custom domain & HTTPS

1. Render dashboard → `elibro-web` → Settings → Custom Domains → add the domain.
2. Create the DNS records Render shows (CNAME for subdomains, A/ALIAS for apex).
3. Render issues and renews the TLS certificate automatically.
4. Set `APP_URL` to the `https://` origin and redeploy. In production the app forces
   `https` URLs, so canonical tags and the sitemap use the correct host.

## Free-tier limits (read before a real launch)

- The database lives on **Supabase Free** (500 MB). It does not expire, but Supabase pauses a free project after 7 days without database activity; resume it from the Supabase dashboard. (Render Free Postgres was dropped because it expires 30 days after creation.)
- Free web services **sleep after ~15 minutes idle**. The first request after sleep takes 30–60 s.
- **Uploaded cover images are lost on every deploy** (ephemeral disk). Imported covers are external
  URLs and are not affected. For uploads, attach a Render Disk at `storage/app/public` or move
  uploads to object storage (S3/R2).

## Backups & restore

```bash
# Backup (connection string from the Supabase dashboard → Connect)
pg_dump "$EXTERNAL_DATABASE_URL" --format=custom --file=elibro-$(date +%F).dump
# Restore into an empty database
pg_restore --clean --no-owner --dbname "$TARGET_DATABASE_URL" elibro-YYYY-MM-DD.dump
```

Supabase Free has no point-in-time recovery; take your own `pg_dump` regularly.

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
php artisan library:expire-holds   # expire reservations past their pickup window
```

Expired holds are also cleared whenever the home page, the catalogue, a book page, the
member dashboard or an admin circulation page is opened, so no cron job is required on the free tier.

# StudySmart: production setup

This covers running the student app (`study_smart-web`) and the admin SPA (`study_smart-admin`) on a server.

## 1. Requirements

- PHP 8.4 with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl`, `zip`, `intl`
- MySQL 8.0 or later (a dedicated database and user)
- Node.js 20 or later with pnpm (only needed to build the front ends)
- Composer 2
- A mail transport (SMTP account or a transactional provider)
- Supervisor or systemd to keep the queue worker running

## 2. Application (student app)

```bash
composer install --no-dev --optimize-autoloader
pnpm install --frozen-lockfile && pnpm build
cp .env.example .env            # then edit, see section 3
php artisan key:generate        # only once, on a new .env
php artisan migrate --force
php artisan db:seed --force     # roles, permissions and site settings (existing values are kept); add the curriculum only after review (section 7)
php artisan storage:link        # serves uploaded files (media library, downloads, résumés) from storage/app/public
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Point the web server's document root at `public/`. Serve the site only over HTTPS.

## 3. Environment (`.env`)

| Key | Production value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (debug pages can leak data) |
| `APP_URL` | the public HTTPS address, e.g. `https://studysmart.example.edu` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE` | your server |
| `DB_USERNAME`, `DB_PASSWORD` | a dedicated account with rights only on the StudySmart database |
| `SESSION_DRIVER` | `database` (default) |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | `true` |
| `QUEUE_CONNECTION` | `database` (queued email and notifications) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | your SMTP account |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | the sender shown to students |
| `SANCTUM_STATEFUL_DOMAINS` | the admin app's host, e.g. `admin.studysmart.example.edu` |
| `CORS_ALLOWED_ORIGINS_PATTERNS` | the admin app's origin, if it is on another host |
| `STUDYSMART_ADMIN_URL` | the admin app's address, used by "stop viewing as student" |
| `STUDYSMART_*` | leave at defaults unless the algorithm configuration is changed on purpose |

Keep `.env` out of version control and readable only by the web user. Never print or commit its values.

Demo accounts are not created by the seeders. Create the first administrator with `php artisan tinker` (set the role to `admin`, verify the email, and enable two-factor sign-in).

## 4. Background work

Two processes must run in production.

**Scheduler.** Add one cron entry that runs every minute. It triggers the StudySmart reminder job every 15 minutes.

```cron
* * * * * cd /var/www/studysmart/study_smart-web && php artisan schedule:run >> /dev/null 2>&1
```

**Queue worker.** Queued mail and notifications are only sent while a worker runs. Supervisor example:

```ini
[program:studysmart-queue]
command=php /var/www/studysmart/study_smart-web/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/log/studysmart-queue.log
```

After every deployment run `php artisan queue:restart` so the worker loads the new code.

## 5. Admin app

```bash
cd study_smart-admin
pnpm install --frozen-lockfile
# .env.production
VITE_API_URL="https://studysmart.example.edu"
pnpm build
```

Serve `dist/` from its own host or path. The admin app calls the API at `VITE_API_URL` with a bearer token. It must be served over HTTPS, and its origin must be listed in the backend's CORS settings.

## 6. Uploads

Uploads go to `storage/app/public` and are served through the `public/storage` link. Limits are in `config/studysmart_cms.php` (10 MB, with the allowed image and document types). Back up `storage/app/public` together with the database: the database holds the links, and the files live on disk.

## 7. Curriculum content

`database/curriculum/sample-dsa.json` is **sample content only**. It has not been reviewed by a subject teacher. Before publishing:

1. Replace it with the approved course material in the same JSON structure.
2. Dry-run the importer: `php artisan studysmart:import-curriculum --dry-run path/to/file.json`. It refuses cycles in prerequisites and wrong answer indexes, and reports every problem before writing anything.
3. Import for real with the same command without `--dry-run`, then review the topics in the admin app before turning on publication.

## 8. Backups

`scripts/backup-studysmart.sh` dumps the database with `mysqldump` and checks the table count. Schedule it daily and keep copies off the server. Restore tests must be run on a scratch database, never on production. The restore test has not yet been run on this project; it is an open item.

## 9. Security checklist before launch

- HTTPS enforced, with HSTS at the web server.
- `APP_DEBUG=false`, and the error pages show no stack traces.
- Dedicated database account, least privilege.
- Admin accounts use two-factor sign-in. Recovery codes are stored hashed.
- Dependency audit clean: `composer audit` and `pnpm audit`. Repeat on every release.
- Logs contain no passwords, tokens, or two-factor secrets (the audit log redacts these).
- Rate limits are active on sign-in, sign-up, and password reset (10 requests per minute on sign-up; 5 failed sign-ins lock an account for 15 minutes).

## 10. Deploying an update

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
pnpm install --frozen-lockfile && pnpm build      # student app
php artisan optimize
php artisan queue:restart
```

Then run the browser walkthrough (`tests/e2e/README.md`) against the staging copy before switching traffic.

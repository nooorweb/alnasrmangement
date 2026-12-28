# Production Server & Deployment Reference

Single reference for deploying, checking logs, and running migrations on the Al-Nasr backend. **Do not store passwords, private keys, tokens, or `.env` values in this file.**

## Hosting & Paths

| Item | Value |
|---|---|
| Host alias | `alnasr-backend` (`69.162.99.10`, user `globala6`, port `22`) |
| Server app path | `/home4/globala6/api.alnasrenglishacademy.com/app` |
| Document root | `/home4/globala6/api.alnasrenglishacademy.com/app/public` |
| Git branch on server | `backend-deploy` (published automatically from `main` via GitHub Actions) |
| PHP CLI / Handler | `/opt/cpanel/ea-php84/root/usr/bin/php` (`ea-php84` with `fileinfo` enabled) |
| API URL | `https://api.alnasrenglishacademy.com/api` |
| Admin frontend | `https://admin.alnasrenglishacademy.com` (Vercel, proxies `/api/*` → API) |
| Deploy log | `/home4/globala6/alnasr-deploy.log` |
| Laravel log | `storage/logs/laravel.log` (relative to server app path) |
| PHP fatal log | `public/error_log` (relative to server app path) |
| DB backups | `$HOME/db_backups` (14-backup retention, created by `backend/backup-db.sh`) |

## Access Constraint

- **SSH shell access is disabled** on this cPanel account (`Shell access is not enabled on your account!`).
- **SFTP works** using `.ssh/id_rsa` and `.ssh/known_hosts` (see `.ssh/check-access.py` for connection pattern — never echo or commit passphrases).
- Artisan/migration commands are executed on the server by cPanel's scheduled cron job (`backend/sync.sh` → `backend/deploy.sh`), not over interactive SSH.

## Standard Deployment & Migration Flow

1. **Always add schema changes as idempotent Laravel migrations** in `backend/database/migrations/`.
2. **Test locally first**:
   ```powershell
   cd backend; C:\php84\php.exe vendor\phpunit\phpunit\phpunit
   cd ..\frontend; npm run build
   ```
3. **Commit and push to `main`**:
   - Backend changes in `backend/` → GitHub Actions updates `backend-deploy`.
   - Frontend changes in `frontend/` → Vercel rebuilds `https://admin.alnasrenglishacademy.com`.
4. **cPanel cron (`*/5 * * * *`)** runs:
   ```sh
   /bin/bash /home4/globala6/api.alnasrenglishacademy.com/app/sync.sh >> /home4/globala6/alnasr-deploy.log 2>&1
   ```
   `backend/deploy.sh` checks `fileinfo`, installs production Composer deps, runs `backup-db.sh`, then runs `php artisan migrate --force` and `php artisan migrate:status`.
5. **Verify live endpoints**:
   - `GET https://api.alnasrenglishacademy.com/up`
   - `GET https://api.alnasrenglishacademy.com/api/health`
   - `GET https://admin.alnasrenglishacademy.com/api/health`
   - `GET https://api.alnasrenglishacademy.com/api/courses`

## Known Server Pitfalls

- **Empty `500 Internal Server Error` (`content-length: 0`, `text/html`) with `Monolog\Logger` vs `PsrExt\Log\LoggerInterface`**:
  The PHP `psr` PECL extension on cPanel defines an incompatible PSR-3 v1 interface that crashes Monolog 3 whenever Laravel tries to log an error. **Fix**: disable the `psr` extension for PHP 8.4 in cPanel (Select PHP Version / hosting support).
- **`Class "finfo" not found` on image uploads**:
  Ensure the API domain handler uses `ea-php84` with `fileinfo` enabled (not `alt-php84`). Reference handler snippet: `scripts/cpanel-php84.htaccess`.
- **Database safety**:
  Never run `migrate:fresh`, rollback, or unverified `DELETE`/`TRUNCATE` commands on production. Back up first with `backup-db.sh` or phpMyAdmin Export.

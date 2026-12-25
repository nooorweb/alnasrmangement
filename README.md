# Al-Nasr English Language Academy

React staff dashboard + Laravel API + XAMPP MySQL. The existing public Next.js website remains in D:\Al Nasir. Both applications use this API and the same alnasr_academy database.

## Local addresses

- Public website: http://localhost:3000
- Admin: http://localhost:8000/admin/
- Laravel API: http://localhost:8000/api
- XAMPP phpMyAdmin: http://localhost/phpmyadmin

Use PHP 8.4 (installed at C:\php84\php.exe), not XAMPP's PHP 8.0. Apache's PHP configuration does not need to change.

## Folder structure

    alNasir mangment/
      backend/
        app/Http/Controllers/    Authentication, courses, students, enrollments, certificates, finance
        app/Http/Middleware/     Active administrator check
        app/Models/              Database records and relationships
        app/Services/            Enrollment, billing and decimal money calculations
        bootstrap/
        config/
        database/migrations/     Clean Al-Nasr schema
        database/seeders/        Ten courses and hostel settings
        public/admin/           Built React dashboard, logo and certificate template
        routes/                 Public catalog/application and protected admin API
        storage/app/public/     Uploaded course images
        tests/                  Backend feature tests
        .env.example
        artisan
        composer.json
        composer.lock
        phpunit.xml
      frontend/
        public/logo.png and certificate-template.jpeg
        src/components/         Adapted layout, two-copy receipt and certificate preview
        src/App.jsx             Login, dashboard and admin profile
        src/Records.jsx         Courses, students and enrollments
        src/Finance.jsx         Bills, payments, receipts and hostel rates
        src/style.css
        package.json
        package-lock.json
        vite.config.js
      scripts/provision-local.php
      tests/                    SQL import and browser checks
      schema.sql
      README.md

No old Git metadata, old credentials, old students or unrelated modules are included. The old source remains outside this folder at D:\alnasr-legacy-reference-20261209 for reference.

## Fresh XAMPP setup

1. Start MySQL in XAMPP. Copy this folder to C:\xampp\htdocs\alnasr if desired. The root .htaccess prevents Apache from exposing source/configuration files. Laravel is served separately with PHP 8.4.
2. In backend, run composer install. Copy .env.example to .env only on a fresh installation; set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Generate a new application key with php artisan key:generate.
3. Create database alnasr_academy in phpMyAdmin and import schema.sql into the empty database. It includes course seeds and baseline migration records. Run php artisan migrate afterward to apply newer migrations. Alternatively, create the empty database and run php artisan migrate --seed. Do not import the SQL into a database containing live records.
4. Create an administrator with `php artisan alnasr:admin`; the command prompts for a name, email and password. Migrations never create or change administrator accounts. Existing administrators can sign in using their email address.
5. The built admin is already in backend/public/admin. To rebuild it, run npm ci and npm run build:laravel in frontend.
6. From backend, run C:\php84\php.exe artisan serve --host=127.0.0.1 --port=8000.
7. In D:\Al Nasir, set ALNASR_API_URL=http://127.0.0.1:8000/api in .env.local, then run npm install, npm run build and npm start. The local API URL is also the development default.

SQL exports contain no administrator or authentication records. Create administrator accounts explicitly with `php artisan alnasr:admin`.

For frontend development, run npm run dev in frontend and open http://localhost:3001/. Vite proxies API requests to port 8000. The normal built dashboard needs no Vite process.

Laravel uses .env, not a plain-PHP config.php. Keep Laravel's web root at backend/public. Do not serve the backend source directory.

## Courses and admissions

The seed includes daily local classes, full-day local classes, hostel English study, 2/3/6-month online packages, kids English, female classes, Content Creation and IELTS.

- Content Creation: 1 month, Rs. 10,000, online and physical, no extra admission fee.
- IELTS: 45 days, Rs. 25,000, starts 1 January 2027, online and physical, no extra admission fee.
- Unprovided schedules, start dates and seat limits remain blank and display as unannounced.
- Kids English shows the published first-phase fee. Later phases require an explicitly entered confirmed amount.
- Pending applications do not reserve seats. Approval checks the course's available capacity.
- Records with linked financial history cannot be deleted; deactivate the course or cancel the enrollment instead.
- Course images accept JPEG, PNG and WebP, up to 2 MB and 6000 × 6000 pixels.

Use Courses to edit details and active status. Website course pages, fee displays and admission choices read the live API. Reload a page to see an admin change. No hardcoded price fallback is used if the API is unavailable.

Catalog audit, 12 December 2026: the production `/api/courses` endpoint returns all ten seeded courses. The local database and public website source contain ten matching courses: daily English, full-day English, hostel English, online English packages of 2/3/6 months, kids English, female English, Content Creation and IELTS. The initial production API returned an empty list. The reconciliation migration fills that gap without updating existing rows. Existing descriptions, outlines, fees, schedules and blank dates are preserved. Retired `legacy/old-site` IT courses are not part of the current Al-Nasr catalog. The `D:\Alqasim` reference is a broken junction; the available archived management Courses workflow was used alongside Al-Nasr's current module.

## Fees

Approve an enrollment before creating a bill.

- Monthly billing period: YYYY-MM, for example 2027-01.
- Package billing period: package.
- Kids billing period: phase-1 through phase-4. Enter a tuition override for a later phase after its fee is confirmed.
- The first bill includes the course's admission charge; subsequent bills do not repeat it.
- Hostel bills show class tuition, food and rent separately. Initial monthly amounts are Rs. 5,000, Rs. 15,000 and Rs. 3,000.
- Hostel settings update food/rent and the hostel course's shared tuition/admission prices.
- Enrollment has separate fixed course and hostel discounts per bill. Course discount reduces tuition; hostel discount reduces food plus rent. Rates are saved when enrollment is confirmed. New bills, including the first bill at enrollment, apply those discounts automatically and show the remaining balance in Fees. Editing enrollment discounts affects future bills only; existing bills and receipts retain their amounts. Fees also allows an additional one-off bill discount. Partial payments reduce the remaining balance; overpayments are rejected. Students lists only people who are not enrolled or completed; Enrollments keeps enrolled and completed students.
- Bills can be edited provided their total stays above amounts already paid.
- Payments are recorded once using a request key. Issued receipts preserve the amounts and balance at the time of payment.
- After recording a payment in Fees, choose Print receipt. The print layout includes student and office copies.

## Certificates

The Certificates page lists completed enrollments, with student/course filters, free-text search and server-side pagination. Issue a certificate from the enrollment list, then preview and print or save it as a PDF. Each enrollment can have one issued certificate; its number and student, course and enrollment details are saved in the backend snapshot. Issued enrollments cannot be deleted.

The protected admin API provides `GET /api/admin/certificates/enrollments`, `GET /api/admin/certificates` and `POST /api/admin/certificates`. The public `GET /api/certificates/verify/{certificateNumber}` endpoint verifies issued certificate records and returns only certificate identity/course details. Each generated certificate includes a QR code linking to `WEBSITE_URL/verify/{certificateNumber}`; the Al-Nasr public website resolves that page against this API. The frontend bundles `frontend/public/certificate-template.jpeg`, copied from the Management project, so rendering does not depend on that repository at runtime.

The Management artwork itself is branded “Global English Language & Computer Academy, Bannu.” It is preserved as requested; replace it with an Al-Nasr-approved version before issuing certificates if that branding is not intended.

## Checks

From backend:

    php vendor/phpunit/phpunit/phpunit

From the project root:

    php tests/import-schema.php

The import check creates a uniquely named temporary database, verifies schema/seed/migration compatibility and removes only that test database.

The browser integration check requires Playwright and a headless Chromium/Edge executable. With the API and website running, set PLAYWRIGHT_MODULE to the installed Playwright module and run node tests/browser.cjs. It creates clearly marked QA records. Run node tests/concurrent-payments.cjs afterward to verify competing payments against MySQL, then php tests/cleanup-browser.php to remove those fixtures. The receipt test requires student and office copies to fit on one printed page.

Run `node tests/course-catalog.cjs` for the focused catalog check. It verifies the original courses and full new-course outlines, creates and edits a temporary course through authenticated admin, checks public updates and inactive visibility, and exercises all sidebar links at desktop, mobile and short viewport sizes. Its `finally` block removes its temporary course. `ADMIN_URL`, `API_URL`, `WEBSITE_URL` and `BROWSER_PATH` can override local addresses and Edge; it defaults to `admin` / `admin`, with `ADMIN_USERNAME` and `ADMIN_PASSWORD` available for other accounts.

From D:\Al Nasir:

    npm test
    npm run build

## Deployment boundary

This installation is local. A public website cannot connect to your laptop's localhost API. For production, host Laravel with PHP 8.4 and a reachable MySQL database, set APP_URL and WEBSITE_URL, configure the website's server-only ALNASR_API_URL, and rebuild the admin. Keep the database credentials and Laravel .env on the backend only.

## Vercel admin frontend

Import `nooorweb/alnasrmangement` into Vercel, use production branch `main`, and set Root Directory to `frontend`. The `frontend/vercel.json` runs `npm ci` beside the frontend lockfile, builds to `dist`, and serves React routes on reload. The Vercel admin is served at `/`. Existing projects using repository root `.` can retain the root `vercel.json`, which changes into `frontend` before running the equivalent install and build commands. Clear manual dashboard command/output overrides when switching root directories so the selected configuration supplies them.

Add `VITE_API_URL=/api` in Vercel Environment Variables for the desired environments, then redeploy. Vercel proxies `/api/*` and `/media/*` to `https://api.alnasrenglishacademy.com`, so browser requests stay on the admin origin and do not require a new backend CORS origin. `VITE_WEBSITE_URL=https://alnasrenglishacademy.com` is optional and controls the View website link. Do not add database credentials, application keys, or SSH passwords to Vercel; Vite variables are public browser configuration.

The build command fixes the frontend base path at `/` and output at `dist`; no `VITE_BASE_PATH` or `VITE_OUT_DIR` values are needed on Vercel. Frontend-only commits redeploy the Vercel project when Git integration is enabled. Backend changes continue through the separate `backend-deploy` workflow and cPanel setup.

For local frontend development, copy `frontend/.env.example` to `frontend/.env`, run `npm ci` and `npm run dev` in `frontend`, and open `http://localhost:3001/`. The Vite server proxies API calls to local Laravel on port 8000. Run `npm test` for the API client regression check and `npm run build` for a standalone build. Use `npm run build:laravel` when intentionally updating the dashboard bundled at `backend/public/admin`; that build uses `/admin/` for both routing and logos.

Live administration is the default and requires login. Leave `VITE_PREVIEW_MODE` unset or set it to `false` in Vercel. An explicit `VITE_PREVIEW_MODE=true` enables an optional sample preview that blocks writes and makes no production API calls; remove that override and rebuild before managing real courses. Preview does not create or change database records.

The backend must have successful migrations before live login and admin records can work. Migrations do not provision administrator accounts; create one explicitly with `php artisan alnasr:admin` on the server. A frontend build does not create database tables or provision administrators; deploy both the frontend and backend.
## cPanel Git deployment

The production repository is `/home4/globala6/api.alnasrenglishacademy.com/app`, checked out on `backend-deploy`. The API domain document root must be `/home4/globala6/api.alnasrenglishacademy.com/app/public`, using EasyApache PHP 8.4 (`ea-php84`) with Fileinfo enabled. The web handler and deployment CLI must use the same PHP package. The alternative `alt-php84` handler on this host lacks Fileinfo and fails image storage with `Class "finfo" not found`. Only `public/` is served; `.env`, application code and `.git` stay outside the document root.

Course images are stored persistently in `storage/app/public/courses` on this server. The API returns their absolute HTTPS `/media/` URLs to both Vercel frontends, so uploading or replacing an image does not require a website rebuild. Keep this directory writable by the PHP account and preserve it during deployments. `deploy.sh` checks Fileinfo before installing dependencies or applying migrations.

Push backend changes to `main` in `https://github.com/nooorweb/alnasrmangement.git`. The Deploy backend GitHub Actions workflow tests the deployment scripts and publishes only the tracked contents of `backend/` to `backend-deploy`. It does not report production deployment success: the server cron job applies the branch and runs migrations. Frontend-only pushes do not deploy the backend. No SSH key, database password, or cPanel API token is stored in GitHub Actions. The workflow uses GitHub's repository-scoped token to update the deployment branch.

One-time hosting setup:

1. Create a new empty MySQL database and user in cPanel Database Wizard, with all privileges on that database. Create `.env` inside the production repository from `.env.example`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.alnasrenglishacademy.com`, `WEBSITE_URL=https://alnasrenglishacademy.com`, a fresh `APP_KEY`, and production MySQL credentials. Give `.env` permission 600; it is ignored by Git. Preserve the existing application key on later deployments.
2. Open cPanel > Git Version Control > Manage > Pull or Deploy > Update from Remote once to obtain `sync.sh` on `backend-deploy`.
3. Open cPanel > Cron Jobs, select every five minutes (`*/5 * * * *`), and add this command:

       /bin/bash /home4/globala6/api.alnasrenglishacademy.com/app/sync.sh >> /home4/globala6/alnasr-deploy.log 2>&1

The host must allow Cron Jobs and outbound HTTPS to GitHub, Composer and package repositories. SSH terminal access is not needed. Check `/home4/globala6/alnasr-deploy.log` after the first scheduled run; do not treat GitHub's branch-publication success as proof that production migrations ran.

`backend/sync.sh` serializes scheduled runs, fetches the backend-only branch, permits only fast-forward updates and runs `deploy.sh` when the commit differs from the last successful deployment. It records success only after the deployment script exits successfully. An unchanged successful commit is skipped; a failed deployment is retried on the next cron run. For a manual retry of an already successful commit, use cPanel's Deploy HEAD Commit button.

`backend/deploy.sh` serializes deployments, locates PHP 8.4 and Composer (or downloads the official installer with SHA-384 verification), installs locked production dependencies, clears old configuration, runs a compressed MySQL backup, then runs `artisan migrate --force` followed by `artisan migrate:status`. Backups are stored outside the web root in `$HOME/db_backups`; deployment aborts if the database dump fails. The script retains the 14 newest backups. Existing `.env`, dependencies, uploads and runtime files are ignored by Git. Migrations run only after dependency installation and backup succeed; failures stop deployment and are logged outside the public directory.

To also create a backup every day at 02:00 server time, add this cPanel cron entry:

    0 2 * * * /bin/bash /home4/globala6/api.alnasrenglishacademy.com/app/backup-db.sh >> /home4/globala6/alnasr-backup.log 2>&1

The command uses the backend `.env` and PHP 8.4 configuration and keeps the same 14-backup retention limit.

Database changes must be committed as Laravel migrations. Deployments never run `migrate:fresh`, rollback, seeders, or SQL imports. Review schema changes and back up live data before deploying destructive migrations. Do not import `schema.sql` when using migrations. The `2026_12_12_000001_reconcile_public_courses` data migration inserts missing catalog courses and hostel rates, matching courses by slug or case-insensitive trimmed name. It preserves existing course details, active status and prices, and its rollback retains catalog records. The `2026_12_12_000002_provision_default_admin` migration is intentionally empty; create administrators with the existing Artisan command.

Manual deployment remains available through cPanel > Git Version Control > Manage > Pull or Deploy > Update from Remote > Deploy HEAD Commit. Check `/up`, `/api/health`, `/api/courses`, and `/admin/` afterward. The public website's server-only API URL is `https://api.alnasrenglishacademy.com/api`; configure and deploy that website separately.

### Client review demo data

For local or staging review, run from `backend`:

```sh
php artisan migrate --force
php artisan alnasr:demo
```

Creates 21 fictional students: seven without enrollments, seven enrolled, seven completed and ready for certificates, plus two demo courses and 14 bills. Payments are included if an active admin exists. Contacts use dummy phone numbers and example.test emails. Rerunning adds no duplicates. Demo creation is disabled when `APP_ENV=production`.

After taking a database backup, remove demo students and their enrollments, bills, payments, generated certificates and demo courses with one command (also available in production):

```sh
php artisan alnasr:demo --remove
```

Existing records are preserved. Cleanup refuses if a non-demo student uses a demo course. Demo courses appear in the public catalog until removed.

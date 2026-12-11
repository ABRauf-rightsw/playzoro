# Play Zoro

Laravel 13.46, Blade, PHP 8.3, MySQL 8.4, Tailwind 4, Alpine, Three.js and Canvas. This repository contains a local implementation for operator review. It has no live payment provider, ad network or external payout integration. Coins are virtual points. All prices are PKR and all seed values are demonstration settings.

## Local startup on this PC

Laragon has a working PHP 8.3.33 binary. The Windows application policy blocked the PHP 8.2 binary on the default path. Open PowerShell in C:\laragon\www\playzoro, start MySQL in Laragon, then run the following in each terminal.

~~~powershell
$env:Path = "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64;$env:Path"
~~~

Run each command in a separate terminal. Stop with Ctrl+C. A busy port may mean the current development server is already running.

~~~sh
php artisan serve --host=127.0.0.1 --port=8040
php artisan schedule:work
php artisan queue:work database --tries=3 --timeout=55
~~~

Open http://127.0.0.1:8040/ and register. Local mail uses the log driver. Open the newest verification URL for your own account in storage/logs/laravel.log while signed in. Treat that log as confidential. For production configure real SMTP before inviting users. The member portal is at /portal and the console at /admin.

## Administrator access

No default admin or password is seeded. Register an account you control with a unique password. Confirm the identity and ownership of that account before running the following from a trusted shell. Replace the email, then confirm interactively.

~~~sh
php artisan zoro:admin your-address@example.com
~~~

This marks that email verified and grants Super Administrator. Sign in again and enable email sign-in codes under Profile Settings after verifying mail delivery. Do not promote an untrusted registration. Keep the roles permission limited to trusted operators with full administrative authority.

## New installation

Use PHP 8.3+ with PDO MySQL, mbstring, openssl, tokenizer, ctype, XML, DOM, SimpleXML, XMLReader, XMLWriter, fileinfo, curl, GD with WebP, zip, session, filter, hash, iconv and intl. Use Composer 2 and a current Node 24 environment for builds. Check composer check-platform-reqs. SQLite tests need pdo_sqlite. Playwright browser tests use locally installed Chrome.

1. Create an empty UTF-8 MySQL database and dedicated application user. Set its grants to this schema only. The development database is playzoro. Do not reuse local root access on hosting.
2. Run composer install and copy .env.example to .env only if .env does not already exist. Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL and mail configuration. Run php artisan key:generate once for a new installation. Preserve that key across upgrades and restores.
3. Run the following from the project root.

~~~sh
php artisan migrate --seed
php artisan storage:link
npm ci --ignore-scripts
npm run build
~~~

The database queue and database cache work without Redis. Set REDIS_HOST, REDIS_PASSWORD, REDIS_PORT and install phpredis if changing CACHE_STORE or QUEUE_CONNECTION to redis. Adjust the worker connection accordingly. Keep the application clock in UTC. The business day and displayed session times use Asia/Karachi in config/zoro.php.

## Operating the platform

- In Admin, edit Site, Features, Sections, Menu, FAQs and Pages. Media converts uploads to WebP. Copy an image path to the matching field. Use root-relative or HTTPS URLs. Replace the example contact address and review every policy with the operator before launch.
- Plans use a comma-separated HH:MM list. Each time defines one manual opportunity. The window is the number of minutes after the listed start in which activation is allowed. At default settings, activating at 10:45 finishes at 11:45. The clock keeps running after sign-out. Sessions can cross midnight and count toward the activation day. Recovery allows a missed start until local midnight. A late start can block another window when parallel capacity or cooldown is exhausted. Basic is always available. Paid terms are captured at submission, including the price. Renewals extend remaining time. The replace policy switches plans on approval. The wait policy defers approval for different active paid plans. Finish active preserves rewards across a switch.
- The catalog stores versioned-by-snapshot configuration using typed fields validated in config/zoro.php. Operational tables store memberships, payments, ledger entries, claims, sessions, referrals, support, ads and logs. Some modules share tables instead of a table per screen. Membership rows are append-only assignments. The latest assignment determines entitlement. Scheduled tasks handle expiration and settlement. Daily windows and rankings are calculated from persisted records at read time.
- Set account details before activating Methods. Independently verify transfer, payer, date, amount and reference against provider records. No automated receipt verification occurs. Missing references require extra review. Approval is final. Do not use wallet adjustments to certify payment. Receipts and ticket images are private. Only storage/app/public should be linked.
- Game scores are reconstructed from timed inputs. The browser receives challenges and can be automated. Use conservative limits, monitor invalid sessions and review abuse before permitting valuable rewards. Difficulty ranges from 1 to 3. A game awards the integer score divided by its divisor, subject to minimum score and session and daily caps. A game starts counting against the play limit when issued. Only one round per game may run at once. An abandoned round expires after the duration plus 15 seconds.
- Referral rewards require verified accounts and completed mining sessions. They are single-level and independent of payments. Ads are disabled initially. No coins are paid for clicks. Impression and click figures are deduplicated by session and hour and are unsuitable for billing without further fraud controls.
- Keep ZORO_PAYOUTS=false. Both the deployment flag and platform setting must permit a request. Reservations debit the wallet immediately. Cancellation or rejection releases the reservation once. Paid means an operator recorded an external payment. The site cannot initiate a transfer. Review eligibility, limits, conversion, fees and provider rules and obtain Pakistani regulatory, tax, legal and consumer-protection advice before considering activation.
- Reports are integrated into admin record screens. Apply filters before exporting. Downloads are limited to 5,000 records. CSV and XLSX protect against formula interpretation. PDF is a compact text report. The administrative audit log records changes and financial decisions. Database administrators can still edit data directly. Use separate database access controls and off-site logs for tamper resistance.

## cPanel deployment

Build assets locally and deploy public/build with the source and lockfiles. Skip node_modules, tests, local logs, development .env, local storage links and all test databases. Install production packages with composer install --no-dev --prefer-dist --optimize-autoloader on a compatible host. If shell access is unavailable, build vendor on matching PHP and upload it outside the document root. No Node server is needed.

Set the domain document root to /home/ACCOUNT/playzoro/public only. Enable HTTPS, rewrite rules and the bundled public/.htaccess. Deny PHP execution in uploaded media. Set APP_ENV=production, APP_DEBUG=false, APP_URL to the canonical HTTPS origin, SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true and a unique session cookie. Set an authenticated MAIL_MAILER=smtp transport with MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME and MAIL_FROM_ADDRESS. Never publish .env or application logs. Allow the PHP user to write only the required storage and bootstrap/cache directories. Avoid world-writable permissions.

~~~sh
php artisan migrate --force --seed
php artisan storage:link
php artisan optimize
php artisan queue:restart
~~~

In cPanel Cron Jobs use the host's actual PHP 8.3+ CLI path. Run each line once a minute. Use a monitored long-running queue worker instead of the second cron entry where supported.

~~~cron
* * * * * cd /home/ACCOUNT/playzoro && /usr/local/bin/php artisan schedule:run >> storage/logs/cron.log 2>&1
* * * * * cd /home/ACCOUNT/playzoro && /usr/local/bin/php artisan queue:work database --stop-when-empty --max-time=50 --tries=3 --timeout=45 >> storage/logs/worker.log 2>&1
~~~

Verify php artisan schedule:list, php artisan queue:failed and the admin Health screen. Monitor the scheduler timestamp, mail delivery, worker backlog, disk and log rotation. With no cron, mining settles late and reminders will not run. A host that cannot execute these jobs reliably is unsuitable. Tune batch processing and load-test for the expected number of users before launch.

## Backups and recovery

Before deployments and on a regular schedule, capture a transaction-consistent MySQL dump, storage/app (including private uploads), the deployment revision and a separately encrypted copy of secrets including APP_KEY. Store encrypted off-site, restrict access, and test restoration in staging. For recovery pause cron and workers, put the app in maintenance mode, import into a clean database, restore files and the original key, check ledger totals and pending requests, recreate the public link, run migrations, rebuild caches and restart workers. Verify sample accounts and authorized receipt access before reopening. Never run migrate:fresh against an application database.

## Verification

Run php artisan config:clear before tests. php vendor/bin/phpunit uses an isolated in-memory database by default. MySQL tests require a separate disposable schema and DB_CONNECTION and DB_DATABASE environment overrides. Laravel refreshes that schema. Never point tests at the live site. node tests/browser.mjs checks public pages on port 8040. The optional node tests/portal.mjs expects the separately seeded playzoro_qa_1210 MySQL test schema and port 8041. It creates disposable accounts there and launches concurrent PHP processes. Screenshots are stored under storage/app and must stay private.

Production readiness still depends on a security and privacy review, appropriate payment and legal policies, provider reconciliation, real mail delivery, capacity testing, backup rehearsal and hosting validation. CMS controls are structured fields. Layout, some UI strings, legal link routes, game engines and admin navigation remain defined in code. The interface is English. No Urdu translation is included.
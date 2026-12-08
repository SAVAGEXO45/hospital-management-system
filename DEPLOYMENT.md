# Deploying on NairaHost NH Linux Cloud 2GB

NairaHost offers this plan as a Linux VPS with separately available control panels. Verify the target domain, web server, PHP-FPM version, operating system, O/S permissions and database server on the actual host before deploying. This project was verified locally with PHP 8.5 and MySQL 8.0.46. The current Composer lock requires PHP 8.4.1 or later. Verify the exact PHP CLI and PHP-FPM versions with `composer check-platform-reqs --no-dev` using the intended production PHP binary. [NairaHost Linux VPS](https://nairahost.com.ng/linux-vps) · [Laravel deployment](https://laravel.com/docs/13.x/deployment)

## SSH connection

Keep a project-specific SSH alias on the deployment workstation and pin the verified server host key in `known_hosts`. Update the local alias if the VPS address changes. Keep deployment authentication outside the application release.

```sshconfig
Host hospital-vps
    HostName YOUR_VPS_HOST_OR_IP
    Port 22
    User YOUR_AUTHORIZED_DEPLOY_USER
    IdentityFile ~/.ssh/hospital-deploy
    IdentitiesOnly yes
    StrictHostKeyChecking yes
```

## Release setup

1. Create a dedicated operating-system application user, application directory, PHP-FPM pool, and virtual host for the hospital domain. Keep the app separate from any other hosted website and preserve existing server configurations.
2. Install a supported, patched PHP release with Laravel's required extensions and MySQL PDO. Enable GD for handling clinical photograph tests and image validation workflows. Use TLS for remote database access if the database runs on a separate server.
3. Create `hospital_management_production` with `utf8mb4`. Grant migration privileges only on this schema to a dedicated release identity. Give the web runtime only the privileges the app needs to read and write its own tables. Configure encrypted storage or an encrypted volume for the database, uploaded files and backups.
4. Place the project in a release directory outside the document root. Use the project’s `public` directory as the virtual host’s document root and rewrite unmatched paths to `public/index.php`. Restrict PHP execution to that front controller and deny dotfiles and PHP source elsewhere. Configure the domain's HTTPS certificate, redirect HTTP to HTTPS, and ensure the PHP/NGINX upload limits accommodate the application's 8 MiB clinical attachment limit.
5. Configure a server-only `.env` from `.env.production.example`. Use `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, and `SESSION_SECURE_COOKIE=true`. Keep the production `APP_KEY` outside each release and reuse it across releases. Make `storage` and `bootstrap/cache` writable to the app process. Persist `storage/app/private` and `storage/app/public` across deployments. The app serves validated branding uploads through its media endpoint. Keep the private clinical store outside the web root.
6. Build assets in a build environment using the checked-in lock files, and deploy the resulting `public/build` directory. Copy only production source and compiled assets. Exclude local environment files, credentials, logs, runtime caches, test database files, and any local MySQL data directory.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
php artisan hospital:verify-database && php artisan migrate --force
php artisan db:seed --force
php artisan optimize
php artisan migrate:status
```

Run seeding for initial catalog entries only. The supplied seeder adds example catalog entries when absent and preserves existing entries. Create the real administrator interactively with `php artisan hospital:create-admin admin@hospital.example` while connected to the target database. Set approved hospital identity, policies, service details, emergency contact, opening hours and professional credentials before advertising the site.

## Email and online payments

Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` when required, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` from your mail provider. Set `HOSPITAL_MAIL_UPDATES=true` to add minimal portal notifications by email. Run a managed worker for the database queue using `php artisan queue:work --sleep=3 --tries=3 --timeout=60`. Verify SMTP by sending a test notification and verifying password reset delivery to an authorized test inbox.

Set `PAYSTACK_SECRET_KEY` on the server. In Paystack, configure the webhook URL as `https://YOUR-HOSPITAL-DOMAIN/payments/paystack/webhook`. Configure `PAYSTACK_WEBHOOK_SECRET` and `PAYSTACK_WEBHOOK_KEY_ID` if using Paystack's timestamped signing header. For legacy signing the endpoint verifies the `X-Paystack-Signature` HMAC using the API secret key. Verify HTTPS callback and webhook delivery in an authorized Paystack test account before switching credentials to live mode.

Checkout submits the expected balance in kobo. The server re-queries the Verify Transaction endpoint and checks success, reference, amount and currency before crediting an invoice. Verification is idempotent. A provider timeout leaves the payment pending. Staff can open the invoice and use **Check payment status** to reconcile it. Review ambiguous or delayed transactions in the Paystack dashboard before taking alternative payment. [Paystack verification](https://paystack.com/docs/payments/verify-payments/) · [Paystack webhooks](https://paystack.com/docs/payments/webhooks/)

## Backups and rollback

- Before release, capture a schema-specific, consistent database backup using a restricted credential, for example `mysqldump --defaults-extra-file=/secure/hospital-backup.cnf --single-transaction --no-tablespaces --set-gtid-purged=OFF hospital_management_production > hospital-pre-release.sql`. Use encrypted, access-controlled backup storage for the dump, persisted uploads, and separate secrets recovery material.
- Automate backups using the hospital's retention requirements. Regularly verify recovery in an explicitly approved, isolated environment. Preserve the encryption key, backup timing, and database/upload snapshot pairing.
- Deploy using versioned releases, a shared private storage mount, and an atomic current-release switch. Record the pre-release schema version. Run route, authentication, role, booking, clinical attachment and payment test-mode checks with authorized test accounts after a release, then confirm cache and queue configuration with `php artisan about` and `php artisan queue:restart`.
- To revert a code-only failure, switch back to the prior compatible code and compiled assets, rebuild caches, and restart PHP-FPM and queue workers. Pause writes when a failed release introduces a schema incompatibility. Rehearse schema recovery on the isolated target and reconcile post-backup appointments, records and payments before performing an authorized production restore. Use a reviewed forward migration when it preserves current data.

## Current VPS installation

The hospital release is installed at `/srv/hospital-management-system/current`. Versioned code lives under `releases/`. The persistent production environment, uploads, and logs live under `shared/`. The dedicated MySQL user has data access only to `hospital_management_production` after the initial migrations.

The hospital PHP-FPM pool runs under the `hospitalapp` account with its own Unix socket. The dedicated `hospital-management-tls.service` serves Laravel's `public` directory at `https://<VPS_IP>:8444`. Laravel uses this HTTPS URL as `APP_URL` and sets Secure session cookies. The hospital HTTP listener on port `8081` directs GET and HEAD requests to HTTPS and rejects other methods.

The hospital TLS listener reads the VPS's existing Let's Encrypt IP certificate from the root-protected certificate directory configured in `/srv/hospital-management-system/config/tls-nginx.conf`. The existing renewal timer obtains new certificates. The separate `hospital-management-tls-refresh.timer` checks every 15 minutes and reloads only the hospital TLS listener when the source certificate changes. Check both timers and probe the public URL with certificate verification after any certificate configuration change. [Let's Encrypt IP certificates](https://letsencrypt.org/2026/01/15/6day-and-ip-general-availability/)

The hospital's `hospital-management-web.service` also listens on `127.0.0.1:18143`. Access that private listener using the project-specific SSH alias.

```bash
ssh -N -L 127.0.0.1:18143:127.0.0.1:18143 hospital-vps
```

Open `http://127.0.0.1:18143/` while the tunnel runs. Use the public HTTPS address for account flows. When a permanent domain is available, configure its dedicated TLS virtual host, update `APP_URL` and rebuild Laravel's configuration cache. Verify redirects, Secure cookies and the booking workflow at the new address.

The pre-TLS configuration backup is in `/var/backups/hospital-management-system/ip-tls-20261205T182752Z`. To roll back to browse-only public HTTP, restore its `public-8081.conf` and the previous `APP_URL` in the production environment. Preserve all other environment values, including the encryption key and secure cookie setting. Run `php artisan config:cache` as `hospitalapp`, validate the hospital web config with `nginx -t -p /srv/hospital-management-system -c /srv/hospital-management-system/config/nginx.conf`, and reload only `hospital-management-web.service`. Then disable and stop `hospital-management-tls-refresh.timer` and `hospital-management-tls.service`.

To remove the temporary public listener while keeping the private application available, restore the saved hospital Nginx configuration from `/var/backups/hospital-management-system/public-8081-20261205T180936Z/nginx.conf`. Validate it with `nginx -t -p /srv/hospital-management-system -c /srv/hospital-management-system/config/nginx.conf` and reload only the hospital Nginx master with `systemctl kill --kill-who=main --signal=HUP hospital-management-web.service`.

The initial backup directory is `/var/backups/hospital-management-system/20261204T234004Z` (UTC). It contains the pre-migration SQL dump, staged database baseline, and an archive of the hospital's upload directories and service configuration. Manage the production encryption key separately from these archives.

To take this first release offline while preserving its database and storage, stop only the hospital services.

```bash
sudo systemctl stop hospital-management-tls-refresh.timer hospital-management-tls.service hospital-management-web.service hospital-management-php.service
```

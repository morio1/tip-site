# TIP production implementation

The existing demo build remains unchanged (`npm run build` in frontend). The NGO build uses `npm run build -- --mode ngo --base=/`. It adds request forms, donations and the staff portal while retaining the design.

See [the system guide and operational handbook](SYSTEM-GUIDE.md) for module explanations, roles, workflows and launch acceptance criteria.

## Local UI review

From `frontend`, run `npm run review` and open `http://localhost:8443/` and `http://localhost:8443/admin`. Choose the demo administrator button. Fictional submissions, notes, assignments and simulated bank donations are stored only in this browser. No PHP, MySQL, credentials or payment provider is used in review mode. Never enter real personal information. The review API is disabled in every production build.

## cPanel deployment (staging first)

1. Request PHP 8.3+ with PDO MySQL and mbstring, MySQL 8/MariaDB 10.6, HTTPS, Apache rewrite support, cPanel terminal and backups. Create a staging subdomain before launch.
2. Create the database and a dedicated database user. Import `database/schema.sql` in phpMyAdmin into the empty database. Use a limited application database account with SELECT/INSERT/UPDATE permissions after setup.
3. Copy `config.example.php` to `tip-config.php` outside the document root (for `/home/USER/public_html/api`, use `/home/USER/tip-config.php`). Populate database settings and a strong random rate-limit key. Keep file permissions restricted. Never publish it in GitHub.
4. In `frontend`, run `npm ci` and `npm run build -- --mode ngo --base=/` with a Vite-compatible Node version. Upload the contents of `frontend/dist` and `production/public` into the document root, including the hidden `.htaccess` files. Do not upload the whole repository or database schema.
5. Copy `tools/create-admin.php` into a private `tools` directory next to the config file. Run it from the cPanel terminal with `php tools/create-admin.php`. Use a unique strong password; run from a private terminal. Staff provisioning UI, MFA and password recovery are pending.
6. Visit `/admin` over HTTPS. Test each form, notes, status, assignments, role restrictions and bank reconciliation using non-real data. Do not enable bank transfers until finance has approved the official NGO account details. No M-Pesa STK requests are implemented or enabled yet.

## Release gates (not yet production-approved)

- Replace or verify demo project dates, fundraising percentages, membership terms, partner logos/names, impact numbers and stock imagery with NGO-approved facts. Add image rights/consent and local optimized images. Do not imply funding or partnerships that are unverified.
- Confirm the legal entity, official bank and Paybill, accounting policies, privacy notice, retention policy and applicable registration obligations. Publish approved legal notices before collecting real data.
- Add staff provisioning, two-factor authentication, per-officer access scope, password recovery, receipt numbering/export, email delivery and reminders, content management and project tracking.
- M-Pesa: onboard official Daraja account, separate sandbox/live credentials, implement provider payment initiation and provider-side status verification, idempotency, unique transaction references and reconciliation. Never treat a website redirect or unverified callback as success. No payment credentials in source control.
- Complete runtime integration testing with PHP/MySQL on staging, mobile/accessibility checks, defensive security review, backups/restore exercise, monitoring and launch acceptance. This foundation is NOT yet a complete production release.
- Set up a scheduled cleanup of expired rate-limit records (DELETE on `rate_limits` only), database backups, PHP error logs, official transactional email, and HTTPS enforcement in the host's panel.

Bank workflow: donor creates a pending reference, uses official account instructions to transfer, finance compares the statement and amount, then records the unique bank reference. No money is moved or marked confirmed by the public API.

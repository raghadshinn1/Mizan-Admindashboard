# Mizan — Accounting & Cash-Flow Workspace

Mizan is a Laravel 12 / PHP 8.2+ multi-company accounting application for small and medium businesses. It uses server-side authorization, company-scoped records, double-entry journals, fiscal periods, audit logging, and JOD as the default company currency.

## Requirements

- PHP 8.2 or newer with `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pdo`, `pdo_sqlite` (or `pdo_mysql`), `session`, `tokenizer`, `xml`, and `xmlwriter` enabled.
- Composer 2
- Node.js 20+ and npm
- MySQL 8+ for production (SQLite is supported for local evaluation)

## First-time setup

```bash
cp .env.example .env
composer install
php artisan key:generate
# Configure DB_* and MAIL_* in .env before migrating.
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open `/setup` only for the first account/company setup. Once the first user exists, setup is closed. Company administrators sign in at `/admin`; accountants and auditors use `/login`. Platform Owner accounts use `/admin` and are created only through a trusted, controlled deployment process—not public registration.

For a local SQLite database, create `database/database.sqlite` and set `DB_CONNECTION=sqlite` in `.env`. For MySQL, set the host, database, username, and password, then run migrations.

## Main roles

- **Platform Owner (`owner`)**: platform-wide company and administrator oversight. It is separate from a Company Admin.
- **Company Admin (`admin`)**: manages one company, users, company settings, approval limits, and fiscal periods.
- **Accountant (`accountant`)**: enters and reviews accounting transactions within the company's approval authority.
- **Financial Auditor (`viewer`)**: read-only access.

## Accounting controls in the current source

- Company-scoped invoices, contacts, payments, accounts, bank accounts, journals, and fiscal periods.
- Invoice drafts and approval-to-post workflow. Approval authority uses each company's `approval_limit` (default JOD 5,000). Invoices above the configured limit require a Company Admin; invoices at or below it may be approved by an Accountant or Admin. A creator cannot approve their own invoice.
- Posting creates a balanced journal entry; journal numbers are allocated server-side within a database transaction.
- Fiscal-period checks prevent posting into a closed period.
- Audit records are hash-chained and include before/after snapshots for recorded operations.
- Profile name/email/password changes are available from Settings. Password changes require the current password.
- Posted open invoices without posted payments can be voided by a Company Admin through a reversing journal entry. The reversal is recorded as a new posted journal; original ledger rows are not overwritten.
- Custom 403, 404, 419, and 500 error screens.

## AI Invoice Capture

The AI capture service is configured through the application service settings. Configure the provider API key in the environment; never commit keys to source control. Extracted fields must be reviewed by a human before they are used in the accounting workflow. AI output is not a posted accounting record by itself.

## Production security checklist

1. Set `APP_ENV=production`, `APP_DEBUG=false`, and a valid HTTPS `APP_URL`.
2. Generate a unique `APP_KEY` and store secrets in the hosting provider's secret manager.
3. Configure a real mail transport and test password-reset / notification delivery before enabling those flows.
4. Use MySQL/PostgreSQL with backups, least-privilege DB credentials, TLS, and monitored restore tests.
5. Run `composer install --no-dev --optimize-autoloader`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, and `npm run build` during deployment.
6. Keep `.env`, `.git`, `vendor`, `node_modules`, local SQLite databases, logs, and uploaded private documents out of public releases and source archives.
7. Restrict access to private invoice attachments and verify authorization on every download.
8. Configure queue workers, scheduled tasks, storage links, backups, monitoring, and log rotation.
9. Review company data isolation, approval permissions, audit-chain verification, VAT treatment, and local statutory requirements with an accountant before production use.

## Important implementation boundary

This repository is an application project, not a certified accounting product. Some workflows require further implementation and acceptance testing before production: full expense management and receipt enforcement, bank-statement import and reconciliation, invoice edit/detail/print/PDF lifecycle, full credit/debit note posting, complete customer/supplier statements and aging reports, password-reset email delivery, and a comprehensive automated security/accounting test suite. Do not represent these as production-ready until implemented and tested against the target database engine.

## Useful commands

```bash
php artisan route:list
php artisan migrate:status
php artisan test
npm run build
```

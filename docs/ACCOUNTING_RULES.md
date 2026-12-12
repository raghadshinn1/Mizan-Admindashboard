# Mizan — Accounting Rules & Data Boundaries

## Tenant boundary

Every company-owned business record must be queried using the authenticated user's `company_id`. Never trust a submitted `company_id` for company-user actions. Platform Owner operations are the only intentionally cross-company operations and must remain behind `owner.role`.

## Roles

| Role | Intended access |
|---|---|
| Platform Owner (`owner`) | Platform-level company and company-admin oversight |
| Company Admin (`admin`) | Full access within one company; company configuration, team, periods, high-value approvals, reversals |
| Accountant (`accountant`) | Enter invoices, payments and journals; approve invoices up to the company's configured approval limit |
| Financial Auditor (`viewer`) | Read-only company access |

## Invoice lifecycle currently implemented

1. Accountant/Admin creates an invoice draft. Totals are calculated server-side from line items and company tax-rate records.
2. A second authorized user approves it. The creator cannot approve their own invoice.
3. Invoice value at or below `companies.approval_limit` can be approved by an Accountant or Admin. Values above the limit require a Company Admin. The default limit is 5,000.000 in the company's currency.
4. Approval creates a posted journal entry in the same database transaction and changes invoice status to `open`.
5. A Company Admin can void an open posted invoice only if it has no posted payments. The system creates a new reversal entry that swaps every original debit and credit. It does not delete or edit the original posted journal entry.

## Ledger invariants

- Journal entries must have at least two lines and total debits equal total credits to three decimal places.
- Each journal line has either a debit or a credit, never both.
- Posting is blocked when the fiscal period is closed.
- Entry numbers are allocated through company/year-scoped number sequences under a database transaction.
- Audit events form a per-company SHA-256 hash chain. This is tamper-evident, not a substitute for database access controls, backups, and independent monitoring.

## Before production

Validate VAT accounts/rates and tax reporting against Jordanian requirements with a qualified accountant. Add automated tests for tenant isolation, all approval boundaries (including exactly 5,000), duplicate approval/reversal race conditions, period closure, partial payment, receipt enforcement, and hash-chain verification. Review database-engine compatibility: production migrations and checks must be tested on the exact MySQL/PostgreSQL version deployed.

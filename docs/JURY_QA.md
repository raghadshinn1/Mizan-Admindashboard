# Technical jury — suggested questions and answers

**Why Laravel and PDO-backed persistence rather than browser storage?**
Business records and authorization are handled on the server and persisted in a relational database. The browser is a presentation layer; it is not the source of truth for invoice numbers or journal entries.

**How do you prevent unbalanced journal entries?**
The accounting service validates at least two lines and checks debit/credit equality before creating a posted entry. Database constraints also restrict line amounts so a single line cannot carry both debit and credit.

**How is the 5,000 approval rule enforced?**
The backend reads the company's configured approval limit and checks the authenticated user's role before posting. Hiding a button in the UI is not considered authorization.

**Can an invoice creator approve their own invoice?**
No. The server rejects self-approval, even if a user manually submits the endpoint.

**How do you correct a posted invoice?**
Posted ledger rows should not be overwritten. The current void workflow creates a new reversal entry and keeps the original entry as history. Invoices with posted payments must be handled through a separate credit-note/payment-reversal workflow.

**How is company data isolated?**
Company-scoped queries use the authenticated user's company ID and check the company boundary before operating on a route-bound model. Cross-company access is reserved for the Platform Owner routes.

**Is the audit log immutable?**
The application appends hash-chained audit records and does not provide edit/delete screens. Production deployment still needs restricted DB privileges, backups, monitoring, and independent verification; a hash chain alone cannot prevent a database administrator from rewriting all records.

**What remains before production?**
Complete bank reconciliation, full expense and receipt workflows, PDF/print lifecycle, credit/debit note posting, statements/aging reports, password-reset mail delivery, and a full automated test suite. These should be completed and accepted against the production database engine before launch.

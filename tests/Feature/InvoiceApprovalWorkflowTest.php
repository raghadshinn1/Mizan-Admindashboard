<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FiscalPeriod;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\CompanySetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Contact $supplier;
    private Account $expenseAccount;
    private TaxRate $taxRate;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->company = Company::create([
            'name' => 'Approval Test Co',
            'currency_code' => 'JOD',
            'approval_limit' => 5000,
        ]);
        app(CompanySetupService::class)->seedDefaults($this->company);
        $this->supplier = Contact::query()->where('company_id', $this->company->id)->where('type', 'supplier')->firstOrFail();
        $this->expenseAccount = Account::query()->where('company_id', $this->company->id)->where('code', '6000')->firstOrFail();
        $this->taxRate = TaxRate::query()->where('company_id', $this->company->id)->where('code', 'VAT16')->firstOrFail();
    }

    public function test_accountant_can_approve_invoice_within_company_limit(): void
    {
        $creator = $this->user('accountant');
        $approver = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'AI-LOW-001');

        $this->actingAs($approver)
            ->post('/app/invoices/'.$invoice->id.'/approve')
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('open', $invoice->status);
        $this->assertNotNull($invoice->journal_entry_id);
        $this->assertDatabaseHas('journal_entries', ['id' => $invoice->journal_entry_id, 'status' => 'posted']);

        $this->get('/app/purchases')
            ->assertOk()
            ->assertSee($approver->name);
    }

    public function test_purchase_invoice_number_resumes_after_existing_invoices_when_sequence_is_missing(): void
    {
        $creator = $this->user('accountant');
        $firstInvoice = $this->createPurchaseInvoice($creator, 100, 'SEQ-FIRST-001');

        DB::table('number_sequences')
            ->where('company_id', $this->company->id)
            ->where('seq_key', 'PURCH')
            ->where('seq_year', now()->year)
            ->delete();

        $secondInvoice = $this->createPurchaseInvoice($creator, 125, 'SEQ-SECOND-001');

        $this->assertSame(sprintf('PI-%d-0001', now()->year), $firstInvoice->number);
        $this->assertSame(sprintf('PI-%d-0002', now()->year), $secondInvoice->number);
    }

    public function test_only_admin_can_approve_invoice_over_company_limit(): void
    {
        $creator = $this->user('accountant');
        $accountant = $this->user('accountant');
        $admin = $this->user('admin');
        $invoice = $this->createPurchaseInvoice($creator, 5000, 'AI-HIGH-001');

        $this->actingAs($accountant)
            ->post('/app/invoices/'.$invoice->id.'/approve')
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/app/invoices/'.$invoice->id.'/approve')
            ->assertRedirect();

        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_invoice_creator_cannot_approve_their_own_invoice(): void
    {
        $creator = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'AI-SELF-001');

        $this->actingAs($creator)
            ->post('/app/invoices/'.$invoice->id.'/approve')
            ->assertSessionHasErrors('invoice');

        $this->assertSame('draft', $invoice->fresh()->status);
    }

    public function test_ai_capture_page_uses_the_local_extraction_interface(): void
    {
        $this->actingAs($this->user('accountant'))
            ->get('/app/ai-invoice-capture')
            ->assertOk()
            ->assertSee('AI Invoice Capture')
            ->assertSee('Invoice document')
            ->assertSee('Review extracted details')
            ->assertSee('Upload, extract and review invoice details with local processing.');
    }

    public function test_ai_capture_submission_creates_a_real_purchase_draft(): void
    {
        $creator = $this->user('accountant');
        Storage::fake('local');

        $response = $this->actingAs($creator)
            ->post('/app/invoices', [
                'source' => 'ai_capture',
                'type' => 'purchase',
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => 'CAPTURE-2026-001',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'invoice_file' => UploadedFile::fake()->create('captured-supplier.pdf', 100, 'application/pdf'),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Extracted office supplies',
                    'quantity' => '1.000',
                    'unit_price' => '125.000',
                ]],
            ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('redirect', route('ai-capture'));

        $invoice = Invoice::query()->where('supplier_invoice_number', 'CAPTURE-2026-001')->firstOrFail();
        $this->assertSame('draft', $invoice->status);
        $this->assertSame((int) $creator->id, (int) $invoice->created_by);
        $this->assertDatabaseHas('invoice_lines', [
            'invoice_id' => $invoice->id,
            'description' => 'Extracted office supplies',
            'net_amount' => '125.000',
            'tax_amount' => '20.000',
        ]);
        $this->assertNotNull($invoice->attachment_path);
        Storage::disk('local')->assertExists($invoice->attachment_path);
    }

    public function test_purchase_invoice_requires_an_attachment_at_the_company_threshold(): void
    {
        $creator = $this->user('accountant');

        $this->actingAs($creator)
            ->from('/app/purchases')
            ->post('/app/invoices', [
                'type' => 'purchase',
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => 'NO-RECEIPT-001',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Office supplies',
                    'quantity' => '1.000',
                    'unit_price' => '100.000',
                ]],
            ])
            ->assertSessionHasErrors('invoice_verification');

        $this->get('/app/purchases')
            ->assertOk()
            ->assertSeeInOrder([
                'id="billCreateModal"',
                '<p class="flash-error" role="alert">An attachment is required for invoices at or above the company receipt threshold.</p>',
            ], false);
    }

    public function test_supplier_invoice_number_duplicates_are_checked_after_normalization(): void
    {
        $creator = $this->user('accountant');
        $this->createPurchaseInvoice($creator, 100, 'AI-DUP-001');

        $this->actingAs($creator)
            ->from('/app/purchases')
            ->post('/app/invoices', [
                'type' => 'purchase',
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => 'ai dup 001',
                'issue_date' => now()->addDay()->toDateString(),
                'due_date' => now()->addDays(31)->toDateString(),
                'invoice_file' => UploadedFile::fake()->createWithContent('different-invoice.pdf', 'different-content'),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Different supplies',
                    'quantity' => '1.000',
                    'unit_price' => '200.000',
                ]],
            ])
            ->assertSessionHasErrors('invoice_verification');
    }

    public function test_purchase_invoice_is_rejected_when_its_fiscal_period_is_closed(): void
    {
        $creator = $this->user('accountant');
        FiscalPeriod::query()
            ->where('company_id', $this->company->id)
            ->where('year', now()->year)
            ->where('month', now()->month)
            ->update(['status' => 'closed']);

        $this->actingAs($creator)
            ->from('/app/purchases')
            ->post('/app/invoices', [
                'type' => 'purchase',
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => 'CLOSED-PERIOD-001',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'invoice_file' => UploadedFile::fake()->createWithContent('closed-period.pdf', 'closed-period'),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Office supplies',
                    'quantity' => '1.000',
                    'unit_price' => '100.000',
                ]],
            ])
            ->assertSessionHasErrors('invoice_verification');
    }

    public function test_reviewed_server_extraction_is_used_for_invoice_verification(): void
    {
        $creator = $this->user('accountant');
        $path = 'local-ai/'.$this->company->id.'/reviewed-source.pdf';
        Storage::disk('local')->put($path, 'original invoice source');
        $extractionId = \Illuminate\Support\Facades\DB::table('local_invoice_extractions')->insertGetId([
            'company_id' => $this->company->id,
            'user_id' => $creator->id,
            'status' => 'reviewed',
            'path' => $path,
            'original_name' => 'reviewed-source.pdf',
            'result' => json_encode(['data' => [
                'invoice_number' => 'OCR-ORIGINAL-001',
                'invoice_date' => now()->toDateString(),
                'total_amount' => 80,
            ]]),
            'reviewed_data' => json_encode([
                'invoice_number' => 'OCR-EDITED-001',
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'supplier_name' => 'Demo Supplier',
                'subtotal' => 100,
                'tax_amount' => 16,
                'total_amount' => 116,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($creator)
            ->get('/app/purchases?extraction='.$extractionId)
            ->assertOk()
            ->assertSee('OCR-EDITED-001')
            ->assertSee('value="'.$this->supplier->id.'" selected', false)
            ->assertSee('AI source already attached: reviewed-source.pdf. No re-upload needed.')
            ->assertSee('name="lines[0][unit_price]" min="0.001" max="999999999999.999" step="0.001" value="100.000" required', false)
            ->assertSee('name="extraction_id" value="'.$extractionId.'"', false);

        $this->actingAs($creator)
            ->post('/app/invoices', [
                'type' => 'purchase',
                'extraction_id' => $extractionId,
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => 'OCR-EDITED-001',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Extracted supplies',
                    'quantity' => '1.000',
                    'unit_price' => '100.000',
                ]],
            ])
            ->assertRedirect(route('purchases'));

        $invoice = Invoice::query()->where('supplier_invoice_number', 'OCR-EDITED-001')->firstOrFail();
        $this->assertSame('OCR-ORIGINAL-001', $invoice->ocr_extracted['supplier_invoice_number']);
        $this->assertContains('Invoice number was edited after extraction.', $invoice->risk_flags);
        $this->assertContains('Total was edited after extraction.', $invoice->risk_flags);
        $this->assertSame($path, $invoice->attachment_path);
    }

    public function test_ai_capture_cannot_be_submitted_without_a_source_document(): void
    {
        $this->actingAs($this->user('accountant'))
            ->from('/app/ai-invoice-capture')
            ->post('/app/invoices', ['source' => 'ai_capture', 'type' => 'purchase'])
            ->assertSessionHasErrors('invoice_file');
    }

    public function test_payment_above_company_receipt_threshold_requires_a_receipt(): void
    {
        $this->actingAs($this->user('accountant'))
            ->from('/app/payments')
            ->post('/app/payments', [
                'kind' => 'expense',
                'tx_date' => now()->toDateString(),
                'amount' => '50.001',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('receipt');
    }

    public function test_payment_receipt_is_stored_privately_and_download_is_company_scoped(): void
    {
        Storage::fake('local');
        $creator = $this->user('accountant');

        $this->actingAs($creator)
            ->post('/app/payments', [
                'kind' => 'expense',
                'tx_date' => now()->toDateString(),
                'amount' => '60.000',
                'method' => 'cash',
                'notes' => 'Receipt threshold test',
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('payments'));

        $payment = \App\Models\Payment::query()->where('notes', 'Receipt threshold test')->firstOrFail();
        $this->assertNotNull($payment->receipt_path);
        Storage::disk('local')->assertExists($payment->receipt_path);

        $this->get('/app/payments/'.$payment->id.'/receipt')->assertOk();
        $otherCompany = Company::create(['name' => 'Other Co', 'currency_code' => 'JOD']);
        $otherUser = User::create([
            'company_id' => $otherCompany->id,
            'name' => 'Other Accountant',
            'email' => 'other-accountant@example.test',
            'password' => 'secure-password',
            'role' => 'accountant',
            'is_active' => true,
        ]);

        $this->actingAs($otherUser)->get('/app/payments/'.$payment->id.'/receipt')->assertNotFound();
    }

    public function test_admin_void_posts_a_balanced_reversing_entry(): void
    {
        $creator = $this->user('accountant');
        $approver = $this->user('accountant');
        $admin = $this->user('admin');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'AI-VOID-001');

        $this->actingAs($approver)->post('/app/invoices/'.$invoice->id.'/approve')->assertRedirect();
        $invoice->refresh();
        $original = JournalEntry::query()->with('lines')->findOrFail($invoice->journal_entry_id);

        $this->actingAs($admin)
            ->post('/app/invoices/'.$invoice->id.'/void', ['reason' => 'Duplicate supplier invoice'])
            ->assertRedirect();

        $invoice->refresh();
        $reversal = JournalEntry::query()->with('lines')->findOrFail($invoice->void_entry_id);
        $this->assertSame('voided', $invoice->status);
        $this->assertSame('reversal', $reversal->source);
        $this->assertSame((int) $original->id, (int) $reversal->reverses_entry_id);
        $this->assertEquals($original->lines->sum('debit'), $reversal->lines->sum('credit'));
        $this->assertEquals($original->lines->sum('credit'), $reversal->lines->sum('debit'));
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'invoices',
            'row_id' => $invoice->id,
            'action' => 'voided',
        ]);
    }

    public function test_invoice_detail_renders_and_draft_can_be_updated(): void
    {
        $creator = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'EDIT-001');

        $this->actingAs($creator)
            ->get('/app/invoices/'.$invoice->id)
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSee('Print / Save PDF');

        $this->put('/app/invoices/'.$invoice->id, [
            'contact_id' => $this->supplier->id,
            'supplier_invoice_number' => 'EDIT-002',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(45)->toDateString(),
            'lines' => [[
                'account_id' => $this->expenseAccount->id,
                'tax_rate_id' => $this->taxRate->id,
                'description' => 'Updated supplier invoice line',
                'quantity' => '2.000',
                'unit_price' => '100.000',
            ]],
        ])->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('draft', $invoice->status);
        $this->assertSame('EDIT-002', $invoice->supplier_invoice_number);
        $this->assertSame('232.000', $invoice->total);
        $this->assertDatabaseHas('invoice_lines', [
            'invoice_id' => $invoice->id,
            'description' => 'Updated supplier invoice line',
        ]);
    }

    public function test_only_unposted_draft_invoice_can_be_deleted(): void
    {
        $creator = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'DELETE-001');

        $this->actingAs($creator)
            ->delete('/app/invoices/'.$invoice->id)
            ->assertRedirect(route('purchases'));

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'invoices',
            'row_id' => $invoice->id,
            'action' => 'deleted',
        ]);
    }

    public function test_posted_invoice_cannot_be_edited_or_deleted(): void
    {
        $creator = $this->user('accountant');
        $approver = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'POSTED-001');
        $this->actingAs($approver)->post('/app/invoices/'.$invoice->id.'/approve')->assertRedirect();

        $this->actingAs($creator)
            ->put('/app/invoices/'.$invoice->id, [])
            ->assertSessionHasErrors('invoice');
        $this->delete('/app/invoices/'.$invoice->id)
            ->assertSessionHasErrors('invoice');

        $this->assertSame('open', $invoice->fresh()->status);
    }

    public function test_credit_note_posts_a_reversal_against_the_original_accounts(): void
    {
        $creator = $this->user('accountant');
        $invoiceApprover = $this->user('accountant');
        $noteCreator = $this->user('accountant');
        $noteApprover = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'NOTE-BASE-001');
        $this->actingAs($invoiceApprover)->post('/app/invoices/'.$invoice->id.'/approve')->assertRedirect();
        $invoice->refresh();
        $original = JournalEntry::query()->with('lines')->findOrFail($invoice->journal_entry_id);

        $this->actingAs($noteCreator)
            ->post('/app/invoices/'.$invoice->id.'/notes', [
                'doc_kind' => 'credit_note',
                'percentage' => '25',
                'reason' => 'Returned one quarter of stock',
                'issue_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $note = Invoice::query()->where('doc_kind', 'credit_note')->where('related_invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame('draft', $note->status);
        $this->assertSame('29.000', $note->total);

        $this->actingAs($noteApprover)->post('/app/invoices/'.$note->id.'/approve')->assertRedirect();
        $note->refresh();
        $reversal = JournalEntry::query()->with('lines')->findOrFail($note->journal_entry_id);
        $this->assertSame('open', $note->status);
        $this->assertSame((int) $original->lines->firstWhere('account_id', $this->expenseAccount->id)->account_id, (int) $reversal->lines->firstWhere('account_id', $this->expenseAccount->id)->account_id);
        $this->assertEquals(25, (float) $reversal->lines->firstWhere('account_id', $this->expenseAccount->id)->credit);
        $this->assertEquals(29, (float) $reversal->lines->firstWhere(fn ($line) => (float) $line->debit > 0)->debit);
        $this->assertEquals($reversal->lines->sum('debit'), $reversal->lines->sum('credit'));
    }

    public function test_credit_notes_cannot_exceed_original_unpaid_balance(): void
    {
        $creator = $this->user('accountant');
        $approver = $this->user('accountant');
        $invoice = $this->createPurchaseInvoice($creator, 100, 'NOTE-LIMIT-001');
        $this->actingAs($approver)->post('/app/invoices/'.$invoice->id.'/approve')->assertRedirect();
        $noteCreator = $this->user('accountant');

        $this->actingAs($noteCreator)
            ->post('/app/invoices/'.$invoice->id.'/notes', [
                'doc_kind' => 'credit_note',
                'percentage' => '100',
                'reason' => 'Full supplier return',
                'issue_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $this->post('/app/invoices/'.$invoice->id.'/notes', [
            'doc_kind' => 'credit_note',
            'percentage' => '1',
            'reason' => 'Additional return',
            'issue_date' => now()->toDateString(),
        ])->assertSessionHasErrors('percentage');
    }

    public function test_bank_reconciliation_accepts_matching_balances_and_locks_payment(): void
    {
        Storage::fake('local');
        $user = $this->user('accountant');
        $bank = BankAccount::query()->where('company_id', $this->company->id)->firstOrFail();
        $this->actingAs($user)->post('/app/payments', [
            'kind' => 'expense',
            'tx_date' => now()->toDateString(),
            'amount' => '60.000',
            'method' => 'bank_transfer',
            'bank_account_id' => $bank->id,
            'notes' => 'Reconciliation test expense',
            'receipt' => UploadedFile::fake()->create('reconciliation.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('payments'));
        $payment = \App\Models\Payment::query()->where('notes', 'Reconciliation test expense')->firstOrFail();

        $this->post('/app/bank-reconciliation', [
            'bank_account_id' => $bank->id,
            'statement_date' => now()->toDateString(),
            'opening_balance' => '1000.000',
            'closing_balance' => '940.000',
            'payment_ids' => [$payment->id],
        ])->assertRedirect(route('bank-reconciliation'));

        $reconciliation = BankReconciliation::query()->firstOrFail();
        $this->assertSame('940.000', $reconciliation->closing_balance);
        $this->assertDatabaseHas('bank_reconciliation_items', [
            'bank_reconciliation_id' => $reconciliation->id,
            'payment_id' => $payment->id,
            'signed_amount' => '-60.000',
        ]);

        $this->post('/app/bank-reconciliation', [
            'bank_account_id' => $bank->id,
            'statement_date' => now()->toDateString(),
            'opening_balance' => '1000.000',
            'closing_balance' => '940.000',
            'payment_ids' => [$payment->id],
        ])->assertSessionHasErrors('payment_ids');
    }

    public function test_bank_reconciliation_rejects_a_closing_balance_mismatch(): void
    {
        Storage::fake('local');
        $user = $this->user('accountant');
        $bank = BankAccount::query()->where('company_id', $this->company->id)->firstOrFail();
        $this->actingAs($user)->post('/app/payments', [
            'kind' => 'expense',
            'tx_date' => now()->toDateString(),
            'amount' => '60.000',
            'method' => 'bank_transfer',
            'bank_account_id' => $bank->id,
            'notes' => 'Mismatch test expense',
            'receipt' => UploadedFile::fake()->create('mismatch.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('payments'));
        $payment = \App\Models\Payment::query()->where('notes', 'Mismatch test expense')->firstOrFail();

        $this->post('/app/bank-reconciliation', [
            'bank_account_id' => $bank->id,
            'statement_date' => now()->toDateString(),
            'opening_balance' => '1000.000',
            'closing_balance' => '941.000',
            'payment_ids' => [$payment->id],
        ])->assertSessionHasErrors('closing_balance');

        $this->assertSame(0, BankReconciliation::query()->count());
    }

    private function user(string $role): User
    {
        static $sequence = 0;
        $sequence++;

        return User::create([
            'company_id' => $this->company->id,
            'name' => ucfirst($role).' '.$sequence,
            'email' => $role.$sequence.'@approval.test',
            'password' => 'secure-password',
            'role' => $role,
            'is_active' => true,
            'created_at' => now(),
        ]);
    }

    private function createPurchaseInvoice(User $creator, float $unitPrice, string $supplierNumber): Invoice
    {
        $this->actingAs($creator)
            ->post('/app/invoices', [
                'type' => 'purchase',
                'contact_id' => $this->supplier->id,
                'supplier_invoice_number' => $supplierNumber,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'invoice_file' => UploadedFile::fake()->createWithContent('supplier-invoice.pdf', 'invoice-'.$supplierNumber),
                'lines' => [[
                    'account_id' => $this->expenseAccount->id,
                    'tax_rate_id' => $this->taxRate->id,
                    'description' => 'Captured supplier invoice',
                    'quantity' => '1.000',
                    'unit_price' => number_format($unitPrice, 3, '.', ''),
                ]],
            ])
            ->assertRedirect(route('purchases'));

        return Invoice::query()->where('supplier_invoice_number', $supplierNumber)->firstOrFail();
    }
}
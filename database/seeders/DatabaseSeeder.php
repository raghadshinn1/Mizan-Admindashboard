<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FiscalPeriod;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\InvoiceReminder;
use App\Models\Payment;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\CompanySetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(CompanySetupService $setup, AccountingService $accounting): void
    {
        DB::transaction(function () use ($setup, $accounting) {
            $company = Company::firstOrCreate(
                ['name' => 'Mizan Demo Company'],
                [
                    'tax_number' => '313422760',
                    'currency_code' => 'JOD',
                    'approval_limit' => 5000,
                    'receipt_threshold' => 50,
                ]
            );
            $company->update([
                'tax_number' => '313422760',
                'currency_code' => 'JOD',
                'approval_limit' => 5000,
                'receipt_threshold' => 50,
            ]);

            $setup->seedDefaults($company);

            User::updateOrCreate(
                ['email' => 'owner@mizan.demo'],
                [
                    'company_id' => null,
                    'name' => 'Platform Owner',
                    'password' => Hash::make('Password123!'),
                    'role' => 'owner',
                    'is_active' => true,
                ]
            );

            TaxRate::firstOrCreate(
                ['company_id' => $company->id, 'code' => 'VAT0'],
                ['name' => 'Zero rated', 'rate' => 0]
            );

            $admin = User::updateOrCreate(
                ['email' => 'admin@mizan.demo'],
                [
                    'company_id' => $company->id,
                    'name' => 'Demo Administrator',
                    'password' => Hash::make('Password123!'),
                    'role' => 'admin',
                    'is_active' => true,
                ]
            );
            $accountant = User::updateOrCreate(
                ['email' => 'accountant@mizan.demo'],
                [
                    'company_id' => $company->id,
                    'name' => 'Sara Accountant',
                    'password' => Hash::make('Password123!'),
                    'role' => 'accountant',
                    'is_active' => true,
                ]
            );
            User::updateOrCreate(
                ['email' => 'viewer@mizan.demo'],
                [
                    'company_id' => $company->id,
                    'name' => 'Omar Viewer',
                    'password' => Hash::make('Password123!'),
                    'role' => 'viewer',
                    'is_active' => true,
                ]
            );

            $contacts = [
                ['customer', 'Amman Tech Store', '310111111', '0791111111', 'accounts@amman-tech.jo'],
                ['customer', 'Petra Trading Co.', '310222222', '0792222222', 'billing@petra-trading.jo'],
                ['both', 'Jordan Office Solutions', '310333333', '0793333333', 'sales@jos.jo'],
                ['supplier', 'Zain Cloud Services', '310444444', '0794444444', 'finance@zaincloud.jo'],
                ['supplier', 'Al-Salam Office Supplies', '310555555', '0795555555', 'accounting@alsalam.jo'],
            ];
            foreach ($contacts as [$type, $name, $taxNumber, $phone, $email]) {
                Contact::firstOrCreate(
                    ['company_id' => $company->id, 'name' => $name],
                    ['type' => $type, 'tax_number' => $taxNumber, 'phone' => $phone, 'email' => $email, 'is_active' => true]
                );
            }

            for ($offset = 11; $offset >= 0; $offset--) {
                $periodDate = now()->startOfMonth()->subMonths($offset);
                $period = FiscalPeriod::firstOrCreate(
                    ['company_id' => $company->id, 'year' => $periodDate->year, 'month' => $periodDate->month],
                    ['status' => 'open']
                );
                $period->update(['status' => 'open', 'filed_by' => null, 'filed_at' => null, 'reopened_by' => null, 'reopened_at' => null, 'reopen_reason' => null]);
            }

            $bank = BankAccount::where('company_id', $company->id)->first();
            if ($bank) {
                $bank->update(['name' => 'Arab Bank - Main JOD', 'iban' => 'JO94ARAB00000000000000123456']);
            }

            $tax16 = TaxRate::where('company_id', $company->id)->where('code', 'VAT16')->firstOrFail();
            $tax0 = TaxRate::where('company_id', $company->id)->where('code', 'VAT0')->firstOrFail();
            $salesAccount = Account::where('company_id', $company->id)->where('code', '4000')->firstOrFail();
            $expenseAccount = Account::where('company_id', $company->id)->where('code', '6000')->firstOrFail();
            $customers = Contact::where('company_id', $company->id)->whereIn('type', ['customer', 'both'])->get();
            $suppliers = Contact::where('company_id', $company->id)->whereIn('type', ['supplier', 'both'])->get();

            $seedOpenInvoice = function (
                string $number,
                string $type,
                Contact $contact,
                Account $lineAccount,
                TaxRate $taxRate,
                string $description,
                float $net,
                string $issueDate
            ) use ($company, $accountant, $admin, $accounting) {
                $invoice = Invoice::with('lines')->where('company_id', $company->id)->where('number', $number)->first();
                if ($invoice) {
                    return $invoice;
                }

                $tax = round($net * (float) $taxRate->rate / 100, 3);
                $total = round($net + $tax, 3);
                $invoice = Invoice::create([
                    'company_id' => $company->id,
                    'type' => $type,
                    'doc_kind' => 'invoice',
                    'contact_id' => $contact->id,
                    'number' => $number,
                    'issue_date' => $issueDate,
                    'due_date' => now()->parse($issueDate)->addDays(30)->toDateString(),
                    'subtotal' => $net,
                    'tax_total' => $tax,
                    'total' => $total,
                    'status' => 'draft',
                    'created_by' => $accountant->id,
                    'created_at' => now()->parse($issueDate),
                ]);
                InvoiceLine::create([
                    'invoice_id' => $invoice->id,
                    'account_id' => $lineAccount->id,
                    'tax_rate_id' => $taxRate->id,
                    'tax_rate' => $taxRate->rate,
                    'description' => $description,
                    'quantity' => 1,
                    'unit_price' => $net,
                ]);

                if ($type === 'sales') {
                    $lines = [[
                        'account_id' => $accounting->accountId($company->id, '1100'),
                        'contact_id' => $contact->id,
                        'description' => 'Accounts receivable',
                        'debit' => $total,
                        'credit' => 0,
                    ], [
                        'account_id' => $lineAccount->id,
                        'contact_id' => $contact->id,
                        'description' => $description,
                        'debit' => 0,
                        'credit' => $net,
                    ]];
                    if ($tax > 0) {
                        $lines[] = [
                            'account_id' => $accounting->accountId($company->id, '2200'),
                            'contact_id' => $contact->id,
                            'description' => 'Output tax',
                            'debit' => 0,
                            'credit' => $tax,
                        ];
                    }
                } else {
                    $lines = [[
                        'account_id' => $lineAccount->id,
                        'contact_id' => $contact->id,
                        'description' => $description,
                        'debit' => $net,
                        'credit' => 0,
                    ]];
                    if ($tax > 0) {
                        $lines[] = [
                            'account_id' => $accounting->accountId($company->id, '1300'),
                            'contact_id' => $contact->id,
                            'description' => 'Input tax',
                            'debit' => $tax,
                            'credit' => 0,
                        ];
                    }
                    $lines[] = [
                        'account_id' => $accounting->accountId($company->id, '2000'),
                        'contact_id' => $contact->id,
                        'description' => 'Accounts payable',
                        'debit' => 0,
                        'credit' => $total,
                    ];
                }

                $entry = $accounting->createPostedEntry(
                    $company->id,
                    $admin,
                    'Invoice ' . $number,
                    $issueDate,
                    'invoice',
                    $lines
                );
                $invoice->update([
                    'status' => 'open',
                    'journal_entry_id' => $entry->id,
                    'approved_by' => $admin->id,
                    'approved_at' => now()->parse($issueDate)->addDay(),
                ]);

                return $invoice->fresh();
            };

            $today = now();
            $sales1 = $seedOpenInvoice('SI-2026-0001', 'sales', $customers->first(), $salesAccount, $tax16, 'Cloud software subscription', 1850, $today->copy()->subDays(18)->toDateString());
            $sales2 = $seedOpenInvoice('SI-2026-0002', 'sales', $customers->get(1), $salesAccount, $tax16, 'IT consulting and support', 3200, $today->copy()->subDays(10)->toDateString());
            $sales3 = $seedOpenInvoice('SI-2026-0003', 'sales', $customers->get(2), $salesAccount, $tax0, 'Office implementation services', 950, $today->copy()->subDays(4)->toDateString());
            $purchase1 = $seedOpenInvoice('PI-2026-0001', 'purchase', $suppliers->first(), $expenseAccount, $tax16, 'Cloud infrastructure', 780, $today->copy()->subDays(14)->toDateString());
            $purchase2 = $seedOpenInvoice('PI-2026-0002', 'purchase', $suppliers->get(1), $expenseAccount, $tax16, 'Printer toner and stationery', 420, $today->copy()->subDays(6)->toDateString());

            $seedPayment = function (
                string $reference,
                string $kind,
                ?Invoice $invoice,
                ?Contact $contact,
                float $amount,
                string $method,
                string $date,
                string $notes
            ) use ($company, $accounting, $accountant, $admin, $bank) {
                if (Payment::where('company_id', $company->id)->where('reference', $reference)->exists()) {
                    return;
                }

                $cashId = $accounting->accountId($company->id, '1000');
                $counterCode = $kind === 'payment_in' ? '1100' : ($kind === 'payment_out' ? '2000' : '6000');
                $counterId = $accounting->accountId($company->id, $counterCode);
                $lines = $kind === 'payment_in'
                    ? [
                        ['account_id' => $cashId, 'contact_id' => $contact?->id, 'debit' => $amount, 'credit' => 0],
                        ['account_id' => $counterId, 'contact_id' => $contact?->id, 'debit' => 0, 'credit' => $amount],
                    ]
                    : [
                        ['account_id' => $counterId, 'contact_id' => $contact?->id, 'debit' => $amount, 'credit' => 0],
                        ['account_id' => $cashId, 'contact_id' => $contact?->id, 'debit' => 0, 'credit' => $amount],
                    ];

                $entry = $accounting->createPostedEntry(
                    $company->id,
                    $accountant,
                    $notes,
                    $date,
                    'payment',
                    $lines
                );
                Payment::create([
                    'company_id' => $company->id,
                    'kind' => $kind,
                    'contact_id' => $contact?->id,
                    'invoice_id' => $invoice?->id,
                    'account_id' => $counterId,
                    'bank_account_id' => $method === 'cash' ? null : $bank?->id,
                    'journal_entry_id' => $entry->id,
                    'tx_date' => $date,
                    'amount' => $amount,
                    'method' => $method,
                    'reference' => $reference,
                    'notes' => $notes,
                    'status' => 'posted',
                    'created_by' => $accountant->id,
                    'approved_by' => $admin->id,
                    'created_at' => now()->parse($date),
                ]);
            };

            $seedPayment('RCPT-2026-001', 'payment_in', $sales1, $sales1->contact, 1000, 'bank_transfer', $today->copy()->subDays(8)->toDateString(), 'Partial collection for SI-2026-0001');
            $seedPayment('RCPT-2026-002', 'payment_in', $sales2, $sales2->contact, (float) $sales2->total, 'cliq', $today->copy()->subDays(3)->toDateString(), 'Full collection for SI-2026-0002');

            $sales1->update(['due_date' => $today->copy()->subDays(7)->toDateString()]);
            $sales3->update(['due_date' => $today->copy()->subDays(4)->toDateString()]);
            $outstanding = max(0, (float) $sales1->total - 1000);
            InvoiceReminder::updateOrCreate(
                ['company_id' => $company->id, 'invoice_id' => $sales1->id, 'status' => 'draft'],
                [
                    'created_by' => $accountant->id,
                    'recipient_email' => $sales1->contact->email ?: 'accounts@amman-tech.jo',
                    'subject' => 'Friendly payment reminder - ' . $sales1->number,
                    'body' => 'Dear ' . ($sales1->contact->name ?: 'Valued customer') . ",\n\nThis is a friendly reminder that invoice {$sales1->number} was due on "
                        . $today->copy()->subDays(7)->format('d M Y')
                        . " and has an outstanding balance of JOD " . number_format($outstanding, 3)
                        . ".\n\nPlease arrange the remaining payment at your earliest convenience.",
                    'tone' => 'professional',
                    'days_overdue' => 7,
                    'outstanding_amount' => number_format($outstanding, 3, '.', ''),
                ]
            );

            InvoiceReminder::updateOrCreate(
                ['company_id' => $company->id, 'invoice_id' => $sales3->id, 'status' => 'draft'],
                [
                    'created_by' => $accountant->id,
                    'recipient_email' => $sales3->contact->email ?: 'billing@petra-trading.jo',
                    'subject' => 'Review required: overdue invoice ' . $sales3->number,
                    'body' => 'Dear ' . ($sales3->contact->name ?: 'Valued customer') . ",\n\nA payment remains outstanding for invoice {$sales3->number}. The outstanding balance is JOD "
                        . number_format((float) $sales3->total, 3)
                        . ". Please review the balance and confirm when payment will be made.",
                    'tone' => 'professional',
                    'days_overdue' => 4,
                    'outstanding_amount' => number_format((float) $sales3->total, 3, '.', ''),
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]
            );
            $seedPayment('PAY-2026-001', 'payment_out', $purchase1, $purchase1->contact, (float) $purchase1->total, 'bank_transfer', $today->copy()->subDays(5)->toDateString(), 'Payment for PI-2026-0001');
            $seedPayment('EXP-2026-001', 'expense', null, $suppliers->get(1), 85, 'card', $today->copy()->subDays(2)->toDateString(), 'Courier and delivery charges');

            if (! Invoice::where('company_id', $company->id)->where('number', 'SI-2026-0004')->exists()) {
                $draft = Invoice::create([
                    'company_id' => $company->id,
                    'type' => 'sales',
                    'doc_kind' => 'invoice',
                    'contact_id' => $customers->first()->id,
                    'number' => 'SI-2026-0004',
                    'issue_date' => $today->toDateString(),
                    'due_date' => $today->copy()->addDays(30)->toDateString(),
                    'subtotal' => 500,
                    'tax_total' => 80,
                    'total' => 580,
                    'status' => 'draft',
                    'created_by' => $accountant->id,
                    'created_at' => now(),
                ]);
                InvoiceLine::create([
                    'invoice_id' => $draft->id,
                    'account_id' => $salesAccount->id,
                    'tax_rate_id' => $tax16->id,
                    'tax_rate' => 16,
                    'description' => 'Draft maintenance package',
                    'quantity' => 1,
                    'unit_price' => 500,
                ]);
            }
        });

        $this->command?->info('Demo seed completed. Login: admin@mizan.demo / Password123!');
    }
}

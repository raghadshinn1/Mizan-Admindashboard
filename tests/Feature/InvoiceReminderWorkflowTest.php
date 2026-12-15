<?php

namespace Tests\Feature;

use App\Mail\OverdueInvoiceReminder;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\InvoiceReminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvoiceReminderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_accountant_can_review_and_send_a_draft_reminder(): void
    {
        Mail::fake();

        $company = Company::create(['name' => 'Reminder Co', 'currency_code' => 'JOD']);
        $customer = Contact::create([
            'company_id' => $company->id,
            'type' => 'customer',
            'name' => 'Customer One',
            'email' => 'customer@example.test',
            'is_active' => true,
        ]);
        $accountant = User::create([
            'company_id' => $company->id,
            'name' => 'Company Accountant',
            'email' => 'accountant@example.test',
            'password' => 'secure-password',
            'role' => 'accountant',
            'is_active' => true,
        ]);
        $invoice = Invoice::create([
            'company_id' => $company->id,
            'type' => 'sales',
            'doc_kind' => 'invoice',
            'contact_id' => $customer->id,
            'number' => 'INV-REM-001',
            'issue_date' => now()->subDays(30)->toDateString(),
            'due_date' => now()->subDays(10)->toDateString(),
            'subtotal' => 100,
            'tax_total' => 16,
            'total' => 116,
            'status' => 'draft',
            'created_by' => $accountant->id,
        ]);
        $reminder = InvoiceReminder::create([
            'company_id' => $company->id,
            'invoice_id' => $invoice->id,
            'recipient_email' => 'customer@example.test',
            'subject' => 'Payment reminder',
            'body' => 'Please arrange payment.',
            'tone' => 'professional',
            'days_overdue' => 10,
            'outstanding_amount' => 116,
            'status' => 'draft',
        ]);

        $this->actingAs($accountant)
            ->put('/app/invoice-reminders/'.$reminder->id, [
                'recipient_email' => 'customer@example.test',
                'subject' => 'Revised payment reminder',
                'body' => 'Please review and arrange payment for invoice INV-REM-001.',
            ])
            ->assertRedirect();

        $reminder->refresh();
        $this->assertNotNull($reminder->reviewed_at);
        $this->assertSame('Revised payment reminder', $reminder->subject);

        $this->actingAs($accountant)
            ->post('/app/invoice-reminders/'.$reminder->id.'/send')
            ->assertRedirect();

        Mail::assertSent(OverdueInvoiceReminder::class, function (OverdueInvoiceReminder $mail) {
            return $mail->hasTo('customer@example.test');
        });
        $this->assertSame('sent', $reminder->fresh()->status);
    }

    public function test_viewer_cannot_review_or_send_reminders(): void
    {
        $company = Company::create(['name' => 'Viewer Reminder Co', 'currency_code' => 'JOD']);
        $viewer = User::create([
            'company_id' => $company->id,
            'name' => 'Viewer',
            'email' => 'viewer-reminder@example.test',
            'password' => 'secure-password',
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $customer = Contact::create([
            'company_id' => $company->id,
            'type' => 'customer',
            'name' => 'Customer',
            'email' => 'customer2@example.test',
            'is_active' => true,
        ]);
        $invoice = Invoice::create([
            'company_id' => $company->id,
            'type' => 'sales',
            'doc_kind' => 'invoice',
            'contact_id' => $customer->id,
            'number' => null,
            'issue_date' => now()->subDays(30)->toDateString(),
            'due_date' => now()->subDays(10)->toDateString(),
            'subtotal' => 50,
            'tax_total' => 0,
            'total' => 50,
            'status' => 'draft',
            'created_by' => $viewer->id,
        ]);
        $reminder = InvoiceReminder::create([
            'company_id' => $company->id,
            'invoice_id' => $invoice->id,
            'recipient_email' => 'customer2@example.test',
            'subject' => 'Payment reminder',
            'body' => 'Please arrange payment.',
            'days_overdue' => 10,
            'outstanding_amount' => 50,
            'status' => 'draft',
        ]);

        $this->actingAs($viewer)
            ->put('/app/invoice-reminders/'.$reminder->id, [
                'recipient_email' => 'customer2@example.test',
                'subject' => 'Updated',
                'body' => 'Updated body',
            ])
            ->assertForbidden();
    }
}

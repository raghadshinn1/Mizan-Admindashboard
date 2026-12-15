<?php

namespace App\Http\Controllers;

use App\Mail\OverdueInvoiceReminder;
use App\Models\InvoiceReminder;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InvoiceReminderController extends Controller
{
    private function owned(Request $request, InvoiceReminder $reminder): InvoiceReminder
    {
        abort_unless((int) $reminder->company_id === (int) $request->user()->company_id, 404);
        abort_unless(in_array($request->user()->role, ['admin', 'accountant'], true), 403);
        return $reminder;
    }

    public function update(Request $request, InvoiceReminder $reminder, AuditTrailService $audit): RedirectResponse
    {
        $reminder = $this->owned($request, $reminder);
        abort_unless($reminder->status === 'draft', 409, 'Only draft reminders can be reviewed.');

        $data = $request->validate([
            'recipient_email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $reminder->update($data + [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $audit->record((int) $reminder->company_id, 'invoice_reminders', $reminder->id, 'reviewed', null, $data);
        return back()->with('status', 'Reminder draft saved for review.');
    }

    public function send(Request $request, InvoiceReminder $reminder, AuditTrailService $audit): RedirectResponse
    {
        $reminder = $this->owned($request, $reminder);
        abort_unless($reminder->status === 'draft', 409, 'This reminder is no longer available for sending.');
        abort_unless($reminder->reviewed_at !== null, 422, 'Review and save the reminder before sending.');

        try {
            Mail::to($reminder->recipient_email)->send(
                new OverdueInvoiceReminder($reminder->subject, $reminder->body)
            );
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['reminder' => 'The reminder could not be sent. Check mail configuration and try again.']);
        }

        $reminder->update([
            'status' => 'sent',
            'sent_by' => $request->user()->id,
            'sent_at' => now(),
        ]);

        $audit->record((int) $reminder->company_id, 'invoice_reminders', $reminder->id, 'sent', null, [
            'recipient_email' => $reminder->recipient_email,
            'invoice_id' => $reminder->invoice_id,
        ]);

        return back()->with('status', 'Reminder sent to the customer.');
    }
}

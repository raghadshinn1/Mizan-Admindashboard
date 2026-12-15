<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceReminder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PrepareOverdueInvoiceReminders extends Command
{
    protected $signature = 'reminders:prepare-overdue {--limit=25}';

    protected $description = 'Prepare draft follow-up emails for overdue sales invoices';

    public function handle(): int
    {
        $today = Carbon::today();
        $limit = max(1, min((int) $this->option('limit'), 100));
        $cooldown = (int) config('invoice_reminders.cooldown_days', 7);
        $created = 0;

        $invoices = Invoice::query()
            ->with(['contact:id,name,email', 'payments:id,invoice_id,kind,status,amount'])
            ->where('type', 'sales')
            ->where('doc_kind', 'invoice')
            ->where('status', 'open')
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->limit($limit * 3)
            ->get();

        foreach ($invoices as $invoice) {
            if ($created >= $limit) break;

            $paid = $invoice->payments
                ->where('kind', 'payment_in')
                ->where('status', 'posted')
                ->sum('amount');
            $outstanding = max(0, (float) $invoice->total - (float) $paid);

            if ($outstanding < 0.0005 || ! $invoice->contact?->email) continue;

            $hasDraft = InvoiceReminder::query()
                ->where('invoice_id', $invoice->id)
                ->where('status', 'draft')
                ->exists();
            if ($hasDraft) continue;

            $cooldownCutoff = $today->copy()->subDays($cooldown);
            $sentRecently = InvoiceReminder::query()
                ->where('invoice_id', $invoice->id)
                ->where('status', 'sent')
                ->where('sent_at', '>=', $cooldownCutoff)
                ->exists();
            if ($sentRecently) continue;

            $daysOverdue = (int) Carbon::parse($invoice->due_date)->diffInDays($today);
            $customerName = $invoice->contact->name ?: 'Valued customer';
            $currency = $invoice->company?->currency_code ?? 'JOD';

            InvoiceReminder::create([
                'company_id' => $invoice->company_id,
                'invoice_id' => $invoice->id,
                'recipient_email' => $invoice->contact->email,
                'subject' => 'Payment reminder for invoice ' . $invoice->number,
                'body' => "Dear {$customerName},\n\nThis is a polite reminder that invoice {$invoice->number} was due on "
                    . Carbon::parse($invoice->due_date)->format('d M Y')
                    . " and has an outstanding balance of {$currency} "
                    . number_format($outstanding, 3)
                    . " ({$daysOverdue} days overdue).\n\nPlease arrange payment at your earliest convenience."
                    . "\n\nKind regards",
                'tone' => 'professional',
                'days_overdue' => $daysOverdue,
                'outstanding_amount' => number_format($outstanding, 3, '.', ''),
                'status' => 'draft',
            ]);

            $created++;
        }

        $this->info("Prepared {$created} overdue invoice reminder draft(s).");
        return self::SUCCESS;
    }
}

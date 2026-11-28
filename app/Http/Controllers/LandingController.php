<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index()
    {
        return view('landing', [
            'chips' => [
                '16% sales tax', 'Sequential journal entries', 'Receivables collection', 'Audit log',
                'Smart invoice review', 'Customer statements', 'Chart of accounts', 'English & Arabic',
            ],
            'features' => [
                ['⚡', 'Fast performance', 'Create an invoice and its journal entry in seconds.'],
                ['🔒', 'Built-in controls', 'Segregation of duties, approval limits and period locks.'],
                ['🧠', 'Smart review', 'Get alerts for duplicate invoices and unusual amounts.'],
                ['📈', 'Instant reports', 'Income statement and balance sheet in one click.'],
                ['🌐', 'English & Arabic', 'A full interface in both LTR and RTL.'],
                ['🧾', 'Tax ready', 'File your 16% sales tax return without manual math.'],
            ],
            'tools' => [
                ['🧾', 'Smart invoice review', 'Catches duplicates and unusual amounts before they reach your books.', '−90%'],
                ['📊', 'Sales tax return', 'Calculates 16% automatically and locks the period once filed.', '16%'],
                ['💳', 'Receivables collection', 'Alerts for overdue invoices and partial payments with a clear history.', 'JOD'],
                ['📚', 'Full audit log', 'Who did what and when, with no way to edit or delete.', '100%'],
            ],
            'tabs' => [
                ['Invoices', 'Upload an invoice. Mizan reviews it and sends it for approval.', [['INV-0042', 'JOD 1,160'], ['Tax 16%', 'JOD 160']]],
                ['Collections', 'Track what customers owe and record partial payments easily.', [['Horizon Co.', '12 days overdue'], ['Balance', 'JOD 2,400']]],
                ['Journal', 'Every transaction creates a sequential entry. Voids use a reversing entry.', [['JE-0108', 'Posted'], ['JE-0109', 'Reversing entry']]],
                ['Tax', 'Prepare your sales tax return and lock the period after filing.', [['Period', 'October'], ['Status', 'Ready to file']]],
            ],
            // Sample reviews: replace with real ones before presenting
            'reviews' => [
                ['Mizan changed how I follow up on receivables. Everything is clear now.', 'S. Hamdan, Amman'],
                ['The instant reports save me hours every month.', 'L. Nasser, Irbid'],
                ['My tax return is ready with no manual calculations.', 'K. Odeh, Zarqa'],
                ['Finally, a system that understands small businesses here.', 'H. Saleh, Aqaba'],
            ],
        ]);
    }

    public function subscribe(Request $request)
    {
        $request->validate(
            ['email' => ['required', 'email:rfc', 'max:150']],
            [
                'email.required' => 'Enter your email address.',
                'email.email' => 'Enter a valid email address.',
            ]
        );

        // Later: store the email in a subscribers table or send it with Mail
        return redirect()->to(route('home').'#top')->with('ok', "Thanks! We'll be in touch soon.");
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Services\InvoiceVerificationService;

class InvoiceController extends Controller
{

public function store(Request $request, InvoiceVerificationService $verifier)
{
    $data = $request->validate([
        'contact_id'          => 'required|integer',
        'supplier_invoice_number' => 'required|string|max:60',
        'issue_date'          => 'required|date',
        'due_date'            => 'required|date|after_or_equal:issue_date',
        'subtotal'            => 'required|numeric|min:0',
        'tax_total'           => 'required|numeric|min:0',
        'total'               => 'required|numeric|min:0',
        'attachment'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
    ]);

    $companyId = $request->user()->company_id;
    $check = $verifier->verify($data, $request->file('attachment'), $companyId);

    if ($check['errors']) {
        return back()->withErrors($check['errors'])->withInput();
    }

    $path = $request->file('attachment')?->store("invoices/{$companyId}");

    $invoice = Invoice::create([
        ...collect($data)->except('attachment')->all(),
        'company_id'    => $companyId,
        'status'        => 'pending',
        'created_by'    => $request->user()->id,
        'attachment_path' => $path,
        'supplier_invoice_number' => $data['supplier_invoice_number'],
        'tax_total'     => $data['tax_total'],
        'file_hash'     => $check['file_hash'],
        'risk_score'    => $check['risk_score'],
        'risk_flags'    => $check['warnings'],
    ]);

    return redirect()->route('invoices.show', $invoice)
        ->with('warnings', $check['warnings']);
}    }

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExtractInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'invoice_file' => [
                'required_without:invoice',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:20480',
            ],
            'invoice' => [
                'required_without:invoice_file',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:20480',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_file.required_without' => 'Please upload an invoice.',
            'invoice.required_without' => 'Please upload an invoice.',
            'invoice.mimes' => 'Only PDF and supported image files are allowed.',
            'invoice_file.mimes' => 'Only PDF and supported image files are allowed.',
            'invoice.max' => 'Maximum file size is 20MB.',
            'invoice_file.max' => 'Maximum file size is 20MB.',
        ];
    }
}

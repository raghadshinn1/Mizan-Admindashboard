<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Payment;

class Invoice extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'type',
        'doc_kind',
        'related_invoice_id',
        'contact_id',
        'number',
        'supplier_invoice_number',
        'issue_date',
        'due_date',
        'subtotal',
        'tax_total',
        'total',
        'status',
        'attachment_path',
        'journal_entry_id',
        'created_by',
        'approved_by',
        'approved_at',
        'void_reason',
        'void_entry_id',
        'voided_by',
        'voided_at',
        'created_at',
        'file_hash',
        'risk_score',
        'risk_flags',
        'supplier_invoice_number_normalized',
        'ocr_extracted',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:3',
            'tax_total' => 'decimal:3',
            'total' => 'decimal:3',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
            'created_at' => 'datetime',
            'ocr_extracted' => 'array',
            'risk_flags' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function relatedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'related_invoice_id');
    }

    public function relatedDocuments(): HasMany
    {
        return $this->hasMany(Invoice::class, 'related_invoice_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function voidEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'void_entry_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
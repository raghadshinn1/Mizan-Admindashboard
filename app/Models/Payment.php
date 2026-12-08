<?php

namespace App\Models;

use App\Models\BankReconciliationItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'kind',
        'contact_id',
        'invoice_id',
        'account_id',
        'bank_account_id',
        'journal_entry_id',
        'tx_date',
        'amount',
        'method',
        'reference',
        'receipt_path',
        'notes',
        'status',
        'created_by',
        'approved_by',
        'void_reason',
        'void_entry_id',
        'voided_by',
        'voided_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tx_date' => 'date',
            'amount' => 'decimal:3',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
            'created_at' => 'datetime',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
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

    public function reconciliationItem(): HasOne
    {
        return $this->hasOne(BankReconciliationItem::class);
    }
}
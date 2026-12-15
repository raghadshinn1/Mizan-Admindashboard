<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'invoice_id', 'created_by', 'reviewed_by', 'sent_by',
        'recipient_email', 'subject', 'body', 'tone', 'days_overdue',
        'outstanding_amount', 'status', 'reviewed_at', 'sent_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'outstanding_amount' => 'decimal:3',
            'reviewed_at' => 'datetime',
            'sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

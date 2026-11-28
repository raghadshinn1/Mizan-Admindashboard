<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NumberSequence extends Model
{
    use HasFactory;

    public $timestamps = false;
    public $incrementing = false;

    protected $primaryKey = ['company_id', 'seq_key', 'seq_year'];

    protected $fillable = [
        'company_id',
        'seq_key',
        'seq_year',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'seq_year' => 'integer',
            'last_number' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
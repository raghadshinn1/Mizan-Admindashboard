<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyApplication extends Model
{
    protected $fillable = [
        'company_name',
        'country',
        'industry',
        'contact_name',
        'job_title',
        'email',
        'phone',
        'notes',
        'terms_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}

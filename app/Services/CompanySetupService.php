<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FiscalPeriod;
use App\Models\TaxRate;

class CompanySetupService
{
    public function seedDefaults(Company $company): void
    {
        $accounts = [
            ['1000', 'Cash and bank', 'asset'],
            ['1100', 'Accounts receivable', 'asset'],
            ['1200', 'Inventory', 'asset'],
            ['1300', 'Input sales tax', 'asset'],
            ['2000', 'Accounts payable', 'liability'],
            ['2200', 'Sales tax payable', 'liability'],
            ['3000', "Owner's equity", 'equity'],
            ['4000', 'Sales revenue', 'revenue'],
            ['5000', 'Cost of sales', 'expense'],
            ['6000', 'Operating expenses', 'expense'],
        ];

        foreach ($accounts as [$code, $name, $type]) {
            Account::firstOrCreate(
                ['company_id' => $company->id, 'code' => $code],
                ['name' => $name, 'type' => $type, 'is_postable' => true, 'is_active' => true]
            );
        }

        $cashAccount = Account::where('company_id', $company->id)
            ->where('code', '1000')
            ->firstOrFail();

        BankAccount::firstOrCreate(
            ['account_id' => $cashAccount->id],
            [
                'company_id' => $company->id,
                'name' => 'Main cash and bank',
            ]
        );

        TaxRate::firstOrCreate(
            ['company_id' => $company->id, 'code' => 'VAT16'],
            ['name' => 'Standard sales tax', 'rate' => 16]
        );

        FiscalPeriod::firstOrCreate([
            'company_id' => $company->id,
            'year' => now()->year,
            'month' => now()->month,
        ], [
            'status' => 'open',
        ]);

        Contact::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Demo Customer', 'type' => 'customer'],
            ['is_active' => true]
        );

        Contact::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Demo Supplier', 'type' => 'supplier'],
            ['is_active' => true]
        );
    }
}

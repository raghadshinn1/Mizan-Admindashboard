<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $relations = [
            ['users', 'company_id', 'companies', 'id', 'fk_users_company'],
            ['accounts', 'company_id', 'companies', 'id', 'fk_accounts_company'],
            ['contacts', 'company_id', 'companies', 'id', 'fk_contacts_company'],
            ['tax_rates', 'company_id', 'companies', 'id', 'fk_tax_company'],
            ['bank_accounts', 'company_id', 'companies', 'id', 'fk_bank_company'],
            ['fiscal_periods', 'company_id', 'companies', 'id', 'fk_period_company'],
            ['fiscal_periods', 'filed_by', 'users', 'id', 'fk_period_filed'],
            ['fiscal_periods', 'reopened_by', 'users', 'id', 'fk_period_reopen'],
            ['number_sequences', 'company_id', 'companies', 'id', 'fk_seq_company'],
            ['journal_entries', 'company_id', 'companies', 'id', 'fk_je_company'],
            ['journal_entries', 'reverses_entry_id', 'journal_entries', 'id', 'fk_je_reverses'],
            ['journal_entries', 'created_by', 'users', 'id', 'fk_je_created'],
            ['journal_entries', 'posted_by', 'users', 'id', 'fk_je_posted'],
            ['journal_lines', 'journal_entry_id', 'journal_entries', 'id', 'fk_jl_entry'],
            ['journal_lines', 'account_id', 'accounts', 'id', 'fk_jl_account'],
            ['journal_lines', 'contact_id', 'contacts', 'id', 'fk_jl_contact'],
            ['invoices', 'company_id', 'companies', 'id', 'fk_inv_company'],
            ['invoices', 'related_invoice_id', 'invoices', 'id', 'fk_inv_related'],
            ['invoices', 'contact_id', 'contacts', 'id', 'fk_inv_contact'],
            ['invoices', 'journal_entry_id', 'journal_entries', 'id', 'fk_inv_je'],
            ['invoices', 'created_by', 'users', 'id', 'fk_inv_created'],
            ['invoices', 'approved_by', 'users', 'id', 'fk_inv_approved'],
            ['invoices', 'void_entry_id', 'journal_entries', 'id', 'fk_inv_voidje'],
            ['invoices', 'voided_by', 'users', 'id', 'fk_inv_voidedby'],
            ['invoice_lines', 'invoice_id', 'invoices', 'id', 'fk_il_invoice'],
            ['invoice_lines', 'account_id', 'accounts', 'id', 'fk_il_account'],
            ['invoice_lines', 'tax_rate_id', 'tax_rates', 'id', 'fk_il_tax'],
            ['payments', 'company_id', 'companies', 'id', 'fk_pay_company'],
            ['payments', 'contact_id', 'contacts', 'id', 'fk_pay_contact'],
            ['payments', 'invoice_id', 'invoices', 'id', 'fk_pay_invoice'],
            ['payments', 'account_id', 'accounts', 'id', 'fk_pay_account'],
            ['payments', 'bank_account_id', 'bank_accounts', 'id', 'fk_pay_bank'],
            ['payments', 'journal_entry_id', 'journal_entries', 'id', 'fk_pay_je'],
            ['payments', 'created_by', 'users', 'id', 'fk_pay_created'],
            ['payments', 'approved_by', 'users', 'id', 'fk_pay_approved'],
            ['payments', 'void_entry_id', 'journal_entries', 'id', 'fk_pay_voidje'],
            ['payments', 'voided_by', 'users', 'id', 'fk_pay_voidedby'],
            ['audit_logs', 'company_id', 'companies', 'id', 'fk_audit_company'],
            ['audit_logs', 'user_id', 'users', 'id', 'fk_audit_user'],
        ];

        foreach ($relations as [$tableName, $column, $referencedTable, $referencedColumn, $constraint]) {
            $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $tableName)
                ->where('CONSTRAINT_NAME', $constraint)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->exists();

            if ($exists) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $referencedColumn, $constraint) {
                $table->foreign($column, $constraint)
                    ->references($referencedColumn)
                    ->on($referencedTable);
            });
        }
    }

    public function down(): void
    {
        $constraints = [
            'users' => ['fk_users_company'],
            'accounts' => ['fk_accounts_company'],
            'contacts' => ['fk_contacts_company'],
            'tax_rates' => ['fk_tax_company'],
            'bank_accounts' => ['fk_bank_company'],
            'fiscal_periods' => ['fk_period_company', 'fk_period_filed', 'fk_period_reopen'],
            'number_sequences' => ['fk_seq_company'],
            'journal_entries' => ['fk_je_company', 'fk_je_reverses', 'fk_je_created', 'fk_je_posted'],
            'journal_lines' => ['fk_jl_entry', 'fk_jl_account', 'fk_jl_contact'],
            'invoices' => ['fk_inv_company', 'fk_inv_related', 'fk_inv_contact', 'fk_inv_je', 'fk_inv_created', 'fk_inv_approved', 'fk_inv_voidje', 'fk_inv_voidedby'],
            'invoice_lines' => ['fk_il_invoice', 'fk_il_account', 'fk_il_tax'],
            'payments' => ['fk_pay_company', 'fk_pay_contact', 'fk_pay_invoice', 'fk_pay_account', 'fk_pay_bank', 'fk_pay_je', 'fk_pay_created', 'fk_pay_approved', 'fk_pay_voidje', 'fk_pay_voidedby'],
            'audit_logs' => ['fk_audit_company', 'fk_audit_user'],
        ];

        foreach ($constraints as $tableName => $names) {
            Schema::table($tableName, function (Blueprint $table) use ($names) {
                foreach ($names as $name) {
                    $table->dropForeign($name);
                }
            });
        }
    }
};

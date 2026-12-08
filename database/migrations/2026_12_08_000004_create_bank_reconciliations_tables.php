<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bank_reconciliations')) {
            Schema::create('bank_reconciliations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies');
                $table->foreignId('bank_account_id')->constrained('bank_accounts');
                $table->date('statement_date');
                $table->decimal('opening_balance', 15, 3);
                $table->decimal('closing_balance', 15, 3);
                $table->decimal('cleared_total', 15, 3);
                $table->foreignId('created_by')->constrained('users');
                $table->dateTime('completed_at');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['company_id', 'bank_account_id', 'statement_date'], 'ix_bank_recon_company_account_date');
            });
        } elseif (! collect(Schema::getIndexes('bank_reconciliations'))->contains('name', 'ix_bank_recon_company_account_date')) {
            Schema::table('bank_reconciliations', function (Blueprint $table) {
                $table->index(['company_id', 'bank_account_id', 'statement_date'], 'ix_bank_recon_company_account_date');
            });
        }

        Schema::create('bank_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_reconciliation_id')->constrained('bank_reconciliations')->cascadeOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('payments');
            $table->decimal('signed_amount', 15, 3);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliation_items');
        Schema::dropIfExists('bank_reconciliations');
    }
};

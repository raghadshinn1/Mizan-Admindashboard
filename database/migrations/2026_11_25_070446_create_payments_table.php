<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_pay_company');
            $table->enum('kind', ['payment_in', 'payment_out', 'expense']);
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->name('fk_pay_contact');
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->name('fk_pay_invoice');
            $table->foreignId('account_id')->constrained('accounts')->name('fk_pay_account');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->name('fk_pay_bank');
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->name('fk_pay_je');
            $table->date('tx_date');
            $table->decimal('amount', 15, 3);
            $table->enum('method', ['cash', 'cliq', 'bank_transfer', 'cheque', 'card']);
            $table->string('reference', 60)->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->enum('status', ['posted', 'voided'])->default('posted');
            $table->foreignId('created_by')->constrained('users')->name('fk_pay_created');
            $table->foreignId('approved_by')->nullable()->constrained('users')->name('fk_pay_approved');
            $table->string('void_reason', 255)->nullable();
            $table->foreignId('void_entry_id')->nullable()->constrained('journal_entries')->name('fk_pay_voidje');
            $table->foreignId('voided_by')->nullable()->constrained('users')->name('fk_pay_voidedby');
            $table->dateTime('voided_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['invoice_id', 'status'], 'ix_pay_invoice');
            $table->index(['company_id', 'tx_date'], 'ix_pay_date');
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT ck_pay_amount CHECK (amount > 0)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT ck_pay_invoice CHECK ((kind = 'expense' AND invoice_id IS NULL) OR (kind <> 'expense' AND invoice_id IS NOT NULL))");
        DB::statement("ALTER TABLE payments ADD CONSTRAINT ck_pay_bank CHECK (method = 'cash' OR bank_account_id IS NOT NULL)");
        DB::statement('ALTER TABLE payments ADD CONSTRAINT ck_pay_sod CHECK (approved_by IS NULL OR approved_by <> created_by)');
        $lengthFunction = DB::getDriverName() === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';
        DB::statement("ALTER TABLE payments ADD CONSTRAINT ck_pay_void CHECK (status <> 'voided' OR (void_entry_id IS NOT NULL AND voided_by IS NOT NULL AND voided_at IS NOT NULL AND void_reason IS NOT NULL AND {$lengthFunction}(void_reason) >= 10))");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
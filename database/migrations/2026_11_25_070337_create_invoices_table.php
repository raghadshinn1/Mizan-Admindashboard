<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_inv_company');
            $table->enum('type', ['sales', 'purchase']);
            $table->enum('doc_kind', ['invoice', 'credit_note', 'debit_note'])->default('invoice');
            $table->foreignId('related_invoice_id')->nullable()->constrained('invoices')->name('fk_inv_related');
            $table->foreignId('contact_id')->index('ix_inv_contact')->constrained('contacts')->name('fk_inv_contact');
            $table->string('number', 40)->nullable();
            $table->string('supplier_invoice_number', 60)->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 15, 3)->default(0);
            $table->decimal('tax_total', 15, 3)->default(0);
            $table->decimal('total', 15, 3)->default(0);
            $table->enum('status', ['draft', 'pending', 'open', 'voided'])->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->name('fk_inv_je');
            $table->foreignId('created_by')->constrained('users')->name('fk_inv_created');
            $table->foreignId('approved_by')->nullable()->constrained('users')->name('fk_inv_approved');
            $table->dateTime('approved_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->foreignId('void_entry_id')->nullable()->constrained('journal_entries')->name('fk_inv_voidje');
            $table->foreignId('voided_by')->nullable()->constrained('users')->name('fk_inv_voidedby');
            $table->dateTime('voided_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['company_id', 'number'], 'uq_inv_number');
            $table->index(['company_id', 'type', 'status', 'issue_date'], 'ix_inv_list');
        });

        DB::statement('ALTER TABLE invoices ADD CONSTRAINT ck_inv_total CHECK (subtotal >= 0 AND tax_total >= 0 AND total = subtotal + tax_total)');
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT ck_inv_dates CHECK (due_date >= issue_date)');
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT ck_inv_kind CHECK ((doc_kind = 'invoice' AND related_invoice_id IS NULL) OR (doc_kind <> 'invoice' AND related_invoice_id IS NOT NULL))");
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT ck_inv_sod CHECK (approved_by IS NULL OR approved_by <> created_by)');
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT ck_inv_open CHECK (status NOT IN ('open','voided') OR (number IS NOT NULL AND approved_by IS NOT NULL AND approved_at IS NOT NULL AND journal_entry_id IS NOT NULL))");
        $lengthFunction = DB::getDriverName() === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';
        DB::statement("ALTER TABLE invoices ADD CONSTRAINT ck_inv_void CHECK (status <> 'voided' OR (void_entry_id IS NOT NULL AND voided_by IS NOT NULL AND voided_at IS NOT NULL AND void_reason IS NOT NULL AND {$lengthFunction}(void_reason) >= 10))");
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
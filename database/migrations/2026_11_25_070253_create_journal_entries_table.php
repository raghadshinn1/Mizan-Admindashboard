<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_je_company');
            $table->string('entry_number', 30)->nullable();
            $table->date('entry_date');
            $table->string('memo', 255);
            $table->enum('source', ['manual', 'invoice', 'payment', 'opening', 'reversal'])->default('manual');
            $table->enum('status', ['draft', 'posted'])->default('draft');
            $table->foreignId('reverses_entry_id')->nullable()->unique('uq_je_reverses')->constrained('journal_entries')->name('fk_je_reverses');
            $table->foreignId('created_by')->constrained('users')->name('fk_je_created');
            $table->foreignId('posted_by')->nullable()->constrained('users')->name('fk_je_posted');
            $table->dateTime('posted_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->unique(['company_id', 'entry_number'], 'uq_je_number');
            $table->index(['company_id', 'entry_date', 'status'], 'ix_je_date');
        });

        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT ck_je_posted CHECK (status = 'draft' OR (entry_number IS NOT NULL AND posted_by IS NOT NULL AND posted_at IS NOT NULL))");
        DB::statement("ALTER TABLE journal_entries ADD CONSTRAINT ck_je_reversal CHECK ((source = 'reversal') = (reverses_entry_id IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
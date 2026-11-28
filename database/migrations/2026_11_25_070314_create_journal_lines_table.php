<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('journal_entry_id')->index('ix_jl_entry')->constrained('journal_entries')->name('fk_jl_entry');
            $table->foreignId('account_id')->index('ix_jl_account')->constrained('accounts')->name('fk_jl_account');
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->name('fk_jl_contact');
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 15, 3)->default(0);
            $table->decimal('credit', 15, 3)->default(0);
        });

        DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT ck_jl_amounts CHECK (debit >= 0 AND credit >= 0 AND (debit = 0 OR credit = 0) AND (debit + credit) > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
    }
};
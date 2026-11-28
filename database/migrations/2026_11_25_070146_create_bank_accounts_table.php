<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_bank_company');
            $table->unsignedBigInteger('account_id')->unique('uq_bank_gl');
            $table->string('name', 100);
            $table->string('iban', 34)->nullable();

            $table->foreign(['company_id', 'account_id'], 'fk_bank_account')
                ->references(['company_id', 'id'])
                ->on('accounts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
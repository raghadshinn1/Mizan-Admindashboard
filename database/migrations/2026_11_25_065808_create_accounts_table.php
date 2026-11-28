<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_accounts_company');
            $table->string('code', 10);
            $table->string('name', 150);
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']);
            $table->boolean('is_postable')->default(true);
            $table->boolean('is_active')->default(true);

            $table->unique(['company_id', 'code'], 'uq_accounts_code');
            $table->unique(['company_id', 'id'], 'uq_accounts_company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
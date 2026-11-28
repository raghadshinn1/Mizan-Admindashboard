<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_contacts_company');
            $table->enum('type', ['customer', 'supplier', 'both']);
            $table->string('name', 150);
            $table->string('tax_number', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('is_active')->default(true);

            $table->index(['company_id', 'type'], 'ix_contacts_company');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
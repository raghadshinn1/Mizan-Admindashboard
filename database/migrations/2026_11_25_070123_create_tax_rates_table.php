<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_tax_company');
            $table->string('code', 10);
            $table->string('name', 60);
            $table->decimal('rate', 5, 2);

            $table->unique(['company_id', 'code'], 'uq_tax_code');
        });

        DB::statement('ALTER TABLE tax_rates ADD CONSTRAINT ck_tax_rate CHECK (rate >= 0 AND rate <= 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
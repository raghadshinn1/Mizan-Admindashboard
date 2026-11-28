<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('name', 150);
            $table->string('tax_number', 20)->nullable();
            $table->char('currency_code', 3)->default('JOD');
            $table->decimal('approval_limit', 15, 3)->default(5000.000);
            $table->decimal('receipt_threshold', 15, 3)->default(50.000);
            $table->timestamp('created_at')->nullable()->useCurrent();
        });

        DB::statement('ALTER TABLE companies ADD CONSTRAINT ck_company_limits CHECK (approval_limit >= 0 AND receipt_threshold >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
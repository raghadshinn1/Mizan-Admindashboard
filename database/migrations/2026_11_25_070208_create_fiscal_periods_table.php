<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiscal_periods', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')->constrained('companies')->name('fk_period_company');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->enum('status', ['open', 'closed', 'filed'])->default('open');
            $table->foreignId('filed_by')->nullable()->constrained('users')->name('fk_period_filed');
            $table->dateTime('filed_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->name('fk_period_reopen');
            $table->dateTime('reopened_at')->nullable();
            $table->string('reopen_reason', 255)->nullable();

            $table->unique(['company_id', 'year', 'month'], 'uq_period');
        });

        DB::statement('ALTER TABLE fiscal_periods ADD CONSTRAINT ck_period_month CHECK (month BETWEEN 1 AND 12)');
        DB::statement("ALTER TABLE fiscal_periods ADD CONSTRAINT ck_period_filed CHECK (status <> 'filed' OR (filed_by IS NOT NULL AND filed_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('fiscal_periods');
    }
};
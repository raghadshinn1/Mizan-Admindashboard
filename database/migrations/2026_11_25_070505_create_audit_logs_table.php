<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('company_id')
                ->constrained('companies')
                ->name('fk_audit_company');
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->name('fk_audit_user');
            $table->string('table_name', 40);
            $table->unsignedBigInteger('row_id');
            $table->string('action', 20);
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->string('reason', 255)->nullable();
            $table->dateTime('created_at', 3);
            $table->char('prev_hash', 64);
            $table->char('row_hash', 64);

            $table->index(['table_name', 'row_id'], 'ix_audit_row');
            $table->index(['company_id', 'id'], 'ix_audit_company');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
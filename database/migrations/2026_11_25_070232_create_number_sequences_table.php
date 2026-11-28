<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->foreignId('company_id')->constrained('companies')->name('fk_seq_company');
            $table->string('seq_key', 10);
            $table->unsignedSmallInteger('seq_year');
            $table->unsignedInteger('last_number')->default(0);

            $table->primary(['company_id', 'seq_key', 'seq_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
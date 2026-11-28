<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->foreignId('invoice_id')->index('ix_il_invoice')->constrained('invoices')->name('fk_il_invoice');
            $table->foreignId('account_id')->constrained('accounts')->name('fk_il_account');
            $table->foreignId('tax_rate_id')->constrained('tax_rates')->name('fk_il_tax');
            $table->decimal('tax_rate', 5, 2);
            $table->string('description', 255);
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 3);

            $table->decimal('net_amount', 15, 3)
                ->storedAs('ROUND(quantity * unit_price, 3)');

            $table->decimal('tax_amount', 15, 3)
                ->storedAs('ROUND(quantity * unit_price * tax_rate / 100, 3)');

            $table->decimal('line_total', 15, 3)
                ->storedAs('ROUND(quantity * unit_price, 3) + ROUND(quantity * unit_price * tax_rate / 100, 3)');
        });

        DB::statement('ALTER TABLE invoice_lines ADD CONSTRAINT ck_il_qty CHECK (quantity > 0 AND unit_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
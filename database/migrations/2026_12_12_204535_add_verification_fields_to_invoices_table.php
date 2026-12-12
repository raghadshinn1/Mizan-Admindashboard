<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->char('file_hash', 64)->nullable();
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->json('risk_flags')->nullable();

            // نفس الملف ما ينرفع مرتين لنفس الشركة (NULL مسموح مرات كثيرة)
            $table->unique(['company_id', 'file_hash'], 'inv_company_filehash_unique');
            // نفس رقم فاتورة المورد ما بينعاد
            $table->unique(['company_id', 'contact_id', 'supplier_invoice_number'], 'inv_supplier_no_unique');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('inv_company_filehash_unique');
            $table->dropUnique('inv_supplier_no_unique');
            $table->dropColumn(['file_hash', 'risk_score', 'risk_flags']);
        });
    }
};
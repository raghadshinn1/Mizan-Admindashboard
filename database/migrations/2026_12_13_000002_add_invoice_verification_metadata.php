<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'supplier_invoice_number_normalized')) {
                $table->string('supplier_invoice_number_normalized', 60)->nullable()->after('supplier_invoice_number');
            }
            if (! Schema::hasColumn('invoices', 'ocr_extracted')) {
                $table->json('ocr_extracted')->nullable();
            }
        });

        DB::table('invoices')->whereNotNull('supplier_invoice_number')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $normalized = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $row->supplier_invoice_number));
                $withoutLeadingZeroes = ltrim($normalized, '0');
                $normalized = $withoutLeadingZeroes !== '' ? $withoutLeadingZeroes : $normalized;

                DB::table('invoices')->where('id', $row->id)->update([
                    'supplier_invoice_number_normalized' => $normalized,
                ]);
            }
        });

        $duplicates = DB::table('invoices')
            ->select('company_id', 'contact_id', 'supplier_invoice_number_normalized')
            ->whereNotNull('supplier_invoice_number_normalized')
            ->groupBy('company_id', 'contact_id', 'supplier_invoice_number_normalized')
            ->havingRaw('COUNT(*) > 1')
            ->limit(5)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new \RuntimeException('Normalized supplier invoice numbers contain duplicates. Resolve them before rerunning this migration.');
        }

        Schema::table('invoices', function (Blueprint $table): void {
            $table->unique(
                ['company_id', 'contact_id', 'supplier_invoice_number_normalized'],
                'inv_supplier_no_normalized_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique('inv_supplier_no_normalized_unique');
            $table->dropColumn(['supplier_invoice_number_normalized', 'ocr_extracted']);
        });
    }
};
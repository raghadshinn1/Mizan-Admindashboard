<?php

namespace App\Http\Controllers;

use App\Services\InvoiceExtractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class InvoiceExtractionController extends Controller
{
    public function __construct(private readonly InvoiceExtractionService $extractionService)
    {
    }

    public function extract(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        try {
            $data = $this->extractionService->extractFromFile($validated['invoice_file']);

            return response()->json([
                'ok' => true,
                'data' => $data,
            ]);
        } catch (Throwable $exception) {
            Log::error('Invoice extraction failed', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'تعذر استخراج بيانات الفاتورة حالياً، يرجى التحقق من وضوح الملف أو إدخال البيانات يدوياً.',
            ], 422);
        }
    }
}
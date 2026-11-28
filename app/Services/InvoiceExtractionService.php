<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class InvoiceExtractionService
{
    public function extractFromFile(UploadedFile $file): array
    {
        $apiKey = config('services.gemini.api_key');
        $primaryModel = config('services.gemini.model', 'gemini-3.8-flash');
        $fallbackModel = config('services.gemini.fallback_model', 'gemini-3.5-flash-lite');

        if (! $apiKey) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $base64Data = base64_encode(file_get_contents($file->getRealPath()));
        $mimeType = $file->getMimeType() ?: 'image/jpeg';

        $prompt = <<<'PROMPT'
You are an accounting invoice data extractor.
Extract invoice details accurately from the attached image or document.
Return ONLY valid JSON matching the requested schema.
Use null if a field is missing or unreadable.
Do not guess numbers when unclear; set confidence_score between 0 and 1 accordingly.
PROMPT;

        $responseSchema = [
            'type' => 'OBJECT',
            'properties' => [
                'document_type' => ['type' => 'STRING'],
                'vendor_name' => ['type' => 'STRING', 'nullable' => true],
                'customer_name' => ['type' => 'STRING', 'nullable' => true],
                'invoice_number' => ['type' => 'STRING', 'nullable' => true],
                'invoice_date' => ['type' => 'STRING', 'nullable' => true],
                'due_date' => ['type' => 'STRING', 'nullable' => true],
                'currency' => ['type' => 'STRING', 'nullable' => true],
                'subtotal' => ['type' => 'NUMBER', 'nullable' => true],
                'tax_amount' => ['type' => 'NUMBER', 'nullable' => true],
                'total_amount' => ['type' => 'NUMBER', 'nullable' => true],
                'confidence_score' => ['type' => 'NUMBER'],
                'lines' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'description' => ['type' => 'STRING'],
                            'quantity' => ['type' => 'NUMBER'],
                            'unit_price' => ['type' => 'NUMBER'],
                            'line_total' => ['type' => 'NUMBER'],
                        ],
                        'required' => ['description', 'quantity', 'unit_price', 'line_total'],
                    ],
                ],
            ],
            'required' => ['lines', 'confidence_score'],
        ];

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64Data,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $responseSchema,
                'temperature' => 0.1,
            ],
        ];

        $models = array_values(array_unique(array_filter([$primaryModel, $fallbackModel])));
        $lastResponse = null;
        $lastFailure = null;

        foreach ($models as $model) {
            try {
                $response = $this->sendWithRetry($apiKey, $model, $payload);
            } catch (ConnectionException $exception) {
                $lastFailure = $exception;
                continue;
            }

            $lastResponse = $response;
            $lastFailure = $response;

            if ($response->successful()) {
                $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');
                $decoded = json_decode($rawText, true);

                if (! is_array($decoded)) {
                    throw new RuntimeException('Invalid JSON returned by extraction model.');
                }

                return $this->normalizeData($decoded);
            }

            if (! in_array($response->status(), [429, 500, 502, 503, 504], true)) {
                break;
            }
        }

        if ($lastFailure instanceof ConnectionException) {
            throw new RuntimeException(
                'Gemini timed out while extracting the invoice using models: ' . implode(', ', $models),
                0,
                $lastFailure
            );
        }

        $body = $lastResponse ? $lastResponse->body() : 'No response received.';
        throw new RuntimeException('Invoice extraction request failed: ' . $body);
    }

    private function sendWithRetry(string $apiKey, string $model, array $payload): Response
    {
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $maxAttempts = 2;
        $response = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->timeout((int) config('services.gemini.timeout', 60))
                ->connectTimeout(15)
                ->post($endpoint, $payload);

            if ($response->successful() || ! in_array($response->status(), [429, 500, 502, 503, 504], true)) {
                return $response;
            }

            if ($attempt < $maxAttempts) {
                sleep(2);
            }
        }

        return $response;
    }

    private function normalizeData(array $data): array
    {
        $subtotal = isset($data['subtotal']) ? (float) $data['subtotal'] : null;
        $taxAmount = isset($data['tax_amount']) ? (float) $data['tax_amount'] : null;
        $totalAmount = isset($data['total_amount']) ? (float) $data['total_amount'] : null;

        if ($totalAmount === null && $subtotal !== null) {
            $totalAmount = round($subtotal + ($taxAmount ?? 0.0), 2);
        }

        $data['subtotal'] = $subtotal;
        $data['tax_amount'] = $taxAmount;
        $data['total_amount'] = $totalAmount;

        $mathMatches = true;
        if ($subtotal !== null && $totalAmount !== null) {
            $expectedTotal = $subtotal + ($taxAmount ?? 0.0);
            $mathMatches = abs($expectedTotal - $totalAmount) <= 0.05;
        }

        $data['needs_review'] = ! $mathMatches || ((float) ($data['confidence_score'] ?? 0) < 0.85);

        return $data;
    }
}
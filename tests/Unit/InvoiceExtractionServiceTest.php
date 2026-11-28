<?php

namespace Tests\Unit;

use App\Services\InvoiceExtractionService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvoiceExtractionServiceTest extends TestCase
{
    public function test_it_uses_the_fallback_model_after_a_connection_timeout(): void
    {
        config([
            'services.gemini.api_key' => 'test-secret',
            'services.gemini.model' => 'gemini-3.8-flash',
            'services.gemini.fallback_model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'gemini-3.8-flash:generateContent')) {
                return Http::failedConnection('Connection timed out.')($request);
            }

            return Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '{"vendor_name":"Vendor","confidence_score":0.9,"lines":[]}',
                        ]],
                    ],
                ]],
            ]);
        });

        $result = app(InvoiceExtractionService::class)->extractFromFile(
            UploadedFile::fake()->create('invoice.jpg', 1, 'image/jpeg')
        );

        $this->assertSame('Vendor', $result['vendor_name']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) =>
            str_contains($request->url(), 'gemini-3.5-flash-lite:generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-secret')
            && ! str_contains($request->url(), 'test-secret')
        );
    }

    public function test_it_reports_the_fallback_api_error_after_a_primary_timeout(): void
    {
        config([
            'services.gemini.api_key' => 'test-secret',
            'services.gemini.model' => 'gemini-3.8-flash',
            'services.gemini.fallback_model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'gemini-3.8-flash:generateContent')) {
                return Http::failedConnection('Connection timed out.')($request);
            }

            return Http::response(['error' => ['code' => 404, 'message' => 'Fallback model not found.']], 404);
        });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Fallback model not found.');

        app(InvoiceExtractionService::class)->extractFromFile(
            UploadedFile::fake()->create('invoice.jpg', 1, 'image/jpeg')
        );
    }
}
<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ExtractLocalInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;
    public int $timeout = 420;
    public bool $failOnTimeout = true;
    public function __construct(public int $extractionId, public int $companyId) {}
    public function backoff(): array { return [15, 60]; }
    public function handle(): void {
        $query = DB::table('local_invoice_extractions')->where('id', $this->extractionId)
            ->where('company_id', $this->companyId);
        $row = (clone $query)->first();
        if (! $row || in_array($row->status, ['pending_review', 'reviewed', 'failed'], true)) return;
        $query->update(['status' => 'processing', 'updated_at' => now()]);
        $stream = Storage::disk('local')->readStream($row->path);
        if (! is_resource($stream)) throw new RuntimeException('Invoice file cannot be opened.');
        try {
            $response = Http::connectTimeout(5)->timeout(390)
                ->attach('file', $stream, basename($row->path))
                ->post(rtrim(config('local_ai.url'), '/') . '/extract');
            if (in_array($response->status(), [400, 413, 415, 422], true)) {
                $query->update(['status' => 'failed', 'error' => 'Unsupported, unreadable or oversized document. Try a clearer file.', 'updated_at' => now()]);
                return;
            }
            $response->throw();
            $result = $response->json();
            if (! is_array($result) || ! is_array($result['data'] ?? null)) {
                throw new RuntimeException('Invalid extraction response.');
            }
            $query->where('status', 'processing')->update([
                'status' => 'pending_review', 'result' => json_encode($result, JSON_UNESCAPED_UNICODE),
                'error' => null, 'updated_at' => now(),
            ]);
        } finally { fclose($stream); }
    }
    public function failed(?Throwable $exception): void {
        DB::table('local_invoice_extractions')->where('id', $this->extractionId)
            ->where('company_id', $this->companyId)->whereIn('status', ['queued', 'processing'])
            ->update(['status' => 'failed', 'error' => 'Extraction failed. Check the Python service and queue logs.', 'updated_at' => now()]);
    }
}

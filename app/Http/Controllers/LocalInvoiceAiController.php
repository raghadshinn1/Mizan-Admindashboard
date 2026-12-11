<?php
namespace App\Http\Controllers;
use App\Jobs\ExtractLocalInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LocalInvoiceAiController extends Controller
{
    private function identity(Request $request): array {
        $user = $request->user();
        abort_unless($user && $user->company_id, 403);
        abort_if(isset($user->is_active) && ! $user->is_active, 403);
        return [(int) $user->company_id, (int) $user->id];
    }
    private function owned(Request $request, int $id) {
        [$company, $user] = $this->identity($request);
        $row = DB::table('local_invoice_extractions')->where('id', $id)
            ->where('company_id', $company)->where('user_id', $user)->first();
        abort_unless($row, 404);
        return $row;
    }
    public function index(Request $request) {
        $this->identity($request);
        return view('app.ai-invoice-capture-local');
    }
    public function store(Request $request) {
        [$company, $user] = $this->identity($request);
        $request->validate(['invoice_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120']]);
        $file = $request->file('invoice_file');
        $path = $file->store("local-ai/{$company}", 'local');
        try {
            $id = DB::table('local_invoice_extractions')->insertGetId([
                'company_id' => $company, 'user_id' => $user,
                'path' => $path, 'original_name' => $file->getClientOriginalName(),
                'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        try {
            ExtractLocalInvoice::dispatch($id, $company)->onQueue('local-ai');
        } catch (Throwable $e) {
            DB::table('local_invoice_extractions')->where('id', $id)->update([
                'status' => 'failed', 'error' => 'Queue dispatch failed. Check the queue connection.', 'updated_at' => now(),
            ]);
            report($e);
            return response()->json(['message' => 'Queue dispatch failed. Check the queue connection.'], 503);
        }
        return response()->json(['id' => $id], 202);
    }
    public function show(Request $request, int $id) {
        $row = $this->owned($request, $id);
        return response()->json([
            'id' => $row->id, 'status' => $row->status, 'error' => $row->error,
            'result' => $row->result ? json_decode($row->result, true) : null,
            'reviewed_data' => $row->reviewed_data ? json_decode($row->reviewed_data, true) : null,
        ]);
    }
    public function review(Request $request, int $id) {
        $this->owned($request, $id);
        $data = $request->validate([
            'invoice_number' => ['nullable', 'string', 'max:120'],
            'invoice_date' => ['nullable', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'subtotal' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'tax_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'total_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
        ]);
        $changed = DB::table('local_invoice_extractions')->where('id', $id)
            ->whereIn('status', ['pending_review', 'reviewed'])->update([
                'reviewed_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'status' => 'reviewed', 'updated_at' => now(),
            ]);
        abort_unless($changed, 409, 'Extraction is not ready for review.');
        return response()->json(['ok' => true]);
    }
}

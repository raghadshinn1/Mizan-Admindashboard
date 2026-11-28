<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Support\Facades\Auth;

class AuditTrailService
{
    public function record(
        int $companyId,
        string $table,
        int $rowId,
        string $action,
        ?array $oldData = null,
        ?array $newData = null,
        ?string $reason = null
    ): AuditLog {
        Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();

        $previous = AuditLog::query()
            ->where('company_id', $companyId)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $prevHash = $previous?->row_hash ?? str_repeat('0', 64);
        $createdAt = now();
        $payload = json_encode([
            'company_id' => $companyId,
            'user_id' => Auth::id(),
            'table_name' => $table,
            'row_id' => $rowId,
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'reason' => $reason,
            'created_at' => $createdAt->toISOString(),
            'prev_hash' => $prevHash,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return AuditLog::create([
            'company_id' => $companyId,
            'user_id' => Auth::id(),
            'table_name' => $table,
            'row_id' => $rowId,
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'reason' => $reason,
            'created_at' => $createdAt,
            'prev_hash' => $prevHash,
            'row_hash' => hash('sha256', $payload),
        ]);
    }
}

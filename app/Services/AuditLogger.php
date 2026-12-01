<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    public function log(
        string $action,
        ?Model $subject = null,
        ?string $reason = null,
        ?array $old = null,
        ?array $new = null,
        ?User $actor = null,
    ): AuditLog {
        $actor ??= $this->request->user();

        return AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'role' => $actor?->roles->pluck('slug')->implode(','),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'ip_address' => $this->request->ip(),
            'reason' => $reason,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}

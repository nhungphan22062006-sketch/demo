<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * Record a sensitive or administrative action in the audit log.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        ?Model $target = null,
        array $metadata = [],
        ?User $actor = null,
        ?Request $request = null
    ): AuditLog {
        $resolvedRequest = $request ?? request();
        $resolvedActor = $actor ?? $resolvedRequest?->user();

        return AuditLog::create([
            'user_id' => $resolvedActor?->id,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->getKey(),
            'metadata' => empty($metadata) ? null : $metadata,
            'ip_address' => $resolvedRequest?->ip(),
        ]);
    }
}

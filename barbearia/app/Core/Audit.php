<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
    {
        try {
            DB::insert('audit_log', [
                'user_id' => Auth::id(),
                'action' => substr($action, 0, 60),
                'entity' => $entity,
                'entity_id' => $entityId,
                'details' => $details !== null ? mb_substr($details, 0, 500) : null,
                'ip' => PHP_SAPI === 'cli' ? 'cli' : ($_SERVER['REMOTE_ADDR'] ?? null),
            ]);
        } catch (\Throwable) {
            // auditoria nunca deve derrubar a operação principal
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'metadata',
        'checksum',
        'ip_address',
        'user_agent',
        'archived_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'archived_at' => 'datetime',
    ];

    /**
     * Get the user that performed the action.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the entity that was modified.
     */
    public function entity()
    {
        if ($this->entity_type && $this->entity_id) {
            return $this->morphTo('entity', 'entity_type', 'entity_id');
        }
        return null;
    }

    /**
     * Log an action.
     */
    public static function log(
        ?User $user,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null
    ): self {
        return self::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata ?? [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'url' => request()->fullUrl(),
                'method' => request()->method(),
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'checksum' => hash('sha256', json_encode([$action, $entityType, $entityId, $oldValues, $newValues, request()->ip(), request()->userAgent()])),
        ]);
    }

    /**
     * Get human-readable action description.
     */
    public function getActionDescriptionAttribute(): string
    {
        return match($this->action) {
            'create' => 'Created',
            'update' => 'Updated',
            'delete' => 'Deleted',
            'login' => 'Logged in',
            'logout' => 'Logged out',
            'password_changed' => 'Changed password',
            '2fa_enabled' => 'Enabled 2FA',
            '2fa_disabled' => 'Disabled 2FA',
            'email_verified' => 'Verified email',
            'order_placed' => 'Placed order',
            'order_status_changed' => 'Changed order status',
            'review_created' => 'Created review',
            default => ucfirst($this->action),
        };
    }
}


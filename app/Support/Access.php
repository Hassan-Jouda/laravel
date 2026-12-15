<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Camp;
use App\Models\CampAllocation;
use App\Models\CampAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Access
{
    public static function role(): ?string
    {
        $user = auth()->user();
        $role = $user?->role?->code;

        return self::isAssociationRole($role) === ($user?->association_id !== null) ? $role : null;
    }

    public static function isAssociationRole(?string $role): bool
    {
        return in_array($role, ['association_manager', 'association_staff'], true);
    }

    public static function only(string ...$roles): void
    {
        abort_unless(in_array(self::role(), $roles, true), 403);
    }

    public static function camps(): Builder
    {
        $query = Camp::query();

        return match (self::role()) {
            'admin', 'registration' => $query,
            'representative' => $query->where('status', 'active')->whereIn('id',
                CampAssignment::where('user_id', auth()->id())->where('status', 'active')->select('camp_id')),
            'distribution' => $query->where('status', 'active')->whereIn('id',
                CampAllocation::where('assigned_staff_id', auth()->id())->select('camp_id')),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function camp(Camp $camp): void
    {
        abort_unless(self::camps()->whereKey($camp->id)->exists(), 403);
    }

    public static function audit(string $action, string $type, ?int $id, array $metadata = []): void
    {
        AuditLog::create([
            'actor_user_id' => auth()->id(),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'occurred_at' => now(),
            'metadata_redacted' => $metadata,
        ]);
    }

    public static function require(bool $ok, string $field, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public static function code(string $prefix): string
    {
        return $prefix.'-'.Str::upper(bin2hex(random_bytes(12)));
    }

    public static function fingerprint(string $value): string
    {
        $normalized = Str::lower(preg_replace('/\s+/u', ' ', trim($value)));

        return hash_hmac('sha256', $normalized, config('app.key'));
    }
}

<?php

namespace App\Support;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class ChatDirectory
{
    public static function contacts(): Builder
    {
        $role = Access::role();
        $roles = ['admin', 'support'];
        $team = in_array($role, $roles, true);
        if ($team) {
            $roles = [...$roles, 'registration', 'distribution', 'representative', 'association_manager', 'association_staff'];
        } elseif ($role === 'representative' && Access::camps()->exists()) {
            $roles = [...$roles, 'association_manager', 'association_staff'];
        } elseif (Access::isAssociationRole($role)) {
            $roles[] = 'representative';
        }

        return User::where('status', 'active')->whereKeyNot(auth()->id())
            ->whereHas('role', fn ($q) => $q->whereIn('code', $roles))
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereNull('association_id')
                    ->whereHas('role', fn ($q) => $q->whereNotIn('code', ['association_manager', 'association_staff'])))
                ->orWhere(fn ($q) => $q->whereHas('association', fn ($q) => $q->where('status', 'approved'))
                    ->whereHas('role', fn ($q) => $q->whereIn('code', ['association_manager', 'association_staff']))))
            ->when(Access::isAssociationRole($role), fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('role', fn ($q) => $q->whereIn('code', ['admin', 'support']))
                ->orWhereHas('assignments', self::activeAssignments(...))));
    }

    public static function activeAssignments($query): void
    {
        $query->where('status', 'active')->whereHas('camp', fn ($q) => $q->where('status', 'active'));
    }

    public static function contact(int $id): User
    {
        return self::contacts()->with(['role', 'association'])->findOrFail($id);
    }

    public static function unread(): int
    {
        return Message::where('recipient_id', auth()->id())->whereNull('read_at')
            ->whereIn('sender_id', self::contacts()->select('users.id'))->count();
    }
}

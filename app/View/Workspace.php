<?php

namespace App\View;

use App\Models\Association;
use App\Models\Camp;
use App\Support\Access;
use App\Support\ChatDirectory;
use Illuminate\View\View;

final class Workspace
{
    public function compose(View $view): void
    {
        if (! view()->hasSection('office') || ! auth()->check() || auth()->user()->must_change_password) {
            return;
        }
        $role = Access::role();
        $view->with('unread', ChatDirectory::unread());
        if ($role === 'support') {
            return;
        }
        $shared = Access::isAssociationRole($role) || ($role === 'admin' && request()->routeIs('association.workspace', 'association.camp'));
        $current = request()->route('camp')?->id ?? request()->route('household')?->camp_id
            ?? request()->route('event')?->allocation?->camp_id ?? request()->integer('camp_id');
        $camps = $shared ? Camp::query() : Access::camps();
        // All entries remain searchable in the corresponding paginated directory.
        $choices = $this->options($camps, $current);
        $organizations = $role === 'admin' ? $this->options(Association::query(), request()->integer('association_id')) : [];
        $view->with(compact('choices', 'organizations', 'current', 'shared'));
    }

    private function options($query, ?int $current)
    {
        $list = (clone $query)->orderBy('name')->orderBy('id')->limit(100)->pluck('name', 'id');
        if ($current && ! $list->has($current)) {
            $list = $list->union($query->whereKey($current)->pluck('name', 'id'));
        }

        return $list;
    }
}

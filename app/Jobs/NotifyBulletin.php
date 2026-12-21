<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class NotifyBulletin implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 25;

    public int $backoff = 60;

    public function __construct(public int $bulletin, public int $recipient)
    {
        $this->onQueue('notifications')->afterCommit();
    }

    public function handle(): void
    {
        $u = User::with('role', 'association')->whereStatus('active')->find($this->recipient);
        if (! $u || ! $u->email || ($u->association_id && $u->association?->status !== 'approved') || config('mail.default') !== 'smtp') {
            return;
        }
        if (! DB::table('account_options')->where('user_id', $u->id)->where('notify', true)->exists()) {
            return;
        }
        if (! DB::table('bulletins')->where('id', $this->bulletin)->whereIn('audience', ['all', $u->role->code])->exists()) {
            return;
        }
        Mail::raw('لديك إعلان جديد في سند. New notice in Sanad.', fn ($m) => $m->to($u->email)->subject('Sanad | سند'));
    }
}

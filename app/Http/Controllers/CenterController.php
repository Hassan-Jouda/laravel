<?php

namespace App\Http\Controllers;

use App\Jobs\NotifyBulletin;
use App\Models\User;
use App\Support\Access;
use App\Support\ChatDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CenterController extends Controller
{
    public function index()
    {
        $role = Access::role();
        $agent = in_array($role, ['admin', 'support']);
        $ref = ['user_id' => auth()->id()];
        $settings = DB::table('account_options')->where($ref)->first();
        $news = DB::table('bulletins')->whereIn('audience', $role === 'admin' ? ['all', 'representative', 'association_manager', 'distribution'] : ['all', $role])->orderByDesc('id')->paginate(10, ['*'], 'news')->withQueryString();
        $tickets = DB::table('tickets')->when(! $agent, fn ($q) => $q->where($ref))->orderByRaw("CASE WHEN state='closed' THEN 1 ELSE 0 END")->orderByDesc('updated_at')->orderByDesc('id')->paginate(12, ['*'], 'tickets')->withQueryString();
        $late = in_array($role, ['admin', 'registration', 'representative']) ? DB::table('field_needs AS n')->whereIn('camp_id', Access::camps()->select('id'))->whereDate('due', '<', today())->whereRaw('n.quantity > (SELECT COALESCE(SUM(received),0) FROM pledges WHERE need_id=n.id)')->count() : 0;

        return view('field.center', compact('settings', 'news', 'tickets', 'agent', 'late'));
    }

    public function store(Request $r)
    {
        $kind = $r->validate(['kind' => 'required|in:pin,news,ticket,reply,rate,preferences,seen'])['kind'];
        $me = auth()->id();
        $ref = ['user_id' => $me];
        if ($kind === 'pin') {
            $contact = $r->integer('contact');
            ChatDirectory::contact($contact);
            $ref += compact('contact');
            if (! DB::table('pinned_contacts')->where($ref)->delete()) {
                DB::table('pinned_contacts')->insertOrIgnore($ref);
            }

            return back();
        }
        if ($kind === 'preferences' || $kind === 'seen') {
            $changes = $kind === 'preferences' ? ['notify' => $r->boolean('notify')] : ['seen' => (int) DB::table('bulletins')->max('id')];
            DB::table('account_options')->updateOrInsert($ref, $changes);
        } elseif ($kind === 'news') {
            Access::only('admin');
            $d = $r->validate(['audience' => 'required|in:all,representative,association_manager,distribution', 'body' => 'required|string|max:800']);
            $id = DB::table('bulletins')->insertGetId($ref + ['body' => encrypt($d['body']), 'audience' => $d['audience'], 'created_at' => now()]);
            Access::audit('bulletin.published', 'bulletin', $id);
            if (in_array(config('queue.default'), ['database', 'redis']) && config('mail.default') === 'smtp') {
                User::whereStatus('active')->whereIn('id', DB::table('account_options')->where('notify', true)->select('user_id'))->select('id')->chunkById(200, function ($users) use ($id) {
                    foreach ($users as $u) {
                        NotifyBulletin::dispatch($id, $u->id);
                    }
                });
            }
        } elseif ($kind === 'ticket') {
            $body = $r->validate(['body' => 'required|string|max:1200'])['body'];
            $id = DB::table('tickets')->insertGetId($ref + ['body' => encrypt($body), 'created_at' => now(), 'updated_at' => now()]);
            Access::audit('ticket.opened', 'ticket', $id);
        } else {
            $id = $r->integer('ticket');
            if ($kind === 'reply') {
                Access::only('admin', 'support');
                $d = $r->validate(['answer' => 'required|string|max:1200', 'state' => 'required|in:investigating,closed']);
                $n = DB::table('tickets')->where('id', $id)->where('state', '!=', 'closed')->update(['state' => $d['state'], 'answer' => encrypt($d['answer']), 'updated_at' => now()]);
            } else {
                $rating = $r->validate(['rating' => 'required|integer|between:1,5'])['rating'];
                $n = DB::table('tickets')->where($ref)->where('id', $id)->where('state', 'closed')->whereNull('rating')->update(compact('rating'));
            }
            abort_unless($n, 404);
            Access::audit('ticket.'.$kind, 'ticket', $id);
        }

        return back()->with('success',__('تم الحفظ.'));
    }
}

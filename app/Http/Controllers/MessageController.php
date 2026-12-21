<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Support\ChatDirectory;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function unread()
    {
        return response()->json(['unread' => ChatDirectory::unread()]);
    }

    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);
        $me = auth()->id();
        $contacts = ChatDirectory::contacts()->select(['id', 'role_id', 'association_id', 'full_name', 'avatar_path', 'job_title'])
            ->with(['association:id,name', 'role', 'assignments' => ChatDirectory::activeAssignments(...), 'assignments.camp:id,name'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $like = '%'.$request->input('q').'%';
                $query->where(fn ($q) => $q->where('full_name', 'like', $like)
                    ->orWhereHas('role', fn ($q) => $q->where('title_ar', 'like', $like))
                    ->orWhereHas('association', fn ($q) => $q->where('name', 'like', $like))
                    ->orWhereHas('assignments', fn ($q) => $q->where('status', 'active')
                        ->whereHas('camp', fn ($q) => $q->where('status', 'active')->where('name', 'like', $like))));
            })
            ->addSelect([
                'pinned' => \Illuminate\Support\Facades\DB::table('pinned_contacts')->selectRaw('1')->where('user_id',$me)->whereColumn('contact','users.id'),
                'unread' => Message::selectRaw('COUNT(*)')->where('recipient_id', $me)->whereColumn('sender_id', 'users.id')->whereNull('read_at'),
                'last_message' => Message::selectRaw('MAX(id)')->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('recipient_id', $me)->whereColumn('sender_id', 'users.id'))
                    ->orWhere(fn ($q) => $q->where('sender_id', $me)->whereColumn('recipient_id', 'users.id'))),
            ])
            ->orderByDesc('pinned')->orderByDesc('unread')->orderByDesc('last_message')->orderBy('full_name')->orderBy('id')
            ->paginate(18)->withQueryString();

        if ($request->ajax() && $request->header('X-Sanad-Fragment') === 'contacts') {
            return response()->view('contacts', compact('contacts'))
                ->header('X-Sanad-Unread', (string) ChatDirectory::unread());
        }

        $team = ChatDirectory::contacts()->whereHas('role', fn ($q) => $q->whereIn('code', ['admin', 'support']))
            ->with('role')->orderBy('id')->get()->unique('role_id');

        return view('messages', compact('contacts', 'team'));
    }

    public function show(int $contact)
    {
        $peer = ChatDirectory::contact($contact);
        $messages = Message::between(auth()->id(), $contact)->latest('id')->simplePaginate(40);

        $pinned=\Illuminate\Support\Facades\DB::table('pinned_contacts')->where('user_id',auth()->id())->where('contact',$contact)->exists();
        return view('thread', compact('peer', 'messages','pinned'));
    }

    public function send(Request $request, int $contact)
    {
        ChatDirectory::contact($contact);
        $data = $request->validate(['body' => 'required|string|max:2000']);
        Message::create(['sender_id' => auth()->id(), 'recipient_id' => $contact, 'body' => $data['body']]);

        return redirect()->route('messages.show', $contact);
    }

    public function refresh(Request $request, int $contact)
    {
        ChatDirectory::contact($contact);
        $data = $request->validate([
            'seen' => 'array|max:100', 'seen.*' => 'integer|min:1',
            'after' => 'nullable|integer|min:0',
        ]);
        Message::where('sender_id', $contact)->where('recipient_id', auth()->id())
            ->whereIn('id', $data['seen'] ?? [])->whereNull('read_at')->update(['read_at' => now()]);
        $messages = isset($data['after'])
            ? Message::between(auth()->id(), $contact)->where('id', '>', $data['after'])->orderBy('id')->limit(40)->get()
            : collect();

        return response()->json([
            'messages' => $messages->map(fn (Message $message) => [
                'id' => $message->id,
                'body' => $message->body,
                'mine' => $message->sender_id === auth()->id(),
                'unread' => $message->recipient_id === auth()->id() && ! $message->read_at,
                'iso' => $message->created_at->toIso8601String(),
                'time' => $message->created_at->tz('Asia/Gaza')->format('Y/m/d H:i'),
            ])->values(),
            'unread' => ChatDirectory::unread(),
        ]);
    }
}

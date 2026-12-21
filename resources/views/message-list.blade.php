@foreach($messages as $message)
    <article @class(['bubble','mine'=>$message->sender_id === auth()->id()]) data-message="{{ $message->id }}"
        @if(!$message->read_at && $message->recipient_id === auth()->id()) data-unread @endif>
        <p dir="auto">{{ $message->body }}</p>
        <time datetime="{{ $message->created_at->toIso8601String() }}" dir="ltr">{{ $message->created_at->tz('Asia/Gaza')->format('Y/m/d H:i') }}</time>
    </article>
@endforeach

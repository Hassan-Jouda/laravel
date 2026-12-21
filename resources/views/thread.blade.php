@extends('layout')
@section('office','1')
@section('title',__('محادثة خاصة'))
@section('content')
<section class="panel chat" data-thread="{{ route('messages.refresh', $peer->id) }}" data-latest="{{ $messages->onFirstPage() ? '1' : '0' }}">
    <div class="section-title">
        <a class="profile-link" href="{{ route('profile', $peer->id) }}">
            <x-avatar :user="$peer"/>
            <div><h1>{{ $peer->full_name }}</h1><small>{{ __($peer->role->title_ar) }} @if($peer->association) · {{ $peer->association->name }} @endif</small></div>
        </a>
        <form method="post" action="{{route('center.store')}}">@csrf<input type="hidden" name="kind" value="pin"><input type="hidden" name="contact" value="{{$peer->id}}"><button class="button ghost small">{{$pinned?__('إلغاء التثبيت'):__('تثبيت')}}</button></form>
        @if($peer->role->code==='support')<a href="{{route('center')}}#ticket">{{__('فتح تذكرة')}}</a>@endif
        <a class="button ghost small" href="{{ route('messages') }}">{{ __('كل المحادثات') }}</a>
    </div>
    <p class="muted">{{ __('للتنسيق فقط. تجنّب إرسال الهويات وبيانات الأسر وكلمات المرور.') }}</p>
    <div class="chat-stream" tabindex="0" aria-label="{{ __('سجل الرسائل') }}">
        @if($messages->hasMorePages())<a class="button ghost small" href="{{ $messages->nextPageUrl() }}">{{ __('رسائل أقدم') }}</a>@endif
        <div role="log" aria-live="polite" data-bubbles>
            @include('message-list', ['messages'=>$messages->getCollection()->reverse()])
        </div>
        @if(!$messages->count())<p class="empty" data-no-messages>{{ __('ابدأ المحادثة بكتابة رسالة.') }}</p>@endif
        @if(!$messages->onFirstPage())<a class="button ghost" href="{{ $messages->previousPageUrl() }}">{{ __('رسائل أحدث') }}</a>@endif
    </div>
    <form method="post" action="{{ route('messages.send', $peer->id) }}" class="chat-form">
        @csrf
        <textarea name="body" rows="2" maxlength="2000" aria-label="{{ __('نص الرسالة') }}" placeholder="{{ __('اكتب رسالة…') }}" required></textarea>
        <button class="button">{{ __('إرسال') }} <x-icon name="arrow"/></button>
    </form>
    <small role="status" data-connection></small>
</section>
@endsection

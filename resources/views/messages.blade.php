@extends('layout')
@section('office','1')
@section('title',__('المحادثات'))
@section('content')
<div class="heading">
    <div><h1>{{ __('المحادثات') }}</h1><p>{{ __('تظهر الرسائل غير المقروءة أولًا، ثم آخر من راسلتهم.') }}</p></div>
    <div class="actions">
        @foreach($team as $member)
            <a href="{{ route('messages.show', $member->id) }}" class="button {{ $member->role->code === 'support' ? '' : 'ghost' }}"><x-icon name="chat"/> {{ __($member->role->title_ar) }}</a>
        @endforeach
    </div>
</div>
<section class="panel">
    <form method="get" class="filters">
        <x-field name="q" :label="__('البحث في جهات الاتصال')" :value="request('q')" :restore="false" :placeholder="__('اسم، دور، جمعية أو مخيم')" maxlength="100"/>
        <button class="button"><x-icon name="search"/> {{ __('بحث') }}</button>
        @if(request()->filled('q'))<a class="button ghost" href="{{ route('messages') }}">{{ __('مسح البحث') }}</a>@endif
    </form>
    @include('contacts')
</section>
@endsection

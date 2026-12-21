@extends('layout')
@section('title',__('الأسئلة الشائعة'))
@section('content')
<div class="form-page">
    <div class="heading"><div><h1>{{ __('الأسئلة الشائعة') }}</h1><p>{{ __('إجابات عن التسجيل والتوزيع والخصوصية واستخدام المنصة.') }}</p></div></div>
    <label class="field"><span>{{ __('ابحث في الأسئلة والإجابات') }}</span><input type="search" data-faq-search placeholder="{{ __('مثال: رمز المتابعة') }}"></label>
    @foreach($sections as $category => $questions)
    <section class="portal-help panel" data-faq-category>
        <h2>{{ $category }}</h2>
        @foreach($questions as $question=>$answer)
            <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
        @endforeach
    </section>
    @endforeach
    <p role="status" data-faq-empty hidden>{{ __('لا توجد نتائج. جرّب كلمة أقصر.') }}</p>
    <div class="actions"><a class="button ghost" href="{{ route('about') }}">{{ __('عن سند') }}</a>
        <a class="button" href="{{ auth()->check() ? route('messages') : route('login') }}">{{ auth()->check() ? __('المحادثات والدعم') : __('تسجيل الدخول') }}</a></div>
</div>
@endsection

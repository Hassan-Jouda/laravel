@extends('layout')
@section('office','1')
@section('title',__('إيصال استلام'))
@section('content')
<section class="panel form-page receipt"><img class="sanad-wordmark" src="/brand/sanad-540.webp" width="165" height="55" alt="{{__('سند المخيمات')}}">
    <div class="section-title"><h1>{{ __('إيصال استلام مساعدة') }}</h1><x-status value="delivered"/></div>
    <p>{{ __('سند المخيمات') }} · {{ $campaign->title }}</p>
    <code class="tracking">{{ $record->receipt_reference }}</code>
    <div class="info-grid">
        <div><small>{{ __('رمز الأسرة') }}</small><code>{{ $record->household->household_code }}</code></div>
        <div><small>{{ __('وقت التسليم بتوقيت UTC') }}</small><bdi>{{ $record->received_at }}</bdi></div>
        <div><small>{{ __('نوع المساعدة') }}</small>{{ $campaign->aidType->name }}</div>
        <div><small>{{ __('الكمية المستلمة') }}</small>{{ $record->units_received }} {{ $campaign->aidType->unit }}</div>
    </div>
    <div class="actions">
        <button type="button" class="button" data-print>{{ __('طباعة الإيصال') }}</button>
        <a class="button ghost" href="{{ route('distribution.show',$event) }}">{{ __('العودة إلى الفعالية') }}</a>
    </div>
</section>
@endsection

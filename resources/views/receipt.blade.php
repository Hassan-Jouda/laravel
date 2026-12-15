@extends('layout')
@section('office','1')
@section('title','إيصال استلام')
@section('content')
<section class="panel form-page receipt">
    <div class="section-title"><h1>إيصال استلام مساعدة</h1><x-status value="delivered"/></div>
    <p>سند المخيمات · {{ $campaign->title }}</p>
    <code class="tracking">{{ $record->receipt_reference }}</code>
    <div class="info-grid">
        <div><small>رمز الأسرة</small><code>{{ $record->household->household_code }}</code></div>
        <div><small>وقت التسليم بتوقيت UTC</small><bdi>{{ $record->received_at }}</bdi></div>
        <div><small>نوع المساعدة</small>{{ $campaign->aidType->name }}</div>
        <div><small>الكمية المستلمة</small>{{ $record->units_received }} {{ $campaign->aidType->unit }}</div>
    </div>
    <div class="actions">
        <button type="button" class="button" data-print>طباعة الإيصال</button>
        <a class="button ghost" href="{{ route('distribution.show',$event) }}">العودة إلى الفعالية</a>
    </div>
</section>
@endsection

@extends('layout')
@section('title', $item->title)
@section('content')
<div class="heading"><div><a href="{{ route('community.campaigns') }}">{{ __('إعلانات حملات الجمعيات') }}</a><h1>{{ $item->title }}</h1><p>{{ $item->organizer }} · {{ $item->camp }} · {{ $item->scheduled_on }} @if($item->cancelled_at) · {{ __('ملغاة') }} @endif</p></div></div>
<div class="stats">
<section class="stat"><h2>{{ __('الكمية المخصّصة') }}</h2><strong>{{ $allocation ? $allocation->planned_units.' '.$allocation->unit : __('لم يُربط تخصيص') }}</strong></section>
<section class="stat"><h2>{{ __('وصل إلى مستودع المخيم') }}</h2>@forelse($arrivals as $lot)<p>{{ $lot->item }} · {{ $lot->amount }} {{ $lot->unit }}</p>@empty<p>{{ __('لا يوجد تحويل مسجّل') }}</p>@endforelse</section>
<section class="stat"><h2>{{ __('تسلّمته الأسر') }}</h2><strong>{{ $allocation ? ((int)$deliveries->amount).' '.$allocation->unit : __('لم يُربط تخصيص') }}</strong></section>
</div><p>{{ __('آخر تحديث') }} · <bdi>{{ \Carbon\Carbon::parse($latest,'UTC')->tz('Asia/Gaza')->format('Y-m-d H:i') }}</bdi> · {{ __('توقيت غزة') }}</p>
@endsection

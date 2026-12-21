@extends('layout')
@section('office','1')
@section('title',__('تفاصيل الشكوى'))
@section('content')
<div class="heading"><div><a href="{{ route('complaints') }}">{{ __('الشكاوى والتصحيحات') }}</a><h1>{{ __('شكوى #') }}{{ $complaint->id }}</h1><p>{{ $complaint->camp->name }}</p></div><x-status :value="$complaint->status"/></div>
<section class="panel"><div class="info-grid">
<div><small>{{ __('التصنيف') }}</small><x-status :value="$complaint->category"/></div><div><small>{{ __('المراجع') }}</small>{{ $complaint->reviewer?->full_name ?? __('بانتظار الإحالة') }}</div>
<div><small>{{ __('الوصف') }}</small>{{ $complaint->description }}</div><div><small>{{ __('المعالجة') }}</small>{{ $complaint->resolution ?? '—' }}</div>
</div></section>
@if(in_array($role,['admin','registration']) && $complaint->status!=='closed')
<section class="panel"><div class="section-title"><h2>{{ __('مراجعة الشكوى') }}</h2></div><form method="post" class="form-grid" action="{{ route('complaints.resolve',$complaint) }}">@csrf
<x-field name="assigned_to_user_id" :label="__('المراجع المسؤول')" :options="$reviewers" :value="$complaint->assigned_to_user_id" required/>
<x-field name="status" :label="__('الإجراء')" :options="match($complaint->status) { 'open'=>['investigating'=>__('إحالة للمعالجة')], 'investigating'=>['investigating'=>__('تحديث الإحالة'),'resolved'=>__('تسجيل المعالجة')], default=>['closed'=>__('إغلاق الشكوى')] }" required/>
<div class="span-all"><x-field name="resolution" :label="__('نتيجة المعالجة')" type="textarea" maxlength="1500"/></div>
<button class="button">{{ __('حفظ الإجراء') }}</button></form></section>
@endif
@endsection

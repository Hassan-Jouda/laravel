@extends('layout')
@section('office','1')
@section('title','تفاصيل الشكوى')
@section('content')
<div class="heading"><div><a href="{{ route('complaints') }}">الشكاوى والتصحيحات</a><h1>شكوى #{{ $complaint->id }}</h1><p>{{ $complaint->camp->name }}</p></div><x-status :value="$complaint->status"/></div>
<section class="panel"><div class="info-grid">
<div><small>التصنيف</small><x-status :value="$complaint->category"/></div><div><small>المراجع</small>{{ $complaint->reviewer?->full_name ?? 'بانتظار الإحالة' }}</div>
<div><small>الوصف</small>{{ $complaint->description }}</div><div><small>المعالجة</small>{{ $complaint->resolution ?? '—' }}</div>
</div></section>
@if(in_array($role,['admin','registration']) && $complaint->status!=='closed')
<section class="panel"><div class="section-title"><h2>مراجعة الشكوى</h2></div><form method="post" class="form-grid" action="{{ route('complaints.resolve',$complaint) }}">@csrf
<x-field name="assigned_to_user_id" label="المراجع المسؤول" :options="$reviewers" :value="$complaint->assigned_to_user_id" required/>
<x-field name="status" label="الإجراء" :options="match($complaint->status) { 'open'=>['investigating'=>'إحالة للمعالجة'], 'investigating'=>['investigating'=>'تحديث الإحالة','resolved'=>'تسجيل المعالجة'], default=>['closed'=>'إغلاق الشكوى'] }" required/>
<div class="span-all"><x-field name="resolution" label="نتيجة المعالجة" type="textarea" maxlength="1500"/></div>
<button class="button">حفظ الإجراء</button></form></section>
@endif
@endsection

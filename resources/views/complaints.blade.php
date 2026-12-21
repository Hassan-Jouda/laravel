@extends('layout')
@section('office','1')
@section('title',__('الشكاوى والتصحيحات'))
@section('content')
<div class="heading"><div><h1>{{ __('الشكاوى والتصحيحات') }}</h1><p>{{ __('سجّل الشكوى وتابع إحالتها إلى مراجع.') }}</p></div></div>
<details class="panel"><summary>{{ __('تسجيل شكوى أو تصحيح') }}</summary><form class="form-grid" method="post" action="{{ route('complaints.create') }}">@csrf
<x-field name="camp_id" :label="__('المخيم')" :options="$camps" required/>
<x-field name="household_code" :label="__('رمز الأسرة إن وجد')" dir="ltr" maxlength="40"/>
<x-field name="category" :label="__('التصنيف')" :options="['correction'=>__('تصحيح بيانات'),'assistance'=>__('مساعدة'),'conduct'=>__('سلوك'),'other'=>__('أخرى')]" required/>
<div class="span-all"><x-field name="description" :label="__('وصف الشكوى')" type="textarea" required maxlength="1500"/></div>
<button class="button">{{ __('تسجيل الشكوى') }}</button></form></details>
<section class="panel"><form method="get" class="filters"><x-field name="status" :label="__('الحالة')" :value="request('status')" :options="['open'=>__('مفتوحة'),'investigating'=>__('قيد المعالجة'),'resolved'=>__('تمت المعالجة'),'closed'=>__('مغلقة')]" :placeholder="__('كل الحالات')"/><button class="button ghost">{{ __('تصفية') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('المرجع') }}</th><th>{{ __('المخيم') }}</th><th>{{ __('التصنيف') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('التاريخ') }}</th></tr></thead><tbody>
@forelse($items as $item)<tr><td><a href="{{ route('complaints.show',$item) }}">{{ __('شكوى #') }}{{ $item->id }}</a></td><td>{{ $item->camp->name }}</td><td><x-status :value="$item->category"/></td><td><x-status :value="$item->status"/></td><td>{{ $item->created_at->format('Y-m-d') }}</td></tr>
@empty<tr><td colspan="5" class="empty">{{ __('لا توجد شكاوى بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

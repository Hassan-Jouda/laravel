@extends('layout')
@section('office','1')
@section('title','الشكاوى والتصحيحات')
@section('content')
<div class="heading"><div><h1>الشكاوى والتصحيحات</h1><p>سجّل الشكوى وتابع إحالتها إلى مراجع.</p></div></div>
<details class="panel"><summary>تسجيل شكوى أو تصحيح</summary><form class="form-grid" method="post" action="{{ route('complaints.create') }}">@csrf
<x-field name="camp_id" label="المخيم" :options="$camps" required/>
<x-field name="household_code" label="رمز الأسرة إن وجد" dir="ltr" maxlength="40"/>
<x-field name="category" label="التصنيف" :options="['correction'=>'تصحيح بيانات','assistance'=>'مساعدة','conduct'=>'سلوك','other'=>'أخرى']" required/>
<div class="span-all"><x-field name="description" label="وصف الشكوى" type="textarea" required maxlength="1500"/></div>
<button class="button">تسجيل الشكوى</button></form></details>
<section class="panel"><form method="get" class="filters"><x-field name="status" label="الحالة" :value="request('status')" :options="['open'=>'مفتوحة','investigating'=>'قيد المعالجة','resolved'=>'تمت المعالجة','closed'=>'مغلقة']" placeholder="كل الحالات"/><button class="button ghost">تصفية</button></form>
<div class="table-wrap"><table><thead><tr><th>المرجع</th><th>المخيم</th><th>التصنيف</th><th>الحالة</th><th>التاريخ</th></tr></thead><tbody>
@forelse($items as $item)<tr><td><a href="{{ route('complaints.show',$item) }}">شكوى #{{ $item->id }}</a></td><td>{{ $item->camp->name }}</td><td><x-status :value="$item->category"/></td><td><x-status :value="$item->status"/></td><td>{{ $item->created_at->format('Y-m-d') }}</td></tr>
@empty<tr><td colspan="5" class="empty">لا توجد شكاوى بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

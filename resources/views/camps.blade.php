@extends('layout')
@section('office','1')
@section('title','المخيمات والأسر')
@section('content')
<div class="heading"><div><h1>المخيمات والأسر</h1><p>ابحث داخل المخيمات المتاحة لك واعرض سجلات الأسر.</p></div></div>
<section class="panel">
<form class="filters" method="get">
<x-field name="q" label="بحث" placeholder="اسم المخيم أو الرمز" :value="request('q')"/>
<x-field name="area_id" label="المنطقة" :options="$areas" :value="request('area_id')" placeholder="كل المناطق"/>
<x-field name="status" label="الحالة" :options="['active'=>'نشط','inactive'=>'غير نشط','closed'=>'مغلق']" :value="request('status')" placeholder="كل الحالات"/>
<button class="button ghost">تصفية</button></form>
<div class="table-wrap"><table><thead><tr><th>المخيم</th><th>الرمز</th><th>المنطقة</th><th>الأسر المسجلة</th><th>الأسر التقديرية</th><th>الحالة</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a href="{{ route('camps.show',$item) }}">{{ $item->name }}</a></td><td><code>{{ $item->camp_code }}</code></td><td>{{ $item->area->name }}</td><td>{{ $item->households_count }}</td><td>{{ $item->estimated_households }}</td><td><x-status :value="$item->status"/></td></tr>
@empty<tr><td colspan="6" class="empty">لا توجد مخيمات بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/>
</section>
@endsection

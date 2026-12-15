@extends('layout')
@section('office','1')
@section('title','فعاليات التوزيع')
@section('content')
<div class="heading"><div><h1>فعاليات التوزيع</h1><p>اعرض جلسات التوزيع المتاحة حسب المخيم والحملة.</p></div></div>
<section class="panel"><form class="filters" method="get">
<x-field name="camp_id" label="المخيم" :options="$camps" :value="request('camp_id')" placeholder="كل المخيمات"/>
<x-field name="campaign_id" label="الحملة" :options="$campaigns" :value="request('campaign_id')" placeholder="كل الحملات"/>
<button class="button ghost">تصفية</button></form>
<div class="table-wrap"><table><thead><tr><th>الحملة</th><th>المخيم</th><th>التاريخ</th><th>الحالة</th><th>القائمة</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->allocation->campaign->title }}</td><td>{{ $item->allocation->camp->name }}</td><td>{{ $item->event_date }}</td><td><x-status :value="$item->status"/></td><td><a href="{{ route('distribution.show',$item) }}">فتح الفعالية ←</a></td></tr>
@empty<tr><td colspan="5" class="empty">لا توجد فعاليات بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

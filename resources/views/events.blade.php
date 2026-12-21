@extends('layout')
@section('office','1')
@section('title',__('فعاليات التوزيع'))
@section('content')
<div class="heading"><div><h1>{{ __('فعاليات التوزيع') }}</h1><p>{{ __('اعرض جلسات التوزيع المتاحة حسب المخيم والحملة.') }}</p></div></div>
<section class="panel"><form class="filters" method="get">
<x-field name="camp_id" :label="__('المخيم')" :options="$camps" :value="request('camp_id')" :placeholder="__('كل المخيمات')"/>
<x-field name="campaign_id" :label="__('الحملة')" :options="$campaigns" :value="request('campaign_id')" :placeholder="__('كل الحملات')"/>
<button class="button ghost">{{ __('تصفية') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('الحملة') }}</th><th>{{ __('المخيم') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('القائمة') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->allocation->campaign->title }}</td><td>{{ $item->allocation->camp->name }}</td><td>{{ $item->event_date }}</td><td><x-status :value="$item->status"/></td><td><a href="{{ route('distribution.show',$item) }}">{{ __('فتح الفعالية') }} ←</a></td></tr>
@empty<tr><td colspan="5" class="empty">{{ __('لا توجد فعاليات بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

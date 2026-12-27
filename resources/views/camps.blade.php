@extends('layout')
@section('office','1')
@section('title',__('المخيمات والأسر'))
@section('content')
<div class="heading"><div><h1>{{ __('المخيمات والأسر') }}</h1><p>{{ __('ابحث داخل المخيمات المتاحة لك واعرض سجلات الأسر.') }}</p></div></div>
<section class="panel">
<form class="filters" method="get">
<x-field name="q" :label="__('بحث')" :placeholder="__('اسم المخيم أو الرمز')" :value="request('q')"/>
<x-field name="area_id" :label="__('المنطقة')" :options="$areas" :value="request('area_id')" :placeholder="__('كل المناطق')"/>
<x-field name="status" :label="__('الحالة')" :options="['active'=>__('نشط'),'inactive'=>__('غير نشط'),'closed'=>__('مغلق')]" :value="request('status')" :placeholder="__('كل الحالات')"/>
<button class="button ghost">{{ __('تصفية') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('الرمز') }}</th><th>{{ __('المنطقة') }}</th><th>{{ __('الأسر المسجلة') }}</th><th>{{ __('الأسر التقديرية') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الإجراء') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a href="{{ route('camps.show',$item) }}">{{ $item->name }}</a></td><td><code>{{ $item->camp_code }}</code></td><td>{{ \App\Support\Locale::place($item->area->name) }}</td><td>{{ $item->households_count }}</td><td>{{ $item->estimated_households }}</td><td><x-status :value="$item->status"/></td><td><div class="actions">@if($role === 'representative' && $item->status === 'active')<a class="button small" href="{{ route('camps.show', [$item, 'add' => 'household']) }}#add-household">{{ __('إضافة أسرة') }}</a>@endif<a class="button ghost small" href="{{ route('camps.show',$item) }}">{{ __('تفاصيل') }}</a>
@if($role !== 'representative')<a class="button ghost small" href="{{ route('camps.show',$item) }}#edit-camp">{{ __('تعديل') }}</a>@endif</div></td></tr>
@empty<tr><td colspan="7" class="empty">{{ __('لا توجد مخيمات بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/>
</section>
@endsection

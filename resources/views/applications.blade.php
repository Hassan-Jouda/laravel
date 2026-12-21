@extends('layout')
@section('office','1')
@section('title',__('طلبات التسجيل'))
@section('content')
<div class="heading"><div><h1>{{ __('طلبات التسجيل') }}</h1><p>{{ __('راجع طلبات المخيمات وتحقق من البيانات قبل الاعتماد.') }}</p></div></div>
<section class="panel">
<form class="filters" method="get"><x-field name="status" :label="__('الحالة')" :value="request('status')" :options="['pending'=>__('قيد المراجعة'),'under_review'=>__('تحت التدقيق'),'needs_info'=>__('بانتظار الاستكمال'),'approved'=>__('معتمد'),'rejected'=>__('مرفوض')]" :placeholder="__('كل الحالات')"/><button class="button ghost">{{ __('تصفية') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('المنطقة') }}</th><th>{{ __('الأسر التقديرية') }}</th><th>{{ __('تاريخ الطلب') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('المراجعة') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->camp_name }}</td><td>{{ \App\Support\Locale::place($item->area->name) }}</td><td>{{ $item->estimated_households }}</td><td>{{ $item->created_at->format('Y-m-d') }}</td><td><x-status :value="$item->status"/></td><td><a href="{{ route('applications.show',$item) }}">{{ __('فتح الطلب') }} ←</a></td></tr>
@empty<tr><td colspan="6" class="empty">{{ __('لا توجد طلبات بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/>
</section>
@endsection

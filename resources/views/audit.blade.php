@extends('layout')
@section('office','1')
@section('title',__('سجل التدقيق'))
@section('content')
<div class="heading"><div><h1>{{ __('سجل التدقيق') }}</h1><p>{{ __('تتبّع عمليات الدخول والاعتماد وتغييرات الصلاحيات والتوزيع.') }}</p></div></div>
<section class="panel"><form method="get" class="filters"><x-field name="target_type" :label="__('نوع السجل')" :value="request('target_type')" :options="['user'=>__('حساب'),'application'=>__('طلب'),'camp'=>__('مخيم'),'assignment'=>__('تكليف'),'household'=>__('أسرة'),'person'=>__('فرد'),'campaign'=>__('حملة'),'allocation'=>__('تخصيص'),'event'=>__('فعالية'),'distribution_record'=>__('إيصال'),'complaint'=>__('شكوى'),'report'=>__('تقرير')]" :placeholder="__('كل الأنواع')"/><x-field name="action" :label="__('الإجراء')" :value="request('action')" maxlength="120"/>
<x-field name="actor_user_id" :label="app()->isLocale('ar') ? 'رقم حساب المنفّذ' : 'Actor account ID'" type="number" min="1" :value="request('actor_user_id')"/>
<x-field name="target_id" :label="app()->isLocale('ar') ? 'رقم السجل' : 'Record ID'" type="number" min="1" :value="request('target_id')"/>
<button class="button ghost" name="format" value="csv">{{ app()->isLocale('ar') ? 'تصدير CSV' : 'Export CSV' }}</button><button class="button ghost">{{ __('تصفية') }}</button></form>
<div class="table-wrap"><table><thead><tr><th>{{ __('الوقت') }}</th><th>{{ __('المنفّذ') }}</th><th>{{ __('الإجراء') }}</th><th>{{ __('السجل') }}</th></tr></thead><tbody>
@forelse($items as $item)<tr><td><bdi>{{ $item->occurred_at }}</bdi></td><td>{{ $item->actor?->full_name ?? __('غير مسجّل') }}</td><td><code>{{ $item->action }}</code></td><td><code>{{ $item->target_type }} #{{ $item->target_id ?? '—' }}</code></td></tr>
@empty<tr><td colspan="4" class="empty">{{ __('لا توجد عمليات بهذا الاختيار.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

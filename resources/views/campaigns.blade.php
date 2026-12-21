@extends('layout')
@section('office','1')
@section('title',__('حملات المساعدات'))
@section('content')
<div class="heading"><div><h1>{{ __('حملات المساعدات') }}</h1><p>{{ __('عرّف أنواع المساعدات وخطّط الحملات والتخصيصات.') }}</p></div></div>
<details class="panel"><summary>{{ __('إضافة نوع مساعدة') }}</summary><form method="post" class="form-grid" action="{{ route('aid-types.create') }}">@csrf
<x-field name="code" :label="__('رمز النوع')" required maxlength="30" dir="ltr" placeholder="FOOD"/>
<x-field name="name" :label="__('اسم النوع')" required maxlength="140"/>
<x-field name="unit" :label="__('وحدة القياس')" required maxlength="40"/>
<button class="button">{{ __('حفظ النوع') }}</button></form></details>
<details class="panel"><summary>{{ __('إنشاء حملة') }}</summary><form method="post" class="form-grid" action="{{ route('campaigns.create') }}">@csrf
<x-field name="title" :label="__('اسم الحملة')" required maxlength="200"/>
<x-field name="aid_type_id" :label="__('نوع المساعدة')" :options="$types" required/>
<x-field name="planned_start" :label="__('بداية الحملة')" type="date" required/>
<x-field name="planned_end" :label="__('نهاية الحملة')" type="date" required/>
<x-field name="unit_budget" :label="__('إجمالي الوحدات المتاحة')" type="number" min="1" required/>
<div class="span-all"><x-field name="eligibility_notes" :label="__('معايير الاستحقاق')" type="textarea" required maxlength="1500"/></div>
<button class="button">{{ __('إنشاء الحملة') }}</button></form></details>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>{{ __('الحملة') }}</th><th>{{ __('نوع المساعدة') }}</th><th>{{ __('الفترة') }}</th><th>{{ __('الوحدات') }}</th><th>{{ __('المخيمات') }}</th><th>{{ __('الحالة') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a href="{{ route('campaigns.show',$item) }}">{{ $item->title }}</a></td><td>{{ $item->aidType->name }}</td><td>{{ $item->planned_start }} — {{ $item->planned_end }}</td><td>{{ $item->unit_budget }}</td><td>{{ $item->allocations_count }}</td><td><x-status :value="$item->status"/></td></tr>
@empty<tr><td colspan="6" class="empty">{{ __('لا توجد حملات بعد.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

@extends('layout')
@section('office','1')
@section('title',__('تفاصيل المخيم'))
@section('content')
<div class="heading"><div><a href="{{ route('camps') }}">{{ __('المخيمات والأسر') }}</a><h1>{{ $camp->name }}</h1><p>{{ \App\Support\Locale::place($camp->area->name) }} @if($camp->street) · {{ $camp->street }} @endif · <code>{{ $camp->camp_code }}</code></p></div>
<div class="actions"><x-status :value="$camp->status"/>@if($role==='admin')<a class="button ghost" href="{{ route('assignments',$camp) }}">{{ __('تكليف المندوبين') }}</a>@endif</div></div>
<div class="stats">@foreach([[__('الأسر المسجلة'),$camp->households_count],[__('الأفراد المسجلون'),$persons],[__('الأسر التقديرية'),$camp->estimated_households],[__('الأفراد التقديريون'),$camp->estimated_residents]] as [$label,$value])<div class="stat"><div class="stat-top">{{ $label }}</div><strong>{{ $value }}</strong></div>@endforeach</div>
@if(in_array($role,['admin','registration']))
<details id="edit-camp" class="panel" @if($errors->hasAny(['name','area_id','address_description','estimated_residents','estimated_households'])) open @endif><summary>{{ __('تحديث بيانات المخيم') }}</summary><form class="form-grid" method="post" action="{{ route('camps.update',$camp) }}">@csrf @method('PUT')
<x-field name="name" :label="__('اسم المخيم')" :value="$camp->name" required/>
<x-gaza-address-fields :options="$addressOptions" :current-area="$camp->area" :street="$camp->street"/>
<x-field name="address_description" :label="__('الحي أو أقرب معلم')" :value="$camp->address_description" required maxlength="500"/>
<x-field name="status" :label="__('الحالة')" :value="$camp->status" :options="['active'=>__('نشط'),'inactive'=>__('غير نشط'),'closed'=>__('مغلق')]" required/>
<x-field name="estimated_households" :label="__('الأسر التقديرية')" type="number" min="0" :value="$camp->estimated_households" required/>
<x-field name="estimated_residents" :label="__('الأفراد التقديريون')" type="number" min="0" :value="$camp->estimated_residents" required/>
<button class="button">{{ __('حفظ بيانات المخيم') }}</button></form></details>
@endif
@if($camp->status === 'active')
<details id="add-household" class="panel" @if(request('add') === 'household' || $errors->hasAny(['reference_name','shelter_code','declared_size','identity_number','urgent_need'])) open @endif><summary>{{ __('إضافة أسرة') }}</summary>
<form data-confirm-save class="form-grid" method="post" action="{{ route('households.create',$camp) }}">@csrf
<input type="hidden" name="submission_key" value="{{ \Illuminate\Support\Str::uuid() }}">
<x-household-fields/>
<button class="button">{{ __('تسجيل الأسرة') }}</button></form></details>
@endif
<section class="panel"><div class="section-title"><h2>{{ __('أسر المخيم') }}</h2><span class="muted">{{ $items->total() }} {{ __('نتيجة') }}</span></div>
<form class="filters" method="get">
<x-field name="code" :label="__('بحث برمز الأسرة')" dir="ltr" maxlength="40" placeholder="HH-…" :value="request()->string('code')->toString()" :restore="false"/>
<x-field name="verification" :label="__('حالة التحقق')" :options="['pending'=>__('جميع الأسر غير المتحقق منها'),'verified'=>__('متحقق'),'unverified'=>__('لم تُراجع'),'needs_review'=>__('بحاجة للتحقق')]" :value="request()->string('verification')->toString()" :placeholder="__('كل الحالات')"/>
<button class="button">{{ __('بحث') }}</button>
<a class="button ghost" href="{{ route('camps.show',$camp) }}">{{ __('مسح الفلاتر') }}</a>
</form>
<div class="table-wrap"><table><thead><tr><th>{{ __('رمز الأسرة') }}</th><th>{{ __('الاسم المرجعي') }}</th><th>{{ __('العدد المصرّح به') }}</th><th>{{ __('الأفراد المسجلون') }}</th><th>{{ __('التحقق') }}</th><th>{{ __('الاحتياج') }}</th><th>{{ __('الإجراء') }}</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a class="code" href="{{ route('households.show',$item) }}">{{ $item->household_code }}</a></td><td>{{ $item->reference_name }}</td><td>{{ $item->declared_size }}</td><td>{{ $item->persons_count }}</td><td><x-status :value="$item->verification_status"/></td><td>@if($item->urgent_need)<x-status :value="$item->urgent_need"/>@else — @endif</td>
<td><a class="button ghost small" href="{{ route('households.show',$item) }}">{{ __('تفاصيل') }}</a></td></tr>
@empty<tr><td colspan="7" class="empty">{{ __('لا توجد أسر مطابقة.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

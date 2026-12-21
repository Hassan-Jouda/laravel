@extends('layout')
@section('office','1')
@section('title',__('سجل الأسرة'))
@section('content')
<a class="button ghost" href="{{route('family.show',$household)}}">{{__('بطاقة الأسرة وسجلها')}}</a>
<div class="heading"><div><a href="{{ route('camps.show',$household->camp) }}">{{ $household->camp->name }}</a><h1>{{ $household->reference_name }}</h1><p><code>{{ $household->household_code }}</code> · {{ __('العدد المصرّح به') }} {{ $household->declared_size }}</p></div><x-status :value="$household->verification_status"/></div>
@if($household->camp->status === 'active')
<section class="panel"><div class="section-title"><h2>{{ __('الاحتياجات الأساسية') }}</h2>@if($household->urgent_need)<x-status :value="$household->urgent_need"/>@endif</div>
<form class="filters" method="post" action="{{ route('households.need',$household) }}">@csrf @method('PATCH')
<x-field name="urgent_need" :label="__('حالة الاحتياج')" :options="\App\Models\Household::NEEDS" :value="$household->urgent_need" :placeholder="__('لا يوجد احتياج عاجل مسجّل')"/>
<button class="button">{{ __('حفظ الاحتياج') }}</button></form></section>
<details class="panel" @if($errors->hasAny(['reference_name','identity_number','forget_identity','shelter_code','declared_size'])) open @endif><summary>{{ __('تحديث بيانات الأسرة') }}</summary><form method="post" class="form-grid" action="{{ route('households.update',$household) }}">@csrf @method('PUT')
<input type="hidden" name="revision" value="{{ old('revision', $household->revision()) }}">
<x-household-fields :household="$household"/>
<button class="button">{{ __('حفظ بيانات الأسرة') }}</button></form></details>
<details class="panel"><summary>{{ __('إضافة فرد') }}</summary><form method="post" class="form-grid" action="{{ route('persons.create',$household) }}">@csrf<label><input type="checkbox" name="birth" value="1"> {{__('تسجيل مولود وزيادة العدد المصرح به')}}</label><x-person-fields/></form></details>
@endif
@if(in_array($role,['admin','registration']))
<section class="panel"><form class="filters" method="post" action="{{ route('households.verify',$household) }}">@csrf
<x-field name="verification_status" :label="__('قرار التحقق')" :options="['verified'=>__('متحقق'),'needs_review'=>__('بحاجة للتحقق')]" required/><button class="button">{{ __('حفظ حالة التحقق') }}</button></form></section>
@endif
<section class="panel"><div class="section-title"><h2>{{ __('أفراد الأسرة') }}</h2></div>
<div class="table-wrap"><table><thead><tr><th>{{ __('الاسم') }}</th><th>{{ __('سنة الميلاد') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('الإجراءات') }}</th></tr></thead><tbody>
@forelse($persons as $person)
<tr><td>{{ $person->full_name }} @if($person->is_household_head)<small>· {{ __('ممثل الأسرة') }}</small>@endif</td><td>{{ $person->birth_year ?? '—' }}</td><td><x-status :value="$person->person_status"/></td><td>
@if($person->person_status==='active')
@if($household->camp->status==='active')<details><summary>{{ __('تعديل') }}</summary><form class="form-grid" method="post" action="{{ route('persons.update',[$household,$person]) }}">@csrf @method('PUT') <x-person-fields :person="$person"/></form></details>@endif
@if(in_array($role,['admin','registration']))<details><summary>{{ __('تعطيل') }}</summary><form method="post" action="{{ route('persons.deactivate',[$household,$person]) }}">@csrf <label><input type="checkbox" name="death" value="1"> {{__('تسجيل وفاة وخفض العدد المصرح به')}}</label><x-field name="reason" :label="__('سبب التعطيل')" required :restore="false"/><button class="button danger small">{{ __('تأكيد التعطيل') }}</button></form></details>@endif
@endif
</td></tr>
@empty<tr><td colspan="4" class="empty">{{ __('لا يوجد أفراد مسجلون.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$persons"/>
</section>
<section class="panel"><div class="section-title"><h2>{{ __('سجل المساعدات') }}</h2></div><div class="table-wrap"><table><thead><tr><th>{{ __('الحملة') }}</th><th>{{ __('الفعالية') }}</th><th>{{ __('الوحدات') }}</th><th>{{ __('الإيصال') }}</th><th>{{ __('الحالة') }}</th></tr></thead><tbody>
@forelse($records as $record)
<tr><td>{{ $record->event->allocation->campaign->title }}</td><td>{{ $record->event->event_date }}</td><td>{{ $record->units_received }}</td><td><code>{{ $record->status === 'not_received' ? '—' : $record->receipt_reference }}</code></td><td><x-status :value="$record->status"/></td></tr>
@empty<tr><td colspan="5" class="empty">{{ __('لا توجد مساعدات في السجل.') }}</td></tr>@endforelse
</tbody></table></div><x-pager :items="$records"/></section>
@endsection

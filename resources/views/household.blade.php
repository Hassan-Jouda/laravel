@extends('layout')
@section('office','1')
@section('title','سجل الأسرة')
@section('content')
<div class="heading"><div><a href="{{ route('camps.show',$household->camp) }}">{{ $household->camp->name }}</a><h1>{{ $household->reference_name }}</h1><p><code>{{ $household->household_code }}</code> · العدد المصرّح به {{ $household->declared_size }}</p></div><x-status :value="$household->verification_status"/></div>
@if($household->camp->status === 'active')
<details class="panel"><summary>تحديث بيانات الأسرة</summary><form method="post" class="form-grid" action="{{ route('households.update',$household) }}">@csrf @method('PUT')
<x-field name="reference_name" label="الاسم المرجعي" :value="$household->reference_name" required/>
<x-field name="shelter_code" label="رمز المأوى الداخلي" :value="$household->shelter_code" required/>
<x-field name="declared_size" label="العدد المصرّح به" type="number" min="1" max="100" :value="$household->declared_size" required/>
<button class="button">حفظ بيانات الأسرة</button></form></details>
<details class="panel"><summary>إضافة فرد</summary><form method="post" class="form-grid" action="{{ route('persons.create',$household) }}">@csrf<x-person-fields/></form></details>
@endif
@if(in_array($role,['admin','registration']))
<section class="panel"><form class="filters" method="post" action="{{ route('households.verify',$household) }}">@csrf
<x-field name="verification_status" label="قرار التحقق" :options="['verified'=>'متحقق','needs_review'=>'بحاجة للتحقق']" required/><button class="button">حفظ حالة التحقق</button></form></section>
@endif
<section class="panel"><div class="section-title"><h2>أفراد الأسرة</h2></div>
<div class="table-wrap"><table><thead><tr><th>الاسم</th><th>سنة الميلاد</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>
@forelse($persons as $person)
<tr><td>{{ $person->full_name }} @if($person->is_household_head)<small>· ممثل الأسرة</small>@endif</td><td>{{ $person->birth_year ?? '—' }}</td><td><x-status :value="$person->person_status"/></td><td>
@if($person->person_status==='active')
@if($household->camp->status==='active')<details><summary>تعديل</summary><form class="form-grid" method="post" action="{{ route('persons.update',[$household,$person]) }}">@csrf @method('PUT') <x-person-fields :person="$person"/></form></details>@endif
@if(in_array($role,['admin','registration']))<details><summary>تعطيل</summary><form method="post" action="{{ route('persons.deactivate',[$household,$person]) }}">@csrf <x-field name="reason" label="سبب التعطيل" required :restore="false"/><button class="button danger small">تأكيد التعطيل</button></form></details>@endif
@endif
</td></tr>
@empty<tr><td colspan="4" class="empty">لا يوجد أفراد مسجلون.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$persons"/>
</section>
<section class="panel"><div class="section-title"><h2>سجل المساعدات</h2></div><div class="table-wrap"><table><thead><tr><th>الحملة</th><th>الفعالية</th><th>الوحدات</th><th>الإيصال</th><th>الحالة</th></tr></thead><tbody>
@forelse($records as $record)
<tr><td>{{ $record->event->allocation->campaign->title }}</td><td>{{ $record->event->event_date }}</td><td>{{ $record->units_received }}</td><td><code>{{ $record->status === 'not_received' ? '—' : $record->receipt_reference }}</code></td><td><x-status :value="$record->status"/></td></tr>
@empty<tr><td colspan="5" class="empty">لا توجد مساعدات في السجل.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$records"/></section>
@endsection

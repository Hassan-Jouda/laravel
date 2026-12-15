@extends('layout')
@section('office','1')
@section('title','تفاصيل المخيم')
@section('content')
<div class="heading"><div><a href="{{ route('camps') }}">المخيمات والأسر</a><h1>{{ $camp->name }}</h1><p>{{ $camp->area->name }} @if($camp->street) · {{ $camp->street }} @endif · <code>{{ $camp->camp_code }}</code></p></div>
<div class="actions"><x-status :value="$camp->status"/>@if($role==='admin')<a class="button ghost" href="{{ route('assignments',$camp) }}">تكليف المندوبين</a>@endif</div></div>
<div class="stats">@foreach([['الأسر المسجلة',$camp->households_count],['الأفراد المسجلون',$persons],['الأسر التقديرية',$camp->estimated_households],['الأفراد التقديريون',$camp->estimated_residents]] as [$label,$value])<div class="stat"><div class="stat-top">{{ $label }}</div><strong>{{ $value }}</strong></div>@endforeach</div>
@if(in_array($role,['admin','registration']))
<details class="panel"><summary>تحديث بيانات المخيم</summary><form class="form-grid" method="post" action="{{ route('camps.update',$camp) }}">@csrf @method('PUT')
<x-field name="name" label="اسم المخيم" :value="$camp->name" required/>
<x-gaza-address-fields :options="$addressOptions" :current-area="$camp->area" :street="$camp->street"/>
<x-field name="address_description" label="الحي أو أقرب معلم" :value="$camp->address_description" required maxlength="500"/>
<x-field name="status" label="الحالة" :value="$camp->status" :options="['active'=>'نشط','inactive'=>'غير نشط','closed'=>'مغلق']" required/>
<x-field name="estimated_households" label="الأسر التقديرية" type="number" min="0" :value="$camp->estimated_households" required/>
<x-field name="estimated_residents" label="الأفراد التقديريون" type="number" min="0" :value="$camp->estimated_residents" required/>
<button class="button">حفظ بيانات المخيم</button></form></details>
@endif
@if($camp->status === 'active')
<details class="panel" @if($errors->hasAny(['reference_name','shelter_code','declared_size'])) open @endif><summary>إضافة أسرة</summary>
<form class="form-grid" method="post" action="{{ route('households.create',$camp) }}">@csrf
<x-field name="reference_name" label="الاسم المرجعي للأسرة" required maxlength="150"/>
<x-field name="shelter_code" label="رمز المأوى الداخلي" required maxlength="40"/>
<x-field name="declared_size" label="العدد المصرّح به" type="number" min="1" max="100" required/>
<button class="button">تسجيل الأسرة</button></form></details>
@endif
<section class="panel"><div class="section-title"><h2>أسر المخيم</h2><span class="muted">{{ $items->total() }} نتيجة</span></div>
<form class="filters" method="get">
<x-field name="code" label="بحث برمز الأسرة" dir="ltr" maxlength="40" placeholder="HH-…" :value="request()->string('code')->toString()" :restore="false"/>
<x-field name="verification" label="حالة التحقق" :options="['verified'=>'متحقق','unverified'=>'لم تُراجع','needs_review'=>'بحاجة للتحقق']" :value="request()->string('verification')->toString()" placeholder="كل الحالات"/>
<button class="button">بحث</button>
<a class="button ghost" href="{{ route('camps.show',$camp) }}">مسح الفلاتر</a>
</form>
<div class="table-wrap"><table><thead><tr><th>رمز الأسرة</th><th>الاسم المرجعي</th><th>العدد المصرّح به</th><th>الأفراد المسجلون</th><th>التحقق</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a class="code" href="{{ route('households.show',$item) }}">{{ $item->household_code }}</a></td><td>{{ $item->reference_name }}</td><td>{{ $item->declared_size }}</td><td>{{ $item->persons_count }}</td><td><x-status :value="$item->verification_status"/></td></tr>
@empty<tr><td colspan="5" class="empty">لا توجد أسر مطابقة.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

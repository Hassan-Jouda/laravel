@extends('layout')
@section('office','1')
@section('title','حملات المساعدات')
@section('content')
<div class="heading"><div><h1>حملات المساعدات</h1><p>عرّف أنواع المساعدات وخطّط الحملات والتخصيصات.</p></div></div>
<details class="panel"><summary>إضافة نوع مساعدة</summary><form method="post" class="form-grid" action="{{ route('aid-types.create') }}">@csrf
<x-field name="code" label="رمز النوع" required maxlength="30" dir="ltr" placeholder="FOOD"/>
<x-field name="name" label="اسم النوع" required maxlength="140"/>
<x-field name="unit" label="وحدة القياس" required maxlength="40"/>
<button class="button">حفظ النوع</button></form></details>
<details class="panel"><summary>إنشاء حملة</summary><form method="post" class="form-grid" action="{{ route('campaigns.create') }}">@csrf
<x-field name="title" label="اسم الحملة" required maxlength="200"/>
<x-field name="aid_type_id" label="نوع المساعدة" :options="$types" required/>
<x-field name="planned_start" label="بداية الحملة" type="date" required/>
<x-field name="planned_end" label="نهاية الحملة" type="date" required/>
<x-field name="unit_budget" label="إجمالي الوحدات المتاحة" type="number" min="1" required/>
<div class="span-all"><x-field name="eligibility_notes" label="معايير الاستحقاق" type="textarea" required maxlength="1500"/></div>
<button class="button">إنشاء الحملة</button></form></details>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>الحملة</th><th>نوع المساعدة</th><th>الفترة</th><th>الوحدات</th><th>المخيمات</th><th>الحالة</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a href="{{ route('campaigns.show',$item) }}">{{ $item->title }}</a></td><td>{{ $item->aidType->name }}</td><td>{{ $item->planned_start }} — {{ $item->planned_end }}</td><td>{{ $item->unit_budget }}</td><td>{{ $item->allocations_count }}</td><td><x-status :value="$item->status"/></td></tr>
@empty<tr><td colspan="6" class="empty">لا توجد حملات بعد.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

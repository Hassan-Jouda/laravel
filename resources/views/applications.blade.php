@extends('layout')
@section('office','1')
@section('title','طلبات التسجيل')
@section('content')
<div class="heading"><div><h1>طلبات التسجيل</h1><p>راجع طلبات المخيمات وتحقق من البيانات قبل الاعتماد.</p></div></div>
<section class="panel">
<form class="filters" method="get"><x-field name="status" label="الحالة" :value="request('status')" :options="['pending'=>'قيد المراجعة','under_review'=>'تحت التدقيق','needs_info'=>'بانتظار الاستكمال','approved'=>'معتمد','rejected'=>'مرفوض']" placeholder="كل الحالات"/><button class="button ghost">تصفية</button></form>
<div class="table-wrap"><table><thead><tr><th>المخيم</th><th>المنطقة</th><th>الأسر التقديرية</th><th>تاريخ الطلب</th><th>الحالة</th><th>المراجعة</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td>{{ $item->camp_name }}</td><td>{{ $item->area->name }}</td><td>{{ $item->estimated_households }}</td><td>{{ $item->created_at->format('Y-m-d') }}</td><td><x-status :value="$item->status"/></td><td><a href="{{ route('applications.show',$item) }}">فتح الطلب ←</a></td></tr>
@empty<tr><td colspan="6" class="empty">لا توجد طلبات بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/>
</section>
@endsection

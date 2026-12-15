@extends('layout')
@section('office','1')
@section('title','سجل التدقيق')
@section('content')
<div class="heading"><div><h1>سجل التدقيق</h1><p>تتبّع عمليات الدخول والاعتماد وتغييرات الصلاحيات والتوزيع.</p></div></div>
<section class="panel"><form method="get" class="filters"><x-field name="target_type" label="نوع السجل" :value="request('target_type')" :options="['user'=>'حساب','application'=>'طلب','camp'=>'مخيم','assignment'=>'تكليف','household'=>'أسرة','person'=>'فرد','campaign'=>'حملة','allocation'=>'تخصيص','event'=>'فعالية','distribution_record'=>'إيصال','complaint'=>'شكوى','report'=>'تقرير']" placeholder="كل الأنواع"/><button class="button ghost">تصفية</button></form>
<div class="table-wrap"><table><thead><tr><th>الوقت</th><th>المنفّذ</th><th>الإجراء</th><th>السجل</th></tr></thead><tbody>
@forelse($items as $item)<tr><td><bdi>{{ $item->occurred_at }}</bdi></td><td>{{ $item->actor?->full_name ?? 'غير مسجّل' }}</td><td><code>{{ $item->action }}</code></td><td><code>{{ $item->target_type }} #{{ $item->target_id ?? '—' }}</code></td></tr>
@empty<tr><td colspan="4" class="empty">لا توجد عمليات بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

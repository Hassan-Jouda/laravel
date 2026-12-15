@extends('layout')
@section('office','1')
@section('title','قائمة التوزيع')
@section('content')
<div class="heading"><div><a href="{{ route('distribution') }}">فعاليات التوزيع</a><h1>{{ $allocation->campaign->title }}</h1><p>{{ $allocation->camp->name }} · {{ $event->event_date }}</p></div><x-status :value="$event->status"/></div>
@if($total)
<section class="panel">
    <div class="section-title"><h2>تقدّم التسليم في الفعالية</h2><strong>{{ $progress }}%</strong></div>
    <progress max="{{ $total }}" value="{{ $delivered }}" aria-label="تقدّم التسليم"></progress>
    <div class="delivery-summary">
        <span>إجمالي الأسر <strong>{{ $total }}</strong></span>
        <span>استلمت <strong>{{ $delivered }}</strong></span>
        <span>بانتظار الاستلام <strong>{{ $counts->get('not_received', 0) }}</strong></span>
        <span>إيصالات ملغاة <strong>{{ $counts->get('cancelled', 0) }}</strong></span>
    </div>
</section>
@endif
<section class="panel"><div class="info-grid"><div><small>وحدات لكل أسرة</small>{{ $allocation->units_per_household }} {{ $allocation->campaign->aidType->unit }}</div><div><small>وحدات متبقية من تخصيص المخيم</small>{{ $allocation->planned_units - $used }}</div></div>
@if($role==='admin' && in_array($event->status,['scheduled','ongoing']))
<form class="filters" style="margin:15px 0 0" method="post" action="{{ route('events.state',$event) }}">@csrf
@if($event->status==='scheduled')
<div class="span-all" style="width:100%"><x-field name="eligible_codes" label="رموز الأسر المؤهلة (اختياري)" type="textarea" maxlength="16000" placeholder="افصل الرموز بمسافة أو سطر. اترك الحقل فارغًا لإدراج كل الأسر المتحقق منها."/></div>
<label class="check"><input type="checkbox" name="confirmed" value="1"> راجعت معايير الحملة وأعتمد قائمة الأسر لهذه الفعالية.</label>
<button class="button" name="status" value="ongoing">فتح الفعالية</button><button class="button ghost" name="status" value="cancelled">إلغاء الفعالية</button>
@else
<button class="button ghost" name="status" value="completed">إنهاء الفعالية</button>
@endif
</form>
@endif</section>
<section class="panel"><div class="section-title"><h2>الأسر في قائمة الاستلام</h2></div>
<form class="filters" method="get"><x-field name="code" label="بحث برمز الأسرة" dir="ltr" maxlength="40" placeholder="HH-…" :value="request()->string('code')->toString()" :restore="false"/><x-field name="status" label="الاستلام" :options="['delivered'=>'تم التسليم','not_received'=>'لم يستلم','cancelled'=>'ملغى']" :value="request('status')" placeholder="كل الحالات"/><button class="button ghost">تصفية</button><a class="button ghost" href="{{ route('distribution.show',$event) }}">مسح الفلاتر</a></form>
<div class="table-wrap"><table><thead><tr><th>رمز الأسرة</th><th>الاسم المرجعي</th><th>الوحدات</th><th>الحالة</th><th>الإيصال أو الإجراء</th></tr></thead><tbody>
@forelse($items as $record)
<tr><td><code>{{ $record->household?->household_code ?? '—' }}</code></td><td>{{ $record->household?->reference_name ?? '—' }}</td><td>{{ $record->status==='not_received' ? $allocation->units_per_household : $record->units_received }}</td><td><x-status :value="$record->status"/></td><td>
@if($record->status === 'delivered')
<a href="{{ route('records.receipt',[$event,$record]) }}">عرض الإيصال</a><br>
@endif
@if($record->status !== 'not_received')<code>{{ $record->receipt_reference }}</code>@endif
@if($record->status==='not_received' && $role==='distribution' && $event->status==='ongoing')
<form method="post" action="{{ route('records.deliver',[$event,$record]) }}">@csrf<button class="button small">تأكيد الاستلام</button></form>
@elseif($record->status==='delivered' && $role==='admin')
<details><summary>إلغاء الإيصال</summary><form method="post" action="{{ route('records.cancel',[$event,$record]) }}">@csrf
<x-field name="reason" label="سبب التسوية" required maxlength="500" :restore="false"/><button class="button danger small">تأكيد الإلغاء</button></form></details>
@elseif($record->status==='not_received') —
@endif
</td></tr>
@empty<tr><td colspan="5" class="empty">لا توجد أسر في القائمة بهذا الاختيار.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

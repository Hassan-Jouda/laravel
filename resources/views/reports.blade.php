@extends('layout')
@section('office','1')
@section('title','تقارير التغطية')
@section('content')
<div class="heading"><div><h1>تقارير التغطية</h1><p>إحصاءات مجمّعة للمخيمات والأسر والوصول إلى المساعدات.</p></div></div>
<section class="panel"><form method="get" class="filters">
<x-field name="area_id" label="المنطقة" :value="request('area_id')" :options="$areas" placeholder="كل المناطق"/>
<x-field name="campaign_id" label="الحملة" :value="request('campaign_id')" :options="$campaigns" placeholder="كل الحملات"/>
<button class="button ghost">تطبيق</button><button class="button" name="format" value="csv">تنزيل CSV</button></form>
<p class="notice">{{ $campaign ? 'التغطية: الأسر التي استلمت ضمن الحملة ÷ الأسر المدرجة في قوائم فعالياتها.' : 'التغطية: الأسر المتحقق منها التي استلمت مرة على الأقل ÷ جميع الأسر المتحقق منها حاليًا.' }}</p>
<div class="table-wrap"><table><thead><tr><th>المخيم</th><th>أسر تقديرية</th><th>أفراد تقديريون</th><th>أسر مسجلة</th><th>أفراد مسجلون</th><th>مؤهلة</th><th>استلمت</th><th>التغطية</th></tr></thead><tbody>
@forelse($items as $item)
@php([$people,$eligible,$received,$coverage] = $stats[$item->id])
<tr><td>{{ $item->name }}</td><td>{{ $item->estimated_households }}</td><td>{{ $item->estimated_residents }}</td><td>{{ $item->households_count }}</td><td>{{ $people }}</td><td>{{ $eligible }}</td><td>{{ $received }}</td><td>{{ $coverage === null ? '—' : $coverage.'%' }}</td></tr>
@empty<tr><td colspan="8" class="empty">لا توجد نتائج.</td></tr>@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

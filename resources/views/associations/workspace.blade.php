@extends('layout')
@section('office','1')
@section('title','سجل المخيمات المشترك')
@section('content')
<div class="heading"><div>
    @if(auth()->user()->association)<p>{{ auth()->user()->association->name }}</p>@endif
    <h1>سجل المخيمات المشترك</h1>
    <p>ابحث عن مخيم لعرض المساعدات التي استلمها وتواريخ التسليم.</p>
</div></div>
<section class="panel">
    <form method="get" class="filters">
        <x-field name="q" label="اسم المخيم أو رمزه" :value="request()->query('q')" maxlength="120"/>
        <button class="button">بحث</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>المخيم</th><th>المدينة أو التجمع</th><th>الحالة</th><th>المساعدات</th></tr></thead>
        <tbody>
        @forelse($items as $camp)
            <tr><td><strong>{{ $camp->name }}</strong><br><code>{{ $camp->camp_code }}</code></td>
                <td>{{ $camp->area->name }}</td><td><x-status :value="$camp->status"/></td>
                <td><a class="button ghost small" href="{{ route('association.camp', $camp) }}">عرض السجل</a></td></tr>
        @empty
            <tr><td colspan="4">لم نجد مخيمات مطابقة.</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$items"/>
</section>
@endsection

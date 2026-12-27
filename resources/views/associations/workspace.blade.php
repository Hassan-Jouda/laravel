@extends('layout')
@section('office','1')
@section('title',__('سجل المخيمات المشترك'))
@section('content')
<div class="heading"><div>
    @if(auth()->user()->association)<p>{{ auth()->user()->association->name }}</p>@endif
    <h1>{{ __('سجل المخيمات المشترك') }}</h1>
    <p>{{ __('ابحث عن مخيم لعرض المساعدات التي استلمها وتواريخ التسليم.') }}</p>
</div></div>
<p><a class="button ghost" href="{{ route('community.campaigns') }}">{{ __('إعلانات حملات الجمعيات') }}</a></p>
<section class="panel">
    <form method="get" class="filters">
        <x-field name="q" :label="__('اسم المخيم أو رمزه')" :value="request()->query('q')" maxlength="120"/>
        <button class="button">{{ __('بحث') }}</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('المخيم') }}</th><th>{{ __('المدينة أو التجمع') }}</th><th>{{ __('الحالة') }}</th><th>{{ __('المساعدات') }}</th></tr></thead>
        <tbody>
        @forelse($items as $camp)
            <tr><td><strong>{{ $camp->name }}</strong><br><code>{{ $camp->camp_code }}</code></td>
                <td>{{ \App\Support\Locale::place($camp->area->name) }}</td><td><x-status :value="$camp->status"/></td>
                <td><a class="button ghost small" href="{{ route('association.camp', $camp) }}">{{ __('عرض السجل') }}</a></td></tr>
        @empty
            <tr><td colspan="4">{{ __('لم نجد مخيمات مطابقة.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$items"/>
</section>
@endsection

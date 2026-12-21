@extends('layout')
@section('office','1')
@section('title', $urgent ? __('الاحتياجات العاجلة') : __('نتائج البحث'))
@section('content')
<div class="heading"><div>
    <h1>{{ $urgent ? __('الاحتياجات العاجلة') : __('نتائج البحث في الأسر') }}</h1>
    <p>{{ $urgent ? __('افتح ملف الأسرة لتحديث الاحتياج بعد المتابعة.') : __('البحث بالاسم الكامل لرب الأسرة أو الاسم المرجعي، أو رقم الهوية الكامل إن سُجّل، أو جزء من رمز الأسرة.') }}</p>
</div></div>
<section class="panel">
    @if($urgent)
        <form class="filters" method="get">
            <x-field name="need" :label="__('نوع الاحتياج')" :value="request('need')" :options="['medical'=>__('طبّي'),'shelter'=>__('مأوى')]" :placeholder="__('كل الاحتياجات')"/>
            <x-field name="camp_id" :label="__('المخيم')" :value="request('camp_id')" :options="$campFilters" :placeholder="__('كل المخيمات')"/>
            <button class="button">{{ __('تطبيق') }}</button>
            <a href="{{ route('urgent') }}" class="button ghost">{{ __('مسح الفلاتر') }}</a>
        </form>
        <p class="muted">{{ $items->total() }} {{ __('أسرة') }}</p>
    @elseif($items->count() > 50)
        <p class="notice">{{ __('نعرض أول ٥٠ نتيجة. اختر مخيمًا أو أدخل رمزًا أدق.') }}</p>
    @endif
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('الأسرة') }}</th><th>{{ __('المخيم') }}</th><th>{{ __('التحقق') }}</th><th>{{ __('الاحتياج') }}</th><th>{{ __('الإجراء') }}</th></tr></thead>
        <tbody>
        @forelse($items as $item)
            @break($loop->iteration > 50)
            <tr><td>{{ $item->reference_name }}<br><code>{{ $item->household_code }}</code></td>
                <td>{{ $item->camp->name }}</td><td><x-status :value="$item->verification_status"/></td>
                <td>@if($item->urgent_need)<x-status :value="$item->urgent_need"/>@else — @endif</td>
                <td><a class="button ghost small" href="{{ route('households.show',$item) }}">{{ __('تفاصيل الأسرة') }}</a></td></tr>
        @empty<tr><td class="empty" colspan="5">{{ __('لا توجد أسر مطابقة ضمن المخيمات المتاحة لك.') }}</td></tr>@endforelse
        </tbody>
    </table></div>
    @if($urgent)<x-pager :items="$items"/>@endif
</section>
@endsection

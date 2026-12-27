@extends('layout')
@section('office','1')
@section('title',__('سجل مساعدات المخيم'))
@section('content')
<div class="heading"><div><a href="{{ route('association.workspace') }}">{{ __('المخيمات المشتركة') }}</a>
    <h1>{{ $camp->name }}</h1><p>{{ \App\Support\Locale::place($camp->area->name) }} · <code>{{ $camp->camp_code }}</code></p></div>
    <x-status :value="$camp->status"/>
</div>
<p><a class="button ghost" href="{{ route('community.campaigns', ['camp' => $camp->id]) }}">{{ __('إعلانات حملات الجمعيات') }}</a></p>
@if($role === 'association_manager' && $camp->status === 'active')
    <details class="panel" @if($errors->hasAny(['title','scheduled_on'])) open @endif>
        <summary>{{ __('إعلان حملة للمخيم') }}</summary>
        <p>{{ __('سيظهر اسم جمعيتك والمخيم وموعد الحملة للجميع. اكتب عنوانًا عامًا دون بيانات شخصية.') }}</p>
        <form method="post" action="{{ route('association.announcements.store', $camp) }}" class="form-grid">
            @csrf
            <input type="hidden" name="submission_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            <x-field name="title" :label="__('عنوان الحملة')" maxlength="120" required/>
            <x-field name="scheduled_on" type="date" :label="__('الموعد المعلن')" :min="now('Asia/Gaza')->toDateString()" required/>
            <button class="button">{{ __('نشر الإعلان') }}</button>
        </form>
    </details>
    <details class="panel" @if($errors->hasAny(['aid_name','quantity','unit','delivered_at','details','households_reached'])) open @endif>
        <summary>{{ __('تسجيل مساعدة تم تسليمها') }}</summary>
        <p class="muted">{{ __('هذا السجل يظهر للجمعيات المعتمدة. اكتب تفاصيل المساعدة العامة فقط، دون أسماء أسر أو هواتف أو أرقام هوية.') }}</p>
        <form data-confirm-save method="post" action="{{ route('association.deliveries.store', $camp) }}" class="form-grid">
            @csrf
            <input type="hidden" name="submission_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            <x-field name="aid_name" :label="__('نوع المساعدة')" maxlength="140" required/>
            <x-field name="quantity" :label="__('الكمية المسلّمة')" type="number" min="1" max="100000000" required/>
            <x-field name="unit" :label="__('الوحدة')" maxlength="40" :placeholder="__('مثال سلة أو طرد')" required/>
            <x-field name="households_reached" :label="__('عدد الأسر المستفيدة (اختياري)')" type="number" min="1" max="1000000"/>
            <x-field name="delivered_at" :label="__('تاريخ ووقت التسليم بتوقيت غزة')" type="datetime-local" required/>
            <div class="span-all"><x-field name="details" :label="__('تفاصيل عامة')" type="textarea" maxlength="500"/></div>
            <button class="button">{{ __('حفظ المساعدة') }}</button>
        </form>
    </details>
@endif
<section class="panel">
    <div class="section-title">
        <div><h2>{{ __('المساعدات المسلّمة') }}</h2><p>{{ __('التواريخ بتوقيت غزة. تُعرض فعالية سند بتاريخ أول تسليم مؤكّد فيها.') }}</p></div>
        <span class="muted">{{ number_format($history->total()) }} {{ __('نتيجة') }}</span>
    </div>
    <form class="filters" method="get">
        <x-field name="aid" :label="__('نوع المساعدة')" maxlength="140" :value="$filters['aid'] ?? null" :restore="false"/>
        <x-field name="source" :label="__('مصدر السجل')" :value="$filters['source'] ?? null" :restore="false" :options="['sanad'=>__('فعاليات سند'),'associations'=>__('الجمعيات')]" :placeholder="__('كل المصادر')"/>
        <x-field name="from" type="date" :label="__('من تاريخ')" :value="$filters['from'] ?? null" :restore="false"/>
        <x-field name="to" type="date" :label="__('إلى تاريخ')" :value="$filters['to'] ?? null" :restore="false"/>
        <button class="button">{{ __('تصفية') }}</button>
        <a class="button ghost" href="{{ route('association.camp', $camp) }}">{{ __('مسح الفلاتر') }}</a>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('المساعدة والجهة') }}</th><th>{{ __('تاريخ التسليم بتوقيت غزة') }}</th><th>{{ __('الكمية') }}</th><th>{{ __('عدد الأسر') }}</th><th>{{ __('التفاصيل') }}</th></tr></thead>
        <tbody>
        @forelse($history as $entry)
            <tr>
                <td><strong>{{ $entry->aid_name }}</strong><br>{{ $entry->association_name ?? __('توزيع عبر سند المخيمات') }}</td>
                <td><bdi>{{ strlen($entry->delivered_at) > 10 ? \Carbon\CarbonImmutable::parse($entry->delivered_at, 'UTC')->tz('Asia/Gaza')->format('Y-m-d H:i') : $entry->delivered_at }}</bdi></td>
                <td>{{ $entry->quantity }} {{ $entry->unit }}</td>
                <td>{{ $entry->households_reached ?? '—' }}</td>
                <td class="aid-details">{{ $entry->details ?? '—' }}
                    @if(!$entry->pledge_id && $role === 'association_manager' && (int) $entry->association_id === auth()->user()->association_id)
                        <details>
                            <summary>{{ __('إلغاء السجل') }}</summary>
                            <form method="post" action="{{ route('association.deliveries.cancel', [$camp, $entry->id]) }}">
                                @csrf @method('DELETE')
                                <p>{{ __('سيختفي هذا التسليم من سجل جميع الجمعيات.') }}</p>
                                <button class="button danger small">{{ __('تأكيد الإلغاء') }}</button>
                            </form>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">{{ array_filter($filters) ? __('لا توجد مساعدات تطابق هذه الفلاتر.') : __('لا توجد مساعدات مسلّمة مسجلة لهذا المخيم بعد.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$history"/>
</section>
@endsection

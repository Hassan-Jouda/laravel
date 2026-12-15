@extends('layout')
@section('office','1')
@section('title','سجل مساعدات المخيم')
@section('content')
<div class="heading"><div><a href="{{ route('association.workspace') }}">المخيمات المشتركة</a>
    <h1>{{ $camp->name }}</h1><p>{{ $camp->area->name }} · <code>{{ $camp->camp_code }}</code></p></div>
    <x-status :value="$camp->status"/>
</div>
@if($role === 'association_manager' && $camp->status === 'active')
    <details class="panel" @if($errors->hasAny(['aid_name','quantity','unit','delivered_at','details','households_reached'])) open @endif>
        <summary>تسجيل مساعدة تم تسليمها</summary>
        <p class="muted">هذا السجل يظهر للجمعيات المعتمدة. اكتب تفاصيل المساعدة العامة فقط، دون أسماء أسر أو هواتف أو أرقام هوية.</p>
        <form method="post" action="{{ route('association.deliveries.store', $camp) }}" class="form-grid">
            @csrf
            <x-field name="aid_name" label="نوع المساعدة" maxlength="140" required/>
            <x-field name="quantity" label="الكمية المسلّمة" type="number" min="1" max="100000000" required/>
            <x-field name="unit" label="الوحدة" maxlength="40" placeholder="مثال سلة أو طرد" required/>
            <x-field name="households_reached" label="عدد الأسر المستفيدة (اختياري)" type="number" min="1" max="1000000"/>
            <x-field name="delivered_at" label="تاريخ ووقت التسليم بتوقيت غزة" type="datetime-local" required/>
            <div class="span-all"><x-field name="details" label="تفاصيل عامة" type="textarea" maxlength="500"/></div>
            <button class="button">حفظ المساعدة</button>
        </form>
    </details>
@endif
<section class="panel">
    <h2>المساعدات المسلّمة</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>المساعدة والجهة</th><th>تاريخ التسليم بتوقيت غزة</th><th>الكمية</th><th>عدد الأسر</th><th>التفاصيل</th></tr></thead>
        <tbody>
        @forelse($history as $entry)
            <tr>
                <td><strong>{{ $entry->aid_name }}</strong><br>{{ $entry->association_name ?? 'توزيع عبر سند المخيمات' }}</td>
                <td><bdi>{{ strlen($entry->delivered_at) > 10 ? \Carbon\CarbonImmutable::parse($entry->delivered_at, 'UTC')->tz('Asia/Gaza')->format('Y-m-d H:i') : $entry->delivered_at }}</bdi></td>
                <td>{{ $entry->quantity }} {{ $entry->unit }}</td>
                <td>{{ $entry->households_reached ?? '—' }}</td>
                <td>{{ $entry->details ?? '—' }}
                    @if($role === 'association_manager' && (int) $entry->association_id === auth()->user()->association_id)
                        <form method="post" action="{{ route('association.deliveries.cancel', [$camp, $entry->id]) }}">
                            @csrf @method('DELETE')
                            <button class="button ghost small">إلغاء السجل</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">لا توجد مساعدات مسلّمة مسجلة لهذا المخيم بعد.</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :items="$history"/>
</section>
@endsection

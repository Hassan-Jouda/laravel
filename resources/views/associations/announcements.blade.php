@extends('layout')
@section('title', __('إعلانات حملات الجمعيات'))
@section('content')
<section class="heading"><div>
    <h1>{{ __('إعلانات حملات الجمعيات') }}</h1>
    <p>{{ __('المواعيد حسب توقيت غزة. الإعلان يوضح خطة الجمعية، ويُسجّل التسليم الفعلي في سجل المخيم.') }}</p>
    @if(request()->filled('camp'))<a href="{{ route('community.campaigns') }}">{{ __('عرض جميع المخيمات') }}</a>@endif
</div></section>
<section class="panel"><div class="table-wrap"><table>
<thead><tr><th>{{ __('الحملة') }}</th><th>{{ __('الجمعية') }}</th><th>{{ __('المخيم') }}</th><th>{{ __('الموعد المعلن') }}</th><th>{{ __('الحالة') }}</th></tr></thead>
<tbody>
@forelse($items as $item)
    <tr><td><a href="{{ route('community.progress',$item->id) }}"><strong>{{ $item->title }}</strong></a></td><td>{{ $item->organizer }}</td><td>{{ $item->camp }}</td>
        <td><bdi>{{ $item->scheduled_on }}</bdi></td><td>{{ $item->cancelled_at ? __('ملغاة') : ($item->scheduled_on < now('Asia/Gaza')->toDateString() ? __('مضى الموعد المعلن') : __('معلنة')) }}
        @if(!$item->cancelled_at && auth()->user()?->association_id == $item->association_id && auth()->user()?->role?->code === 'association_manager')
            <details><summary>{{ __('إلغاء الإعلان') }}</summary>
            <form method="post" action="{{ route('association.announcements.withdraw', $item->id) }}">@csrf @method('DELETE')
            <button class="button danger small">{{ __('تأكيد الإلغاء') }}</button></form></details>
        @endif</td></tr>
@empty
    <tr><td colspan="5" class="empty">{{ __('لا توجد إعلانات حملات حتى الآن.') }}</td></tr>
@endforelse
</tbody></table></div><x-pager :items="$items"/></section>
@endsection

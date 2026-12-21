@props(['role','choices','organizations','current','shared'])
@php
    $delivery = $role === 'distribution';
    $index = $shared ? 'association.workspace' : ($delivery ? 'distribution' : 'camps');
@endphp
<div class="workspace-tools">
    <select aria-label="{{ __('التبديل بين المخيمات والجمعيات') }}" data-switch-camp>
        @if($role === 'admin')
            <optgroup label="{{ __('الجمعيات') }}">
                <option value="{{ route('admin.associations') }}" @selected(request()->routeIs('admin.associations') && !request()->filled('association_id'))>{{ __('كل الجمعيات') }}</option>
                @foreach($organizations as $id => $name)
                    <option value="{{ route('admin.associations',['association_id'=>$id]) }}" @selected(request()->routeIs('admin.associations') && request()->integer('association_id') === $id)>{{ $name }}</option>
                @endforeach
            </optgroup>
        @endif
        <optgroup label="{{ __('المخيمات') }}">
        <option value="{{ route($index) }}" @selected(!$current && !request()->routeIs('admin.associations'))>{{ auth()->user()->association?->name ?? __('كل المخيمات') }}</option>
        @foreach($choices as $key => $label)
            <option @selected($current == $key) value="{{ $delivery ? route('distribution',['camp_id'=>$key]) : route($shared ? 'association.camp' : 'camps.show', $key) }}">{{ $label }}</option>
        @endforeach
        </optgroup>
    </select>
    @if(!$shared && !$delivery)
        <form class="quick-search" method="post" action="{{ route('registry.search') }}" autocomplete="off">
            @csrf
            @if($current)<input type="hidden" name="camp_id" value="{{ $current }}">@endif
            <input name="lookup" type="search" placeholder="{{ __('رقم الهوية أو اسم رب الأسرة') }}" aria-label="{{ __('بحث برقم الهوية أو اسم رب الأسرة أو رمز الأسرة') }}" maxlength="150" minlength="2" required>
            <button class="icon-button" aria-label="{{ __('بحث') }}"><x-icon name="search"/></button>
        </form>
    @elseif($shared)
        <form class="quick-search" method="get" action="{{ route('association.workspace') }}">
            <input name="q" type="search" maxlength="120" placeholder="{{ __('اسم المخيم أو رمزه') }}" aria-label="{{ __('بحث في المخيمات') }}">
            <button class="icon-button" aria-label="{{ __('بحث') }}"><x-icon name="search"/></button>
        </form>
    @endif
</div>

@props(['name','label','type'=>'text','value'=>null,'options'=>null,'required'=>false,'placeholder'=>null,'restore'=>true])
@php($current = $restore ? old($name, $value) : $value)
<label @class(['field','field-invalid'=>$errors->has($name)])>
    <span>{{ $label }} @if($required)<b aria-hidden="true">*</b>@endif</span>
    @if($options !== null)
        @if($name === 'urgent_need' || $name === 'role_id')
            @php($options = collect($options)->map(fn($label) => __($label)))
        @elseif($name === 'area_id')
            @php($options = collect($options)->map(fn($label) => \App\Support\Locale::place($label)))
        @endif
        <select name="{{ $name }}" @required($required) {{ $attributes }}>
            <option value="">{{ $placeholder ?: __('اختر من القائمة') }}</option>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected($current !== null && (string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" @required($required) placeholder="{{ $placeholder }}" {{ $attributes }}>{{ $current }}</textarea>
    @else
        <input name="{{ $name }}" type="{{ $type }}" @required($required) value="{{ $type === 'password' ? '' : $current }}" placeholder="{{ $placeholder }}" {{ $attributes }}>
    @endif
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
</label>

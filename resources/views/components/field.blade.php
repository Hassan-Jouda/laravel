@props(['name','label','type'=>'text','value'=>null,'options'=>null,'required'=>false,'placeholder'=>null,'restore'=>true])
@php($current = $restore ? old($name, $value) : $value)
<label class="field">
    <span>{{ $label }} @if($required)<b aria-hidden="true">*</b>@endif</span>
    @if($options !== null)
        <select name="{{ $name }}" @required($required) {{ $attributes }}>
            <option value="">{{ $placeholder ?: 'اختر من القائمة' }}</option>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected($current !== null && (string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" @required($required) placeholder="{{ $placeholder }}" {{ $attributes }}>{{ $current }}</textarea>
    @else
        <input name="{{ $name }}" type="{{ $type }}" @required($required) value="{{ $type === 'password' ? '' : $current }}" placeholder="{{ $placeholder }}" {{ $attributes }}>
    @endif
</label>

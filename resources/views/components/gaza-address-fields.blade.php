@props(['options', 'currentArea' => null, 'street' => null])

@php($selected = (string) old('area_id', $currentArea?->id))
<label @class(['field','field-invalid'=>$errors->has('area_id')])>
    <span>{{ __('المدينة أو التجمع') }} <b aria-hidden="true">*</b></span>
    <select name="area_id" data-gaza-locality required>
        <option value="">{{ __('اختر المدينة أو التجمع') }}</option>
        @foreach($options as $region => $localities)
            <optgroup label="{{ __($region) }}">
                @foreach($localities as $id => $locality)
                    <option value="{{ $id }}" data-streets="{{ json_encode(array_map(fn($street) => __($street), $locality['streets']), JSON_UNESCAPED_UNICODE) }}"
                        @selected($selected === (string) $id)>{{ __($locality['name']) }}</option>
                @endforeach
            </optgroup>
        @endforeach
        @if($currentArea && !collect($options)->contains(fn ($localities) => isset($localities[$currentArea->id])))
            <optgroup label="{{ __('العنوان المسجّل سابقًا') }}">
                <option value="{{ $currentArea->id }}" @selected($selected === (string) $currentArea->id)>{{ $currentArea->name }}</option>
            </optgroup>
        @endif
    </select>
    @error('area_id')<span class="field-error">{{ $message }}</span>@enderror
</label>
<x-field name="street" :label="__('الشارع الرئيسي (اختياري)')" :value="$street" maxlength="150"
    list="gaza-street-suggestions" :placeholder="__('اختر من الاقتراحات أو اكتب اسم الشارع')"/>
<datalist id="gaza-street-suggestions"></datalist>

@props(['options', 'currentArea' => null, 'street' => null])

@php($selected = (string) old('area_id', $currentArea?->id))
<label class="field">
    <span>المدينة أو التجمع <b aria-hidden="true">*</b></span>
    <select name="area_id" data-gaza-locality required>
        <option value="">اختر المدينة أو التجمع</option>
        @foreach($options as $region => $localities)
            <optgroup label="{{ $region }}">
                @foreach($localities as $id => $locality)
                    <option value="{{ $id }}" data-streets="{{ json_encode($locality['streets'], JSON_UNESCAPED_UNICODE) }}"
                        @selected($selected === (string) $id)>{{ $locality['name'] }}</option>
                @endforeach
            </optgroup>
        @endforeach
        @if($currentArea && !collect($options)->contains(fn ($localities) => isset($localities[$currentArea->id])))
            <optgroup label="العنوان المسجّل سابقًا">
                <option value="{{ $currentArea->id }}" @selected($selected === (string) $currentArea->id)>{{ $currentArea->name }}</option>
            </optgroup>
        @endif
    </select>
</label>
<x-field name="street" label="الشارع الرئيسي (اختياري)" :value="$street" maxlength="150"
    list="gaza-street-suggestions" placeholder="اختر من الاقتراحات أو اكتب اسم الشارع"/>
<datalist id="gaza-street-suggestions"></datalist>

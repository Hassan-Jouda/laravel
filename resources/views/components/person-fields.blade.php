@props(['person'=>null])
<x-field name="full_name" :label="__('اسم الفرد')" :value="$person?->full_name" :restore="!$person" required maxlength="150"/>
<x-field name="birth_year" :label="__('سنة الميلاد')" type="number" min="1900" :max="now()->year" :value="$person?->birth_year" :restore="!$person"/>
<x-field name="gender" :label="__('الجنس')" :options="['female'=>__('أنثى'),'male'=>__('ذكر'),'undisclosed'=>__('غير مصرح')]" :value="$person?->gender" :restore="!$person"/>
<x-field name="reason" :label="__('سبب التسجيل أو التعديل')" :restore="!$person" required maxlength="500"/>
<label class="check span-all"><input type="checkbox" name="is_household_head" value="1" @checked($person?->is_household_head ?? old('is_household_head'))> {{ __('ممثل الأسرة') }}</label>
<button class="button">{{ __('حفظ بيانات الفرد') }}</button>

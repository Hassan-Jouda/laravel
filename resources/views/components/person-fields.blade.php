@props(['person'=>null])
<x-field name="full_name" label="اسم الفرد" :value="$person?->full_name" :restore="!$person" required maxlength="150"/>
<x-field name="birth_year" label="سنة الميلاد" type="number" min="1900" :max="now()->year" :value="$person?->birth_year" :restore="!$person"/>
<x-field name="gender" label="الجنس" :options="['female'=>'أنثى','male'=>'ذكر','undisclosed'=>'غير مصرح']" :value="$person?->gender" :restore="!$person"/>
<x-field name="reason" label="سبب التسجيل أو التعديل" :restore="!$person" required maxlength="500"/>
<label class="check span-all"><input type="checkbox" name="is_household_head" value="1" @checked($person?->is_household_head ?? old('is_household_head'))> ممثل الأسرة</label>
<button class="button">حفظ بيانات الفرد</button>

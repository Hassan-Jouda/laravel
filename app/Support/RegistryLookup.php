<?php

namespace App\Support;

final class RegistryLookup
{
    public static function name(string $value): string
    {
        $value = preg_replace('/[ـً-ٰٟ]/u', '', $value);
        $value = strtr($value, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي']);

        return Access::fingerprint('name|'.trim($value));
    }

    public static function digits(string $value): string
    {
        return strtr($value, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'), str_split('01234567890123456789')));
    }

    public static function identity(string $value): string
    {
        return Access::fingerprint('id|'.self::digits($value));
    }
}

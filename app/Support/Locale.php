<?php

namespace App\Support;

final class Locale
{
    public const SUPPORTED = ['ar', 'en'];

    public static function relations(): array
    {
        $roles = ['مندوب مفوض', 'متطوع', 'عضو لجنة المخيم', 'أخرى'];

        return array_combine($roles, array_map(fn ($role) => __($role), $roles));
    }

    public static function place(string $name): string
    {
        // Translate only predefined place names; preserve user-entered labels.
        return array_key_exists($name, array_merge(...array_values(config('gaza-addresses'))))
            ? __($name) : $name;
    }
}

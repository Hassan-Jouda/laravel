<?php

namespace App\Support;

enum LoginPortal: string
{
    case Association = 'association';
    case Representative = 'representative';

    public function roles(): array
    {
        return match ($this) {
            self::Association => ['admin', 'registration', 'distribution', 'association_manager', 'association_staff', 'support'],
            self::Representative => ['representative'],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Association => __('موظفو الجمعية'),
            self::Representative => __('مناديب المخيمات'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Association => __('لمديري الجمعيات وموظفيها والإدارة والدعم الفني.'),
            self::Representative => __('لإدارة الأسر في المخيمات المكلّف بها المندوب.'),
        };
    }
}

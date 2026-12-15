<?php

namespace App\Support;

enum LoginPortal: string
{
    case Association = 'association';
    case Representative = 'representative';

    public function roles(): array
    {
        return match ($this) {
            self::Association => ['admin', 'registration', 'distribution', 'association_manager', 'association_staff'],
            self::Representative => ['representative'],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Association => 'موظفو الجمعية',
            self::Representative => 'مناديب المخيمات',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Association => 'لمديري الجمعيات وموظفيها وفريق إدارة النظام.',
            self::Representative => 'لإدارة الأسر في المخيمات المكلّف بها المندوب.',
        };
    }
}

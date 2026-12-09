<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusSerapan: string
{
    case Aman = 'Aman';
    case Waspada = 'Waspada';
    case Overbudget = 'Overbudget';

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Aman => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
            self::Waspada => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/30',
            self::Overbudget => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
        };
    }
}
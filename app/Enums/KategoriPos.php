<?php

declare(strict_types=1);

namespace App\Enums;

enum KategoriPos: string
{
    case KebutuhanPokok = 'Kebutuhan Pokok';
    case Akademik = 'Akademik';
    case Penunjang = 'Penunjang';
    case GayaHidup = 'Gaya Hidup';

    public function prioritas(): int
    {
        return match ($this) {
            self::KebutuhanPokok => 1,
            self::Akademik => 2,
            self::Penunjang => 3,
            self::GayaHidup => 4,
        };
    }

    public function prefixKode(): string
    {
        return match ($this) {
            self::KebutuhanPokok => 'POK',
            self::Akademik => 'AKD',
            self::Penunjang => 'PNJ',
            self::GayaHidup => 'GYH',
        };
    }

    public function warnaGrafik(): string
    {
        return match ($this) {
            self::KebutuhanPokok => '#84cc16',
            self::Akademik => '#15803d',
            self::Penunjang => '#0d9488',
            self::GayaHidup => '#d97706',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
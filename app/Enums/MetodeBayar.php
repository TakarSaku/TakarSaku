<?php

declare(strict_types=1);

namespace App\Enums;

enum MetodeBayar: string
{
    case Tunai = 'Tunai';
    case Qris = 'QRIS';
    case TransferBank = 'Transfer Bank';
    case EWallet = 'E-Wallet';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
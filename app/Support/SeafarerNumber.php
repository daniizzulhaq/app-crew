<?php

namespace App\Support;

use App\Models\Applicant;
use App\Models\Crew;

/**
 * Nomor identitas pelaut (HPO-00001). Dibuat sekali saat pelamar diinput
 * (atau saat kru ditambah langsung) dan dibawa ke profil kru saat konversi.
 * Satu urutan dipakai bersama oleh pelamar dan kru agar nomor tidak bentrok.
 */
class SeafarerNumber
{
    public const PREFIX = 'HPO-';

    public const DIGITS = 5;

    public static function next(): string
    {
        $last = max(
            self::sequence(Crew::withTrashed()->where('crew_no', 'like', self::PREFIX.'%')->orderByDesc('crew_no')->value('crew_no')),
            self::sequence(Applicant::where('crew_no', 'like', self::PREFIX.'%')->orderByDesc('crew_no')->value('crew_no')),
        );

        return self::format($last + 1);
    }

    public static function format(int $sequence): string
    {
        return self::PREFIX.str_pad((string) $sequence, self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function sequence(?string $number): int
    {
        return $number ? (int) substr($number, strlen(self::PREFIX)) : 0;
    }
}

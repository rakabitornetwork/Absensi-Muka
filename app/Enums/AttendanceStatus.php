<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case DinasLuar = 'dinas_luar';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Cuti = 'cuti';
    case Alpha = 'alpha';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::DinasLuar => 'Dinas Luar',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Cuti => 'Cuti',
            self::Alpha => 'Alpha',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Hadir => 'bg-emerald-100 text-emerald-800',
            self::Terlambat => 'bg-amber-100 text-amber-800',
            self::DinasLuar => 'bg-sky-100 text-sky-800',
            self::Izin => 'bg-violet-100 text-violet-800',
            self::Sakit => 'bg-pink-100 text-pink-800',
            self::Cuti => 'bg-indigo-100 text-indigo-800',
            self::Alpha => 'bg-red-100 text-red-800',
        };
    }

    /**
     * Statuses that Admin Kepegawaian records by hand, backed by a letter.
     *
     * @return list<self>
     */
    public static function manualEntries(): array
    {
        return [self::DinasLuar, self::Izin, self::Sakit, self::Cuti];
    }
}

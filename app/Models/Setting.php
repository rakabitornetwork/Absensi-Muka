<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const DEFAULTS = [
        'government_name' => 'PEMERINTAH KABUPATEN / KOTA ...',
        'agency_name' => 'DINAS ...',
        'agency_address' => 'Jl. ...',
        'agency_logo' => null,
        'office_latitude' => '-6.3265000',
        'office_longitude' => '108.3200000',
        'max_radius_meters' => '100',
        'face_match_threshold' => '0.45',
        'liveness_enabled' => '1',
        'max_gps_accuracy_meters' => '100',
        'office_ip_allowlist' => null,
        'require_registered_device' => '0',
        'head_of_agency_name' => 'Nama Kepala Dinas, S.Sos., M.Si.',
        'head_of_agency_nip' => '19750101 200003 1 001',
        'hr_officer_name' => 'Nama Kasubbag Umum & Kepegawaian',
        'hr_officer_nip' => '19820510 200801 1 005',
    ];

    /**
     * Every setting, falling back to the default for keys not stored yet.
     *
     * @return array<string, string|null>
     */
    public static function values(): array
    {
        return array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->all());
    }
}

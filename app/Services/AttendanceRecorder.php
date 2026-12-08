<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceRecorder
{
    /**
     * Record a clock-in (`in`) or clock-out (`out`) coming from the attendance page.
     *
     * @param  array{latitude: float|null, longitude: float|null, accuracy: float|null, ip: string|null, registered_device: bool, face_hash: string}  $origin
     *
     * @throws ValidationException
     */
    public function record(
        Employee $employee,
        string $type,
        float $faceDistance,
        array $origin,
        string $photo,
    ): Attendance {
        $now = now();
        $schedule = $employee->effectiveSchedule();
        $holiday = Holiday::between($now, $now)[$now->toDateString()] ?? null;

        if ($holiday !== null) {
            $this->reject("Hari ini libur ({$holiday}). Presensi tidak dibuka.");
        }

        if (! $schedule->worksOnWeekday($now)) {
            $this->reject('Hari ini akhir pekan. Presensi tidak dibuka untuk jadwal Anda.');
        }

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->where('date', $now->toDateString())
            ->first() ?? new Attendance(['employee_id' => $employee->id, 'date' => $now]);

        $onDutyTravel = $attendance->exists && $attendance->status === AttendanceStatus::DinasLuar;

        if ($attendance->exists && in_array($attendance->status, [AttendanceStatus::Izin, AttendanceStatus::Sakit, AttendanceStatus::Cuti], true)) {
            $this->reject("Anda tercatat {$attendance->status->label()} hari ini.");
        }

        if ($type === 'in' && $attendance->clock_in) {
            $this->reject('Anda sudah presensi masuk pukul '.$attendance->clock_in->format('H:i').'.');
        }

        if ($type === 'out' && ! $attendance->clock_in) {
            $this->reject('Anda belum presensi masuk hari ini. Hubungi Admin Kepegawaian.');
        }

        if ($type === 'out' && $attendance->clock_out) {
            $this->reject('Anda sudah presensi pulang pukul '.$attendance->clock_out->format('H:i').'.');
        }

        ['latitude' => $latitude, 'longitude' => $longitude] = $origin;

        $this->ensureAllowedOrigin($origin, $onDutyTravel);
        $distance = $this->distanceFromOffice($latitude, $longitude, $onDutyTravel);
        $prefix = $type === 'in' ? 'clock_in' : 'clock_out';
        $path = $this->storePhoto($photo, $now);

        $attendance->fill([
            $prefix => $now,
            "{$prefix}_photo" => $path,
            "{$prefix}_confidence" => round(max(0, 1 - $faceDistance), 4),
            "{$prefix}_lat" => $latitude,
            "{$prefix}_lng" => $longitude,
            "{$prefix}_distance_meters" => $distance,
            "{$prefix}_face_hash" => $origin['face_hash'],
        ]);

        if ($type === 'in') {
            $minutesLate = max(0, (int) floor($schedule->startsAt($now)->diffInMinutes($now)));

            // Within the tolerance counts as on time; beyond it, every minute since the start counts.
            if (! $onDutyTravel && $minutesLate > $schedule->late_tolerance_minutes) {
                $attendance->status = AttendanceStatus::Terlambat;
                $attendance->late_minutes = $minutesLate;
            }
        } elseif (! $onDutyTravel) {
            $attendance->early_leave_minutes = max(0, (int) ceil($now->diffInMinutes($schedule->endsAt($now))));
        }

        try {
            $attendance->save();
        } catch (UniqueConstraintViolationException) {
            Storage::disk('local')->delete($path);
            $this->reject('Presensi Anda baru saja tercatat. Silakan cek kembali.');
        }

        return $attendance;
    }

    /**
     * Piket-device, office-network and GPS-accuracy locks. Dinas luar is exempt from all three.
     *
     * @param  array{accuracy: float|null, ip: string|null, registered_device: bool}  $origin
     */
    private function ensureAllowedOrigin(array $origin, bool $onDutyTravel): void
    {
        if ($onDutyTravel) {
            return;
        }

        $settings = Setting::values();

        if ($settings['require_registered_device'] === '1' && ! $origin['registered_device']) {
            $this->reject('Presensi hanya dapat dilakukan di perangkat meja piket.');
        }

        if (! OfficeNetwork::allows($settings['office_ip_allowlist'], $origin['ip'])) {
            $this->reject('Sambungkan perangkat ke jaringan WiFi kantor, lalu coba lagi.');
        }

        $maxAccuracy = (int) $settings['max_gps_accuracy_meters'];

        // Only meaningful while the radius lock itself is on.
        if ($maxAccuracy > 0 && (int) $settings['max_radius_meters'] > 0 && ($origin['accuracy'] === null || $origin['accuracy'] > $maxAccuracy)) {
            $this->reject("Sinyal GPS belum akurat (butuh ketelitian {$maxAccuracy} meter). Tunggu sebentar di tempat terbuka.");
        }
    }

    private function distanceFromOffice(?float $latitude, ?float $longitude, bool $onDutyTravel): ?int
    {
        $settings = Setting::values();
        $maxRadius = (int) $settings['max_radius_meters'];
        $locked = $maxRadius > 0 && ! $onDutyTravel;

        if ($latitude === null || $longitude === null) {
            if ($locked) {
                $this->reject('Lokasi GPS belum terbaca. Aktifkan GPS dan izinkan akses lokasi.');
            }

            return null;
        }

        $distance = Geo::distanceInMeters($latitude, $longitude, (float) $settings['office_latitude'], (float) $settings['office_longitude']);

        if ($locked && $distance > $maxRadius) {
            $this->reject("Anda berada {$distance} meter dari kantor (maksimal {$maxRadius} meter).");
        }

        return $distance;
    }

    private function storePhoto(string $dataUrl, CarbonInterface $date): string
    {
        $binary = base64_decode(Str::after($dataUrl, 'base64,'), true);
        $info = $binary ? @getimagesizefromstring($binary) : false;

        if ($info === false || $info[2] !== IMAGETYPE_JPEG) {
            $this->reject('Foto kamera tidak valid.');
        }

        $path = 'attendances/'.$date->toDateString().'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $binary);

        return $path;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['attendance' => $message]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdentifyFaceRequest;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Models\Device;
use App\Models\Holiday;
use App\Models\Setting;
use App\Services\AttendanceRecorder;
use App\Services\FaceMatcher;
use App\Services\LivenessChallenge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function index(): View
    {
        return view('kiosk', ['holiday' => Holiday::between(now(), now())[now()->toDateString()] ?? null]);
    }

    public function identify(IdentifyFaceRequest $request, FaceMatcher $matcher): JsonResponse
    {
        $match = $matcher->match($request->validated('descriptor'));

        if ($match === null) {
            return response()->json(['matched' => false]);
        }

        $employee = $match['employee'];
        $attendance = Attendance::query()->where('employee_id', $employee->id)->where('date', now()->toDateString())->first();

        return response()->json([
            'matched' => true,
            'name' => $employee->name,
            'position' => $employee->position,
            'division' => $employee->division?->name,
            'clock_in' => $attendance?->clock_in?->format('H:i'),
            'clock_out' => $attendance?->clock_out?->format('H:i'),
            'status' => $attendance?->status->label(),
        ]);
    }

    public function challenge(Request $request, LivenessChallenge $liveness): JsonResponse
    {
        return response()->json($liveness->issue($request->session()));
    }

    public function store(StoreAttendanceRequest $request, FaceMatcher $matcher, AttendanceRecorder $recorder, LivenessChallenge $liveness): JsonResponse
    {
        $requiresLiveness = Setting::values()['liveness_enabled'] === '1';

        if ($requiresLiveness && ! ($request->filled(['front_yaw', 'turn_yaw', 'turn_descriptor']) && $liveness->passes(
            $request->session(),
            $request->validated('challenge'),
            (float) $request->validated('front_yaw'),
            (float) $request->validated('turn_yaw'),
        ))) {
            return $this->refuse('Verifikasi gerak kepala gagal. Ulangi dan ikuti arah yang diminta.');
        }

        $descriptor = $request->validated('descriptor');
        $match = $matcher->match($descriptor);

        if ($match === null) {
            return $this->refuse('Wajah tidak dikenali. Coba lagi atau hubungi Admin Kepegawaian.');
        }

        $hash = $matcher->fingerprint($descriptor);
        $replayed = $match['distance'] <= FaceMatcher::COPIED_DISTANCE
            || Attendance::query()->where('clock_in_face_hash', $hash)->orWhere('clock_out_face_hash', $hash)->exists();

        if ($replayed || ($requiresLiveness && ! $matcher->turnedFaceBelongsTo($match['employee'], $request->validated('turn_descriptor'), $descriptor))) {
            return $this->refuse('Data wajah tidak valid. Lakukan presensi langsung di depan kamera.');
        }

        $device = Device::fromRequest($request);

        $attendance = $recorder->record(
            $match['employee'],
            $request->validated('type'),
            $match['distance'],
            [
                'latitude' => $request->filled('latitude') ? (float) $request->validated('latitude') : null,
                'longitude' => $request->filled('longitude') ? (float) $request->validated('longitude') : null,
                'accuracy' => $request->filled('accuracy') ? (float) $request->validated('accuracy') : null,
                'ip' => $request->ip(),
                'registered_device' => $device !== null,
                'face_hash' => $hash,
            ],
            $request->validated('photo'),
        );

        $device?->update(['last_used_at' => now()]);

        $isClockIn = $request->validated('type') === 'in';
        $time = ($isClockIn ? $attendance->clock_in : $attendance->clock_out)->format('H:i');
        $note = match (true) {
            $isClockIn && $attendance->late_minutes > 0 => "Terlambat {$attendance->late_minutes} menit.",
            ! $isClockIn && $attendance->early_leave_minutes > 0 => "Pulang lebih cepat {$attendance->early_leave_minutes} menit.",
            default => $isClockIn ? 'Selamat bekerja.' : 'Hati-hati di jalan.',
        };

        return response()->json([
            'name' => $match['employee']->name,
            'message' => 'Presensi '.($isClockIn ? 'masuk' : 'pulang')." tercatat pukul {$time} WIB. {$note}",
        ]);
    }

    private function refuse(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 422);
    }
}

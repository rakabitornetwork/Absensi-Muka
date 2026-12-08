<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\WorkSchedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now();
        $holiday = Holiday::between($today, $today)[$today->toDateString()] ?? null;
        $employees = Employee::query()->active()->with('workSchedule')->get();
        $fallback = WorkSchedule::fallback();

        $attendances = Attendance::query()
            ->with('employee.division')
            ->where('date', $today->toDateString())
            ->whereRelation('employee', 'is_active', true)
            ->latest('updated_at')
            ->get();

        $recordedIds = $attendances->pluck('employee_id');

        $notYet = $holiday ? 0 : $employees
            ->filter(fn (Employee $employee) => ($employee->workSchedule ?? $fallback)->worksOnWeekday($today))
            ->whereNotIn('id', $recordedIds)
            ->count();

        $counts = $attendances->countBy(fn (Attendance $attendance) => $attendance->status->value);

        return view('admin.dashboard', [
            'holiday' => $holiday,
            'attendances' => $attendances,
            'stats' => [
                'Pegawai Aktif' => $employees->count(),
                'Hadir Tepat Waktu' => $counts->get(AttendanceStatus::Hadir->value, 0),
                'Terlambat' => $counts->get(AttendanceStatus::Terlambat->value, 0),
                'Dinas Luar / Izin / Sakit / Cuti' => collect(AttendanceStatus::manualEntries())->sum(fn (AttendanceStatus $status) => $counts->get($status->value, 0)),
                'Belum Presensi' => $notYet,
            ],
        ]);
    }
}

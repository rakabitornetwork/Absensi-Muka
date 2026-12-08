<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\WorkSchedule;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MonthlyRecap
{
    /**
     * One row per employee for the month containing `$month`.
     *
     * A working day without a record is alpha only once it has passed, and never before
     * the employee existed in the system (registration date or first record).
     *
     * @return Collection<int, array{employee: Employee, effective_days: int, hadir: int, terlambat: int, late_minutes: int, dinas_luar: int, izin: int, sakit: int, cuti: int, alpha: int, percentage: float|null}>
     */
    public function build(Carbon $month, ?int $divisionId = null): Collection
    {
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth()->startOfDay();
        $range = [$from->toDateString(), $to->toDateString()];
        $today = now()->toDateString();

        $holidays = Holiday::between($from, $to);
        $dates = collect(CarbonPeriod::create($from, $to));
        $fallback = WorkSchedule::fallback();

        $employees = Employee::query()
            ->with(['division', 'workSchedule', 'attendances' => fn ($query) => $query->whereBetween('date', $range)])
            ->withMin('attendances as first_attendance_date', 'date')
            ->when($divisionId, fn (Builder $query) => $query->where('division_id', $divisionId))
            ->where(fn (Builder $query) => $query
                ->where('is_active', true)
                ->orWhereHas('attendances', fn (Builder $query) => $query->whereBetween('date', $range)))
            ->orderBy('name')
            ->get();

        return $employees->map(function (Employee $employee) use ($dates, $holidays, $fallback, $today): array {
            $schedule = $employee->workSchedule ?? $fallback;
            $records = $employee->attendances->keyBy(fn (Attendance $attendance) => $attendance->date->toDateString());
            $countsFrom = min(array_filter([$employee->created_at->toDateString(), $employee->first_attendance_date]));

            $totals = array_fill_keys(array_column(AttendanceStatus::cases(), 'value'), 0);
            $effectiveDays = 0;
            $lateMinutes = 0;

            foreach ($dates as $date) {
                $key = $date->toDateString();

                if (isset($holidays[$key]) || ! $schedule->worksOnWeekday($date)) {
                    continue;
                }

                $effectiveDays++;
                $record = $records->get($key);

                if ($record) {
                    $totals[$record->status->value]++;
                    $lateMinutes += $record->late_minutes;
                } elseif ($employee->is_active && $key < $today && $key >= $countsFrom) {
                    $totals[AttendanceStatus::Alpha->value]++;
                }
            }

            $counted = array_sum($totals);
            $present = $totals['hadir'] + $totals['terlambat'] + $totals['dinas_luar'];

            return [
                'employee' => $employee,
                'effective_days' => $effectiveDays,
                ...$totals,
                'late_minutes' => $lateMinutes,
                'percentage' => $counted > 0 ? round($present / $counted * 100, 1) : null,
            ];
        });
    }
}

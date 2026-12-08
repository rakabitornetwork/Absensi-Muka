<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreManualAttendanceRequest;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Holiday;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'division_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ]);

        $month = Carbon::parse(($filters['month'] ?? now()->format('Y-m')).'-01');

        $attendances = Attendance::query()
            ->with('employee.division')
            ->when(
                $filters['date'] ?? null,
                fn (Builder $query, string $date) => $query->where('date', $date),
                fn (Builder $query) => $query->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()]),
            )
            ->when($filters['division_id'] ?? null, fn (Builder $query, int|string $id) => $query->whereRelation('employee', 'division_id', $id))
            ->when($filters['employee_id'] ?? null, fn (Builder $query, int|string $id) => $query->where('employee_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('date')
            ->latest('clock_in')
            ->paginate(25)
            ->withQueryString();

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'month' => $month->format('Y-m'),
            'divisions' => Division::query()->orderBy('name')->get(),
            'employees' => Employee::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    /**
     * Record dinas luar / izin / sakit / cuti for every working day in the range.
     */
    public function store(StoreManualAttendanceRequest $request): RedirectResponse
    {
        $employee = Employee::query()->findOrFail($request->validated('employee_id'));
        $schedule = $employee->effectiveSchedule();
        $from = Carbon::parse($request->validated('date_from'));
        $to = Carbon::parse($request->validated('date_to'));
        $holidays = Holiday::between($from, $to);

        $dates = collect(CarbonPeriod::create($from, $to))
            ->filter(fn ($date) => $schedule->worksOnWeekday($date) && ! isset($holidays[$date->toDateString()]))
            ->map(fn ($date) => $date->toDateString())
            ->values();

        if ($dates->isEmpty()) {
            throw ValidationException::withMessages(['date_from' => 'Tidak ada hari kerja pada rentang tanggal tersebut.']);
        }

        $path = $request->file('attachment')?->store('attachments', 'local');
        $replaced = [];

        DB::transaction(function () use ($request, $employee, $dates, $path, &$replaced): void {
            foreach ($dates as $date) {
                $attendance = Attendance::query()->firstOrNew(['employee_id' => $employee->id, 'date' => $date]);

                if ($path && $attendance->attachment_path) {
                    $replaced[$attendance->id] = $attendance->attachment_path;
                }

                $attendance->fill([
                    'status' => $request->validated('status'),
                    'notes' => $request->validated('notes'),
                    'attachment_path' => $path ?? $attendance->attachment_path,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                ])->save();
            }
        });

        foreach ($replaced as $id => $oldPath) {
            Attendance::deleteAttachmentIfUnused($oldPath, $id);
        }

        return back()->with('success', "Status tersimpan untuk {$dates->count()} hari kerja.");
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();
        $attendance->deleteFiles();

        return back()->with('success', 'Data presensi dihapus.');
    }
}

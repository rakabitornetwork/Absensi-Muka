<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WorkScheduleRequest;
use App\Models\WorkSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    public function index(): View
    {
        return view('admin.schedules.index', [
            'schedules' => WorkSchedule::query()->withCount('employees')->oldest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.form', ['schedule' => new WorkSchedule]);
    }

    public function store(WorkScheduleRequest $request): RedirectResponse
    {
        WorkSchedule::query()->create($request->validated());

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function edit(WorkSchedule $schedule): View
    {
        return view('admin.schedules.form', ['schedule' => $schedule]);
    }

    public function update(WorkScheduleRequest $request, WorkSchedule $schedule): RedirectResponse
    {
        $schedule->update($request->validated());

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(WorkSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }
}

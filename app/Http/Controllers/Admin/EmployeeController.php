<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Models\Division;
use App\Models\Employee;
use App\Models\WorkSchedule;
use App\Services\License;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request, License $license): View
    {
        $search = $request->string('q')->trim()->toString();

        $employees = Employee::query()
            ->with(['division', 'workSchedule'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('nik', "%{$search}%")
                ->orWhereLike('registration_number', "%{$search}%")))
            ->when($request->integer('division_id'), fn (Builder $query, int $id) => $query->where('division_id', $id))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'divisions' => Division::query()->orderBy('name')->get(),
            'activated' => $license->isActivated(),
            'canAddEmployee' => $license->canAddEmployee(),
            'employeeCount' => Employee::query()->count(),
            'limit' => License::TRIAL_EMPLOYEE_LIMIT,
        ]);
    }

    public function create(License $license): View|RedirectResponse
    {
        return $license->canAddEmployee() ? $this->form(new Employee) : $this->trialLimitReached();
    }

    public function store(EmployeeRequest $request, License $license): RedirectResponse
    {
        if (! $license->canAddEmployee()) {
            return $this->trialLimitReached();
        }

        $data = $request->safe()->except('photo');
        $data['photo_path'] = $request->file('photo')?->store('employees', 'local');

        $employee = Employee::query()->create($data);

        return redirect()->route('admin.employees.face.edit', $employee)
            ->with('success', 'Pegawai tersimpan. Lanjutkan dengan rekam wajah.');
    }

    public function edit(Employee $employee): View
    {
        return $this->form($employee);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            if ($employee->photo_path) {
                Storage::disk('local')->delete($employee->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('employees', 'local');
        }

        $employee->update($data);

        return redirect()->route('admin.employees.index')->with('success', 'Data pegawai diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->attendances()->get()->each(function ($attendance): void {
            $attendance->delete();
            $attendance->deleteFiles();
        });

        if ($employee->photo_path) {
            Storage::disk('local')->delete($employee->photo_path);
        }

        $employee->delete();

        return back()->with('success', 'Pegawai beserta riwayat presensinya dihapus.');
    }

    private function trialLimitReached(): RedirectResponse
    {
        return redirect()->route('admin.license.show')->withErrors([
            'activation_code' => 'Versi percobaan hanya untuk '.License::TRIAL_EMPLOYEE_LIMIT.' pegawai. Aktifkan lisensi untuk menambah lagi.',
        ]);
    }

    private function form(Employee $employee): View
    {
        return view('admin.employees.form', [
            'employee' => $employee,
            'divisions' => Division::query()->orderBy('name')->get(),
            'schedules' => WorkSchedule::query()->oldest('id')->get(),
        ]);
    }
}

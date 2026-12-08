<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Models\Division;
use App\Models\Employee;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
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
        ]);
    }

    public function create(): View
    {
        return $this->form(new Employee);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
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

    private function form(Employee $employee): View
    {
        return view('admin.employees.form', [
            'employee' => $employee,
            'divisions' => Division::query()->orderBy('name')->get(),
            'schedules' => WorkSchedule::query()->oldest('id')->get(),
        ]);
    }
}

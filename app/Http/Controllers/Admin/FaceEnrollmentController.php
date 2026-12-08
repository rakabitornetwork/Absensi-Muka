<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaceEnrollmentRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FaceEnrollmentController extends Controller
{
    public function edit(Employee $employee): View
    {
        return view('admin.employees.face', ['employee' => $employee]);
    }

    public function update(FaceEnrollmentRequest $request, Employee $employee): RedirectResponse
    {
        $data = ['face_descriptor' => array_map('floatval', $request->validated('descriptor'))];

        if ($request->hasFile('photo')) {
            if ($employee->photo_path) {
                Storage::disk('local')->delete($employee->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('employees', 'local');
        }

        $employee->update($data);

        return redirect()->route('admin.employees.index')->with('success', "Wajah {$employee->name} berhasil didaftarkan.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->update(['face_descriptor' => null]);

        return back()->with('success', 'Data wajah dihapus.');
    }
}

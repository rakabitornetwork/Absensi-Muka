<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateLicenseRequest;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\License;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LicenseController extends Controller
{
    public function show(License $license): View
    {
        return view('admin.license.show', [
            'activated' => $license->isActivated(),
            'outdated' => $license->isOutdated(),
            'hasAgencyName' => $license->hasAgencyName(),
            'agencyName' => Setting::values()['agency_name'],
            'requestCode' => $license->requestCode(),
            'employeeCount' => Employee::query()->count(),
            'limit' => License::TRIAL_EMPLOYEE_LIMIT,
        ]);
    }

    public function store(ActivateLicenseRequest $request, License $license): RedirectResponse
    {
        if (! $license->activate($request->validated('activation_code'))) {
            throw ValidationException::withMessages(['activation_code' => 'Kode aktivasi tidak berlaku untuk aplikasi ini.']);
        }

        return back()->with('success', 'Aktivasi berhasil. Jumlah pegawai sekarang tanpa batas.');
    }
}

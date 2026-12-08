<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Device;
use App\Models\Setting;
use App\Services\License;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(Request $request, License $license): View
    {
        return view('admin.settings.edit', [
            'settings' => Setting::values(),
            'licensed' => $license->isActivated(),
            'devices' => Device::query()->oldest('id')->get(),
            'currentDevice' => Device::fromRequest($request),
            'currentIp' => $request->ip(),
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $values = $request->safe()->except(['logo', 'remove_logo']);
        $currentLogo = Setting::values()['agency_logo'];

        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            if ($currentLogo) {
                Storage::disk('public')->delete($currentLogo);
            }

            $values['agency_logo'] = $request->file('logo')?->store('logos', 'public');
        }

        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}

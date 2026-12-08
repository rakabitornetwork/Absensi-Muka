<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDeviceRequest;
use App\Models\Device;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

class DeviceController extends Controller
{
    /**
     * Register the browser the admin is using right now as a piket device.
     */
    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        Device::fromRequest($request)?->delete();
        [, $token] = Device::register($request->validated('device_name'));

        return back()
            ->withCookie(cookie()->forever(Device::COOKIE, $token, httpOnly: true, sameSite: 'lax'))
            ->with('success', 'Perangkat ini terdaftar sebagai perangkat piket. Keluar dari akun admin sebelum dipakai pegawai.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        $device->delete();

        if (Device::query()->doesntExist()) {
            Setting::query()->updateOrCreate(['key' => 'require_registered_device'], ['value' => '0']);

            return back()->with('success', 'Perangkat dihapus. Kewajiban perangkat piket dimatikan karena tidak ada perangkat tersisa.');
        }

        return back()->with('success', 'Perangkat dihapus.');
    }
}

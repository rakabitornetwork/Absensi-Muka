<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Safe to run again: existing rows (including a changed password) are left alone.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'amon@teslatech.my.id'],
            ['name' => 'Admin Kepegawaian', 'password' => Hash::make('gantengmax')],
        );

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        if (WorkSchedule::query()->doesntExist()) {
            WorkSchedule::query()->create(['name' => 'Jam Kerja Reguler Dinas']);
        }

        if (Division::query()->doesntExist()) {
            foreach (['Sekretariat', 'Bidang Pelayanan', 'Bidang Teknis', 'UPTD'] as $name) {
                Division::query()->create(['name' => $name]);
            }
        }
    }
}

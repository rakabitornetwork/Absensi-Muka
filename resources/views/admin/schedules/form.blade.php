@extends('layouts.admin')

@section('title', $schedule->exists ? 'Ubah Jadwal Kerja' : 'Tambah Jadwal Kerja')

@section('content')
<form method="POST" action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}" class="card max-w-xl space-y-4">
    @csrf
    @if ($schedule->exists)
        @method('PUT')
    @endif

    <x-field name="name" label="Nama jadwal" :value="$schedule->name" required />
    <div class="grid grid-cols-2 gap-3">
        <x-field name="mon_thu_in" label="Masuk Senin–Kamis" type="time" :value="substr($schedule->mon_thu_in, 0, 5)" required />
        <x-field name="mon_thu_out" label="Pulang Senin–Kamis" type="time" :value="substr($schedule->mon_thu_out, 0, 5)" required />
        <x-field name="fri_in" label="Masuk Jumat" type="time" :value="substr($schedule->fri_in, 0, 5)" required />
        <x-field name="fri_out" label="Pulang Jumat" type="time" :value="substr($schedule->fri_out, 0, 5)" required />
    </div>
    <x-field name="late_tolerance_minutes" label="Toleransi keterlambatan (menit)" type="number" min="0" :value="$schedule->late_tolerance_minutes" required />
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="sat_sun_work" value="1" @checked(old('sat_sun_work', $schedule->sat_sun_work))>
        Shift piket: Sabtu &amp; Minggu masuk (memakai jam Senin–Kamis)
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('admin.schedules.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection

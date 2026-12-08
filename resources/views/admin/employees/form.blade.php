@extends('layouts.admin')

@section('title', $employee->exists ? 'Ubah Data Pegawai' : 'Tambah Pegawai Honorer')

@section('content')
<form method="POST" enctype="multipart/form-data" class="card max-w-3xl space-y-4"
    action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}">
    @csrf
    @if ($employee->exists)
        @method('PUT')
    @endif

    <div class="grid gap-3 sm:grid-cols-2">
        <x-field name="nik" label="NIK (16 digit)" :value="$employee->nik" inputmode="numeric" maxlength="16" required />
        <x-field name="registration_number" label="Nomor Induk Honorer / THL" :value="$employee->registration_number" />
        <x-field name="name" label="Nama lengkap & gelar" :value="$employee->name" required />
        <div>
            <label for="gender" class="label">Jenis kelamin</label>
            <select id="gender" name="gender" class="input" required>
                <option value="L" @selected(old('gender', $employee->gender) === 'L')>Laki-laki</option>
                <option value="P" @selected(old('gender', $employee->gender) === 'P')>Perempuan</option>
            </select>
        </div>
        <x-field name="phone" label="No. WhatsApp" type="tel" :value="$employee->phone" />
        <x-field name="position" label="Jabatan / Tugas" :value="$employee->position" required />
        <div>
            <label for="division_id" class="label">Bidang / UPTD</label>
            <select id="division_id" name="division_id" class="input">
                <option value="">—</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division->id }}" @selected(old('division_id', $employee->division_id) == $division->id)>{{ $division->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="work_schedule_id" class="label">Jadwal kerja</label>
            <select id="work_schedule_id" name="work_schedule_id" class="input">
                <option value="">Default</option>
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected(old('work_schedule_id', $employee->work_schedule_id) == $schedule->id)>{{ $schedule->name }}</option>
                @endforeach
            </select>
        </div>
        <x-field name="employment_type" label="Status kepegawaian" :value="$employee->employment_type" required />
        <x-field name="photo" label="Pas foto (maks 4 MB)" type="file" accept="image/png,image/jpeg,image/webp" />
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $employee->is_active)> Pegawai aktif
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Simpan</button>
        <a href="{{ route('admin.employees.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
@endsection

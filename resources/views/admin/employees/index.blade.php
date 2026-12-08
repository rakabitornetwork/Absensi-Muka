@extends('layouts.admin')

@section('title', 'Pegawai Honorer / Non-ASN')

@section('actions')
    @if ($canAddEmployee)
        <a href="{{ route('admin.employees.create') }}" class="btn-primary">Tambah Pegawai</a>
    @else
        <a href="{{ route('admin.license.show') }}" class="btn-primary">Beli Versi Tanpa Batas</a>
    @endif
@endsection

@section('content')
@unless ($activated)
    <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Versi percobaan: <strong>{{ $employeeCount }} dari {{ $limit }}</strong> data pegawai terpakai.
        <a href="{{ route('admin.license.show') }}" class="font-semibold underline">Aktivasi lisensi</a>
    </p>
@endunless

<form method="GET" class="card grid gap-3 sm:grid-cols-[1fr_16rem_auto] sm:items-end">
    <x-field name="q" label="Cari nama / NIK / No. Registrasi" :value="request('q')" />
    <div>
        <label for="division_id" class="label">Bidang</label>
        <select id="division_id" name="division_id" class="input">
            <option value="">Semua bidang</option>
            @foreach ($divisions as $division)
                <option value="{{ $division->id }}" @selected(request('division_id') == $division->id)>{{ $division->name }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn-secondary">Cari</button>
</form>

<div class="card overflow-x-auto !p-0">
    <table class="table">
        <thead><tr><th>Pegawai</th><th>NIK / No. Reg</th><th>Bidang &amp; Jabatan</th><th>Jadwal</th><th>Wajah</th><th></th></tr></thead>
        <tbody>
        @forelse ($employees as $employee)
            <tr>
                <td>
                    <div class="flex items-center gap-3">
                        @if ($employee->photo_path)
                            <img src="{{ route('admin.files.show', $employee->photo_path) }}" alt="" class="size-10 rounded-full object-cover">
                        @else
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-slate-200 font-bold text-slate-500">{{ mb_substr($employee->name, 0, 1) }}</span>
                        @endif
                        <div>
                            <p class="font-medium whitespace-nowrap">{{ $employee->name }}</p>
                            <p class="text-xs text-slate-500">{{ $employee->phone }}</p>
                            @unless ($employee->is_active)
                                <span class="badge bg-slate-200 text-slate-600">Nonaktif</span>
                            @endunless
                        </div>
                    </div>
                </td>
                <td><p>{{ $employee->nik }}</p><p class="text-xs text-slate-500">{{ $employee->registration_number }}</p></td>
                <td><p>{{ $employee->division?->name ?? '—' }}</p><p class="text-xs text-slate-500">{{ $employee->position }}</p></td>
                <td>{{ $employee->workSchedule?->name ?? 'Default' }}</td>
                <td>
                    @if ($employee->hasFace())
                        <span class="badge bg-emerald-100 text-emerald-800">Wajah Terdaftar</span>
                    @else
                        <span class="badge bg-amber-100 text-amber-800">Belum Rekam Wajah</span>
                    @endif
                </td>
                <td>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('admin.employees.face.edit', $employee) }}" class="btn-secondary whitespace-nowrap">Rekam Wajah</a>
                        <a href="{{ route('admin.employees.edit', $employee) }}" class="btn-secondary">Ubah</a>
                        <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" onsubmit="return confirm('Hapus pegawai ini beserta SELURUH riwayat presensinya? Untuk pegawai yang berhenti, lebih baik nonaktifkan saja.')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-slate-500">Belum ada data pegawai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $employees->links() }}
@endsection

@extends('layouts.admin')

@section('title', 'Data Presensi')

@section('content')
<div x-data="{ detail: null, formOpen: {{ $errors->any() && old('date_from') !== null ? 'true' : 'false' }} }" class="space-y-4">
    <button type="button" class="btn-primary" @click="formOpen = !formOpen">Input Izin / Dinas Luar</button>

    <form x-cloak x-show="formOpen" method="POST" action="{{ route('admin.attendances.store') }}" enctype="multipart/form-data" class="card grid gap-3 sm:grid-cols-2">
        @csrf
        <div>
            <label for="form_employee" class="label">Pegawai</label>
            <select id="form_employee" name="employee_id" class="input" required>
                <option value="">Pilih pegawai</option>
                @foreach ($employees->where('is_active', true) as $employee)
                    <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="form_status" class="label">Status</label>
            <select id="form_status" name="status" class="input" required>
                @foreach (\App\Enums\AttendanceStatus::manualEntries() as $status)
                    <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <x-field name="date_from" label="Tanggal mulai" type="date" :value="now()->toDateString()" required />
        <x-field name="date_to" label="Tanggal selesai" type="date" :value="now()->toDateString()" required />
        <x-field name="attachment" label="Bukti surat dokter / SPT (PDF/JPG/PNG, maks 4 MB)" type="file" accept=".pdf,.jpg,.jpeg,.png" />
        <x-field name="notes" label="Catatan / nomor surat" />
        <div class="sm:col-span-2">
            <button class="btn-primary">Simpan</button>
            <p class="mt-2 text-xs text-slate-500">Akhir pekan dan hari libur dilewati otomatis. Data pada tanggal yang sama akan dikoreksi. Pegawai berstatus Dinas Luar boleh presensi dari luar radius kantor.</p>
        </div>
    </form>

    <form method="GET" class="card grid gap-3 sm:grid-cols-3 lg:grid-cols-6 lg:items-end">
        <x-field name="date" label="Tanggal" type="date" :value="request('date')" />
        <x-field name="month" label="Bulan (jika tanggal kosong)" type="month" :value="$month" />
        <div>
            <label for="division_id" class="label">Bidang</label>
            <select id="division_id" name="division_id" class="input">
                <option value="">Semua</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division->id }}" @selected(request('division_id') == $division->id)>{{ $division->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="employee_id" class="label">Pegawai</label>
            <select id="employee_id" name="employee_id" class="input">
                <option value="">Semua</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-secondary">Filter</button>
    </form>

    <div class="card overflow-x-auto !p-0">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Pegawai</th><th>Masuk</th><th>Pulang</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($attendances as $attendance)
                @php
                    $side = fn (string $prefix) => [
                        'time' => $attendance->$prefix?->format('H:i'),
                        'photo' => $attendance->{$prefix.'_photo'} ? route('admin.files.show', $attendance->{$prefix.'_photo'}) : null,
                        'distance' => $attendance->{$prefix.'_distance_meters'},
                        'confidence' => $attendance->{$prefix.'_confidence'} !== null ? round($attendance->{$prefix.'_confidence'} * 100, 1) : null,
                        'lat' => $attendance->{$prefix.'_lat'},
                        'lng' => $attendance->{$prefix.'_lng'},
                    ];
                    $detail = [
                        'name' => $attendance->employee->name,
                        'date' => $attendance->date->translatedFormat('l, j F Y'),
                        'status' => $attendance->status->label(),
                        'notes' => $attendance->notes,
                        'attachment' => $attendance->attachment_path ? route('admin.files.show', $attendance->attachment_path) : null,
                        'sides' => ['Clock In' => $side('clock_in'), 'Clock Out' => $side('clock_out')],
                    ];
                @endphp
                <tr>
                    <td class="whitespace-nowrap">{{ $attendance->date->translatedFormat('D, j M Y') }}</td>
                    <td>
                        <p class="font-medium whitespace-nowrap">{{ $attendance->employee->name }}</p>
                        <p class="text-xs text-slate-500">{{ $attendance->employee->division?->name }}</p>
                    </td>
                    <td>{{ $attendance->clock_in?->format('H:i') ?? '—' }}</td>
                    <td>{{ $attendance->clock_out?->format('H:i') ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $attendance->status->badgeClasses() }}">{{ $attendance->status->label() }}</span>
                        @if ($attendance->late_minutes)
                            <span class="text-xs whitespace-nowrap text-amber-700">{{ $attendance->late_minutes }} mnt</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-secondary" @click="detail = @js($detail)">Detail</button>
                            <form method="POST" action="{{ route('admin.attendances.destroy', $attendance) }}" onsubmit="return confirm('Hapus data presensi ini beserta fotonya?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-slate-500">Tidak ada data presensi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $attendances->links() }}

    <div x-cloak x-show="detail" @keydown.escape.window="detail = null" @click.self="detail = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div role="dialog" aria-modal="true" class="card max-h-full w-full max-w-lg overflow-y-auto">
            <div class="mb-3 flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold" x-text="detail?.name"></h2>
                    <p class="text-sm text-slate-500" x-text="`${detail?.date} · ${detail?.status}`"></p>
                </div>
                <button type="button" class="btn-secondary" @click="detail = null">Tutup</button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <template x-for="[label, side] in Object.entries(detail?.sides ?? {})" :key="label">
                    <div class="text-sm">
                        <p class="font-semibold" x-text="`${label}: ${side.time ?? '—'}`"></p>
                        <template x-if="side.photo"><img :src="side.photo" alt="Foto selfie" class="my-2 w-full rounded-lg"></template>
                        <p x-show="side.distance !== null" x-text="`Jarak: ${side.distance} m dari kantor`"></p>
                        <p x-show="side.confidence !== null" x-text="`Skor wajah: ${side.confidence}%`"></p>
                        <a x-show="side.lat !== null" :href="`https://www.google.com/maps?q=${side.lat},${side.lng}`" target="_blank" rel="noopener noreferrer" class="text-blue-800 underline">Lihat di peta</a>
                    </div>
                </template>
            </div>
            <p x-show="detail?.notes" class="mt-3 text-sm" x-text="`Catatan: ${detail?.notes}`"></p>
            <a x-show="detail?.attachment" :href="detail?.attachment" target="_blank" class="btn-secondary mt-3">Buka Bukti Surat</a>
        </div>
    </div>
</div>
@endsection

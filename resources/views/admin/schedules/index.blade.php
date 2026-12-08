@extends('layouts.admin')

@section('title', 'Jadwal Jam Kerja')

@section('actions')
    <a href="{{ route('admin.schedules.create') }}" class="btn-primary">Tambah Jadwal</a>
@endsection

@section('content')
<div class="card overflow-x-auto !p-0">
    <table class="table">
        <thead><tr><th>Nama</th><th>Senin–Kamis</th><th>Jumat</th><th>Akhir pekan</th><th>Toleransi</th><th>Pegawai</th><th></th></tr></thead>
        <tbody>
        @forelse ($schedules as $schedule)
            <tr>
                <td class="font-medium">{{ $schedule->name }}</td>
                <td class="whitespace-nowrap">{{ substr($schedule->mon_thu_in, 0, 5) }} – {{ substr($schedule->mon_thu_out, 0, 5) }}</td>
                <td class="whitespace-nowrap">{{ substr($schedule->fri_in, 0, 5) }} – {{ substr($schedule->fri_out, 0, 5) }}</td>
                <td>{{ $schedule->sat_sun_work ? 'Masuk' : 'Libur' }}</td>
                <td class="whitespace-nowrap">{{ $schedule->late_tolerance_minutes }} menit</td>
                <td>{{ $schedule->employees_count }}</td>
                <td>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('admin.schedules.edit', $schedule) }}" class="btn-secondary">Ubah</a>
                        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-slate-500">Belum ada jadwal.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-slate-500">Pegawai tanpa jadwal memakai jadwal pertama pada daftar ini.</p>
@endsection

@extends('layouts.admin')

@section('title', 'Rekapitulasi Bulanan')

@php($query = array_filter(['month' => $month->format('Y-m'), 'division_id' => $division?->id]))

@section('actions')
    <a href="{{ route('admin.reports.print', $query) }}" target="_blank" class="btn-primary">Cetak Resmi (A4)</a>
    <a href="{{ route('admin.reports.export', $query + ['format' => 'xls']) }}" class="btn-secondary">Excel (.xls)</a>
    <a href="{{ route('admin.reports.export', $query + ['format' => 'csv']) }}" class="btn-secondary">CSV</a>
@endsection

@section('content')
<form method="GET" class="card grid gap-3 sm:grid-cols-[12rem_16rem_auto] sm:items-end">
    <x-field name="month" label="Bulan" type="month" :value="$month->format('Y-m')" />
    <div>
        <label for="division_id" class="label">Bidang</label>
        <select id="division_id" name="division_id" class="input">
            <option value="">Semua bidang</option>
            @foreach ($divisions as $item)
                <option value="{{ $item->id }}" @selected($division?->id === $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn-secondary sm:justify-self-start">Tampilkan</button>
</form>

<div class="card overflow-x-auto !p-0">
    <table class="table">
        <thead>
            <tr><th>Pegawai</th><th>Hari Kerja</th><th>Hadir</th><th>Terlambat</th><th>Dinas Luar</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpha</th><th>Kehadiran</th></tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td><p class="font-medium whitespace-nowrap">{{ $row['employee']->name }}</p><p class="text-xs text-slate-500">{{ $row['employee']->position }}</p></td>
                <td>{{ $row['effective_days'] }}</td>
                <td>{{ $row['hadir'] }}</td>
                <td class="whitespace-nowrap">{{ $row['terlambat'] }}× <span class="text-xs text-slate-500">({{ $row['late_minutes'] }} mnt)</span></td>
                <td>{{ $row['dinas_luar'] }}</td>
                <td>{{ $row['izin'] }}</td>
                <td>{{ $row['sakit'] }}</td>
                <td>{{ $row['cuti'] }}</td>
                <td @class(['font-semibold text-red-700' => $row['alpha'] > 0])>{{ $row['alpha'] }}</td>
                <td class="font-semibold">{{ $row['percentage'] !== null ? $row['percentage'].'%' : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="10" class="text-slate-500">Tidak ada pegawai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="text-xs text-slate-500">Persentase = (Hadir + Terlambat + Dinas Luar) ÷ hari kerja yang sudah terhitung. Alpha dihitung setelah hari berlalu, sejak pegawai terdaftar di sistem.</p>
@endsection

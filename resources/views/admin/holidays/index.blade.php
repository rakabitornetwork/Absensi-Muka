@extends('layouts.admin')

@section('title', 'Hari Libur & Cuti Bersama')

@section('content')
<form method="POST" action="{{ route('admin.holidays.store') }}" class="card grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
    @csrf
    <x-field name="date" label="Tanggal" type="date" required />
    <x-field name="name" label="Keterangan" required />
    <button class="btn-primary">Tambah</button>
</form>

<form method="GET" class="flex items-end gap-2">
    <div class="w-32"><x-field name="year" label="Tahun" type="number" :value="$year" /></div>
    <button class="btn-secondary">Tampilkan</button>
</form>

<div class="card overflow-x-auto !p-0">
    <table class="table">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th></th></tr></thead>
        <tbody>
        @forelse ($holidays as $holiday)
            <tr>
                <td class="whitespace-nowrap">{{ $holiday->date->translatedFormat('l, j F Y') }}</td>
                <td>{{ $holiday->name }}</td>
                <td class="text-right">
                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="text-slate-500">Belum ada hari libur pada tahun {{ $year }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

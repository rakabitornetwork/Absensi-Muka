@extends('layouts.admin')

@section('title', 'Dashboard Kepegawaian')

@section('content')
<p class="text-sm text-slate-500">{{ now()->translatedFormat('l, j F Y') }}</p>

@if ($holiday)
    <p class="rounded-lg bg-amber-100 px-4 py-2 text-sm font-semibold text-amber-900">Hari ini libur: {{ $holiday }}</p>
@endif

<div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
    @foreach ($stats as $label => $value)
        <div class="card">
            <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
            <p class="font-display text-3xl font-extrabold text-blue-900">{{ $value }}</p>
        </div>
    @endforeach
</div>

<div class="card overflow-x-auto !p-0">
    <h2 class="px-4 py-3 font-bold">Presensi Hari Ini</h2>
    <table class="table">
        <thead><tr><th>Pegawai</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($attendances as $attendance)
            <tr>
                <td>
                    <p class="font-medium whitespace-nowrap">{{ $attendance->employee->name }}</p>
                    <p class="text-xs text-slate-500">{{ $attendance->employee->division?->name }}</p>
                </td>
                @foreach (['clock_in', 'clock_out'] as $prefix)
                    <td>
                        @if ($attendance->$prefix)
                            <div class="flex items-center gap-2">
                                @if ($attendance->{$prefix.'_photo'})
                                    <a href="{{ route('admin.files.show', $attendance->{$prefix.'_photo'}) }}" target="_blank">
                                        <img src="{{ route('admin.files.show', $attendance->{$prefix.'_photo'}) }}" alt="Foto bukti" class="size-12 rounded-lg object-cover">
                                    </a>
                                @endif
                                <div class="whitespace-nowrap">
                                    <p class="font-semibold">{{ $attendance->$prefix->format('H:i') }}</p>
                                    @if ($attendance->{$prefix.'_distance_meters'} !== null)
                                        <p class="text-xs text-slate-500">{{ $attendance->{$prefix.'_distance_meters'} }} m</p>
                                    @endif
                                </div>
                            </div>
                        @else
                            —
                        @endif
                    </td>
                @endforeach
                <td>
                    <span class="badge {{ $attendance->status->badgeClasses() }}">{{ $attendance->status->label() }}</span>
                    @if ($attendance->late_minutes)
                        <p class="text-xs text-amber-700">Telat {{ $attendance->late_minutes }} menit</p>
                    @endif
                    @if ($attendance->early_leave_minutes)
                        <p class="text-xs text-amber-700">Pulang cepat {{ $attendance->early_leave_minutes }} menit</p>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-slate-500">Belum ada presensi hari ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

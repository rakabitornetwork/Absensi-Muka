@extends('layouts.admin')

@section('title', 'Dashboard Kepegawaian')

@section('content')
<p class="text-sm text-slate-500">{{ now()->translatedFormat('l, j F Y') }}</p>

@if ($holiday)
    <p class="rounded-lg bg-amber-100 px-4 py-2 text-sm font-semibold text-amber-900">Hari ini libur: {{ $holiday }}</p>
@endif

@php
    // Colour and icon (small badge and watermark) per card, in card order. Hues follow the status badges.
    $cardStyles = [
        ['from-indigo-900 via-blue-700 to-sky-500 shadow-blue-700/40', 'users'],
        ['from-emerald-950 via-emerald-700 to-teal-500 shadow-emerald-700/40', 'user-check'],
        ['from-orange-900 via-orange-600 to-amber-500 shadow-orange-600/40', 'alarm-clock'],
        ['from-violet-950 via-violet-700 to-fuchsia-500 shadow-violet-700/40', 'briefcase'],
        ['from-rose-950 via-rose-700 to-red-500 shadow-rose-700/40', 'user-x'],
    ];
@endphp

<div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
    @foreach ($stats as $label => $value)
        @php([$color, $icon] = $cardStyles[$loop->index])
        <div class="card relative min-h-28 overflow-hidden border-0 bg-linear-to-br text-white text-shadow-sm shadow-lg ring-1 ring-white/20 ring-inset {{ $color }} {{ $loop->last ? 'col-span-2 lg:col-span-1' : '' }}">
            <span aria-hidden="true" class="pointer-events-none absolute -top-14 -right-8 size-32 rounded-full bg-white/20 blur-2xl"></span>
            <i data-lucide="{{ $icon }}" aria-hidden="true" class="pointer-events-none absolute right-1 bottom-1 size-16 -rotate-15 opacity-25"></i>
            <div class="relative flex items-start gap-2.5">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/20">
                    <i data-lucide="{{ $icon }}" class="size-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-semibold">{{ $label }}</p>
                    <p class="font-display text-3xl font-extrabold">{{ $value }}</p>
                </div>
            </div>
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

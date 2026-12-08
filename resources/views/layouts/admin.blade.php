@extends('layouts.base')

@php
    $menu = [
        ['admin.dashboard', 'admin.dashboard', 'layout-dashboard', 'Dashboard'],
        ['admin.employees.index', 'admin.employees.*', 'users', 'Pegawai Honorer'],
        ['admin.attendances.index', 'admin.attendances.*', 'clipboard-check', 'Data Presensi'],
        ['admin.reports.index', 'admin.reports.*', 'file-text', 'Laporan Bulanan'],
        ['admin.divisions.index', 'admin.divisions.*', 'building-2', 'Bidang / UPTD'],
        ['admin.schedules.index', 'admin.schedules.*', 'clock', 'Jadwal Kerja'],
        ['admin.holidays.index', 'admin.holidays.*', 'calendar-off', 'Hari Libur'],
        ['admin.settings.edit', 'admin.settings.*', 'settings', 'Pengaturan'],
    ];
@endphp

@section('body')
<div x-data="{ open: false }" class="lg:flex">
    <header class="flex items-center justify-between bg-blue-950 px-4 py-3 text-white lg:hidden">
        <span class="font-display font-bold">Admin Kepegawaian</span>
        <button type="button" @click="open = !open" class="rounded-md border border-white/30 px-3 py-1 text-sm">Menu</button>
    </header>

    <aside class="shrink-0 bg-blue-950 text-blue-100 lg:sticky lg:top-0 lg:block lg:h-screen lg:w-64 lg:overflow-y-auto" :class="open ? 'block' : 'hidden lg:block'">
        <div class="hidden border-b border-white/10 p-5 lg:block">
            <p class="font-display text-sm font-bold text-white">{{ $instansi['agency_name'] }}</p>
            <p class="text-xs text-blue-300">Presensi Tenaga Non-ASN</p>
        </div>
        <nav class="space-y-1 p-3">
            @foreach ($menu as [$route, $pattern, $icon, $label])
                <a href="{{ route($route) }}" @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-white/10', 'bg-white/15 text-white' => request()->routeIs($pattern)])>
                    <i data-lucide="{{ $icon }}" class="size-4"></i> {{ $label }}
                </a>
            @endforeach
            <a href="{{ route('kiosk') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-white/10">
                <i data-lucide="scan-face" class="size-4"></i> Halaman Presensi
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-200 hover:bg-white/10">
                    <i data-lucide="log-out" class="size-4"></i> Keluar
                </button>
            </form>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 space-y-4 p-4 lg:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold text-slate-900 sm:text-2xl">@yield('title')</h1>
            <div class="flex flex-wrap gap-2">@yield('actions')</div>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
@endsection

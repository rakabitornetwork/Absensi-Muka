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
        ['admin.license.show', 'admin.license.*', 'key-round', 'Lisensi'],
    ];
@endphp

@section('body')
<div x-data="{ open: false }" class="lg:flex"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    @keydown.escape.window="open = false"
    @resize.window="if (window.innerWidth >= 1024) open = false">
    <header class="sticky top-0 z-20 flex items-center gap-3 bg-blue-950 px-4 py-3 text-white lg:hidden">
        <button type="button" @click="open = true" :aria-expanded="open" aria-controls="admin-menu" aria-label="Buka menu" class="-ml-1 rounded-lg p-2 hover:bg-white/10">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-6"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="font-display font-bold">Admin Kepegawaian</span>
    </header>

    {{-- Dims the page behind the phone drawer; tapping it closes the menu. --}}
    <div x-cloak x-show="open" x-transition.opacity.duration.300ms @click="open = false" class="fixed inset-0 z-30 bg-slate-950/60 lg:hidden"></div>

    {{-- Off-canvas drawer on phones (laid over the page, so content never moves), fixed sidebar on desktop. --}}
    <aside id="admin-menu" :data-open="open"
        class="fixed inset-y-0 left-0 z-40 w-64 max-w-[85vw] shrink-0 overflow-y-auto bg-blue-950 text-blue-100 shadow-2xl transition-[translate,visibility] duration-300 ease-out motion-reduce:transition-none max-lg:invisible max-lg:-translate-x-full max-lg:data-[open=true]:visible max-lg:data-[open=true]:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shadow-none">
        <div class="flex items-center gap-3 border-b border-white/10 p-5">
            @if ($instansi['agency_logo'])
                <img src="{{ asset('storage/'.$instansi['agency_logo']) }}" alt="Logo" class="size-11 shrink-0 rounded-lg bg-white object-contain p-1">
            @endif
            <div class="min-w-0 flex-1">
                <p class="font-display text-sm font-bold text-white">{{ $instansi['agency_name'] }}</p>
                <p class="text-xs text-blue-300">Presensi Tenaga Non-ASN</p>
            </div>
            <button type="button" @click="open = false" aria-label="Tutup menu" class="-m-1 rounded-lg p-1 hover:bg-white/10 lg:hidden">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-6"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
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

    <main class="flex min-h-[calc(100dvh-4rem)] min-w-0 flex-1 flex-col p-4 lg:min-h-screen lg:p-8">
        <div class="flex-1 space-y-4">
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
        </div>

        <footer class="mt-8 border-t border-slate-200 pt-4">
            <x-copyright class="text-slate-500" />
        </footer>
    </main>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Lisensi Aplikasi')

@section('content')
@if ($activated)
    <div class="card flex max-w-2xl items-center gap-4 border-emerald-200 !bg-emerald-50">
        <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white"><i data-lucide="shield-check" class="size-6"></i></span>
        <div>
            <p class="font-bold text-emerald-800">Versi penuh aktif</p>
            <p class="text-sm text-emerald-800">Data pegawai dapat ditambahkan tanpa batas. Pegawai terdaftar: {{ $employeeCount }}.</p>
            <p class="text-sm text-emerald-800">Lisensi untuk: <strong>{{ $agencyName }}</strong></p>
        </div>
    </div>
@else
    <div class="card flex max-w-2xl items-center gap-4 border-amber-200 !bg-amber-50">
        <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white"><i data-lucide="hourglass" class="size-6"></i></span>
        <div>
            <p class="font-bold text-amber-900">Versi percobaan</p>
            <p class="text-sm text-amber-900">Maksimal {{ $limit }} data pegawai. Terpakai: {{ $employeeCount }}.</p>
        </div>
    </div>

    @if ($outdated)
        <p role="alert" class="max-w-2xl rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            Lisensi tersimpan tidak cocok lagi karena nama dinas atau domain berubah. Kembalikan seperti semula, atau minta kode aktivasi baru.
        </p>
    @endif

    @if (! $hasAgencyName)
        <div class="card max-w-2xl space-y-3">
            <p class="text-sm">Lisensi terikat pada nama dinas. Isi dulu <strong>Nama dinas</strong> yang benar sebelum meminta kode aktivasi.</p>
            <a href="{{ route('admin.settings.edit') }}" class="btn-primary">Buka Pengaturan</a>
        </div>
    @else
    <p class="max-w-2xl text-sm text-slate-600">Lisensi akan dibuat untuk <strong>{{ $agencyName }}</strong>. Pastikan namanya sudah benar; menggantinya nanti memerlukan kode baru.</p>

    <section class="card max-w-2xl space-y-3" x-data="{ copied: false }">
        <h2 class="flex items-center gap-3 font-bold">
            <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-800"><i data-lucide="send" class="size-6"></i></span>
            1. Kirim kode permintaan ini
        </h2>
        <div class="flex flex-wrap items-center gap-2">
            <code x-ref="code" class="rounded-lg bg-slate-100 px-4 py-2 text-lg font-bold tracking-wider select-all">{{ $requestCode }}</code>
            <button type="button" class="btn-secondary" @click="navigator.clipboard.writeText($refs.code.textContent.trim()).then(() => copied = true)" >
                <i data-lucide="copy" aria-hidden="true" class="size-4"></i>
                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
            </button>
        </div>
        <p class="text-sm text-slate-600">Untuk membeli versi tanpa batas, kirim kode tersebut ke
            <a href="https://cv.teslatech.my.id" target="_blank" rel="noopener" class="font-semibold text-blue-800 underline">Teslatech Media Data</a>.</p>
    </section>

    <form method="POST" action="{{ route('admin.license.store') }}" class="card max-w-2xl space-y-3">
        @csrf
        <h2 class="flex items-center gap-3 font-bold">
            <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-800"><i data-lucide="key-round" class="size-6"></i></span>
            2. Masukkan kode aktivasi
        </h2>
        <div>
            <label for="activation_code" class="label">Kode aktivasi</label>
            <textarea id="activation_code" name="activation_code" rows="3" class="input font-mono" required autocomplete="off" spellcheck="false">{{ old('activation_code') }}</textarea>
        </div>
        <button class="btn-primary">
            <i data-lucide="shield-check" aria-hidden="true" class="size-4"></i> Aktifkan
        </button>
    </form>
    @endif
@endif
@endsection

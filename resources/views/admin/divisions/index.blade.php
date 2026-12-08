@extends('layouts.admin')

@section('title', 'Bidang / Sekretariat / UPTD')

@section('content')
<form method="POST" action="{{ route('admin.divisions.store') }}" class="card grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
    @csrf
    <x-field name="name" label="Nama bidang" required />
    <x-field name="code" label="Kode (opsional)" />
    <button class="btn-primary">Tambah</button>
</form>

<div class="card space-y-3">
    @forelse ($divisions as $division)
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
            <form method="POST" action="{{ route('admin.divisions.update', $division) }}" class="flex flex-1 flex-wrap items-center gap-2">
                @csrf
                @method('PUT')
                <input name="name" value="{{ $division->name }}" class="input !w-auto min-w-40 flex-1" required aria-label="Nama bidang">
                <input name="code" value="{{ $division->code }}" class="input !w-28" placeholder="Kode" aria-label="Kode">
                <span class="text-xs text-slate-500">{{ $division->employees_count }} pegawai</span>
                <button class="btn-secondary">Simpan</button>
            </form>
            <form method="POST" action="{{ route('admin.divisions.destroy', $division) }}" onsubmit="return confirm('Hapus bidang ini? Pegawainya menjadi tanpa bidang.')">
                @csrf
                @method('DELETE')
                <button class="btn-danger">Hapus</button>
            </form>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada bidang.</p>
    @endforelse
</div>
@endsection

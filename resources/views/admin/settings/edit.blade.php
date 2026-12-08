@extends('layouts.admin')

@section('title', 'Pengaturan Instansi & Titik Kantor')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-4"
    x-data="officeLocation(@js(old('office_latitude', $settings['office_latitude'])), @js(old('office_longitude', $settings['office_longitude'])))">
    @csrf
    @method('PUT')

    <section class="card space-y-3">
        <h2 class="font-bold">Kop Dinas</h2>
        <x-field name="government_name" label="Nama pemerintah daerah" :value="$settings['government_name']" required />
        <x-field name="agency_name" label="Nama dinas" :value="$settings['agency_name']" required />
        @if ($licensed)
            <p class="text-xs text-amber-700">Lisensi aktif terikat pada nama ini. Mengganti namanya akan menonaktifkan lisensi.</p>
        @endif
        <x-field name="agency_address" label="Alamat" :value="$settings['agency_address']" required />
        <x-field name="logo" label="Logo Pemda / Dinas (PNG/JPG, maks 2 MB)" type="file" accept="image/png,image/jpeg,image/webp" />
        @if ($settings['agency_logo'])
            <div class="flex items-center gap-4">
                <img src="{{ asset('storage/'.$settings['agency_logo']) }}" alt="Logo saat ini" class="h-16 w-auto">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1"> Hapus logo</label>
            </div>
        @endif
    </section>

    <section class="card space-y-3">
        <h2 class="font-bold">Geofencing &amp; Pengenalan Wajah</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="office_latitude" label="Latitude kantor" inputmode="decimal" x-model="lat" required />
            <x-field name="office_longitude" label="Longitude kantor" inputmode="decimal" x-model="lng" required />
        </div>
        <button type="button" class="btn-secondary" @click="locate()" :disabled="loading">
            <span x-text="loading ? 'Mencari lokasi…' : 'Ambil Lokasi Saat Ini'"></span>
        </button>
        <p x-cloak x-show="message" x-text="message" class="text-sm text-slate-600"></p>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="max_radius_meters" label="Radius GPS (meter, 0 = nonaktif)" type="number" min="0" :value="$settings['max_radius_meters']" required />
            <x-field name="face_match_threshold" label="Ambang batas wajah (makin kecil makin ketat)" type="number" step="0.01" min="0.2" max="0.7" :value="$settings['face_match_threshold']" required />
        </div>
    </section>

    <section class="card space-y-3">
        <h2 class="font-bold">Keamanan Presensi</h2>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="liveness_enabled" value="1" class="mt-1" @checked(old('_token') ? old('liveness_enabled') : $settings['liveness_enabled'] === '1')>
            <span><strong>Tantangan gerak kepala.</strong> Pegawai diminta menengok ke arah acak sebelum presensi diterima.</span>
        </label>
        <x-field name="max_gps_accuracy_meters" label="Ketelitian GPS terburuk yang diterima (meter, 0 = nonaktif)" type="number" min="0" :value="$settings['max_gps_accuracy_meters']" required />
        <div>
            <label for="office_ip_allowlist" class="label">IP publik jaringan kantor (kosong = nonaktif)</label>
            <textarea id="office_ip_allowlist" name="office_ip_allowlist" rows="2" class="input" placeholder="contoh: 203.0.113.10 atau 203.0.113.0/29">{{ old('office_ip_allowlist', $settings['office_ip_allowlist']) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">IP Anda saat ini: <strong>{{ $currentIp }}</strong>. Isi hanya jika kantor memakai IP publik tetap.</p>
        </div>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" name="require_registered_device" value="1" class="mt-1" @checked(old('_token') ? old('require_registered_device') : $settings['require_registered_device'] === '1')>
            <span><strong>Wajib perangkat meja piket.</strong> Presensi hanya diterima dari perangkat terdaftar di bawah.</span>
        </label>
        <p class="text-xs text-slate-500">Pegawai berstatus Dinas Luar dikecualikan dari kunci GPS, jaringan, dan perangkat.</p>
    </section>

    <section class="card grid gap-3 sm:grid-cols-2">
        <h2 class="font-bold sm:col-span-2">Pejabat Penandatangan Laporan</h2>
        <x-field name="head_of_agency_name" label="Nama Kepala Dinas" :value="$settings['head_of_agency_name']" required />
        <x-field name="head_of_agency_nip" label="NIP Kepala Dinas" :value="$settings['head_of_agency_nip']" />
        <x-field name="hr_officer_name" label="Nama Kasubbag Umum & Kepegawaian" :value="$settings['hr_officer_name']" required />
        <x-field name="hr_officer_nip" label="NIP Kasubbag" :value="$settings['hr_officer_nip']" />
    </section>

    <button class="btn-primary">Simpan Pengaturan</button>
</form>

<section class="card max-w-3xl space-y-3">
    <h2 class="font-bold">Perangkat Meja Piket</h2>
    <p class="text-sm text-slate-600">Buka halaman ini <strong>dari tablet/HP piket</strong>, daftarkan, lalu keluar dari akun admin. Menghapus data browser akan membatalkan pendaftaran.</p>

    @forelse ($devices as $device)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
            <div>
                <p class="font-medium">{{ $device->name }}
                    @if ($currentDevice?->is($device))
                        <span class="badge bg-emerald-100 text-emerald-800">Perangkat ini</span>
                    @endif
                </p>
                <p class="text-xs text-slate-500">Terakhir dipakai: {{ $device->last_used_at?->translatedFormat('j M Y H:i') ?? 'belum pernah' }}</p>
            </div>
            <form method="POST" action="{{ route('admin.devices.destroy', $device) }}" onsubmit="return confirm('Hapus perangkat ini?')">
                @csrf
                @method('DELETE')
                <button class="btn-danger">Hapus</button>
            </form>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada perangkat terdaftar.</p>
    @endforelse

    <form method="POST" action="{{ route('admin.devices.store') }}" class="flex flex-wrap items-end gap-2">
        @csrf
        <div class="min-w-48 flex-1"><x-field name="device_name" label="Nama perangkat" placeholder="Tablet Resepsionis" required /></div>
        <button class="btn-secondary">Daftarkan Perangkat Ini</button>
    </form>
</section>
@endsection

@push('scripts')
<script>
    function officeLocation(lat, lng) {
        return {
            lat, lng, loading: false, message: '',
            locate() {
                if (!navigator.geolocation) {
                    this.message = 'Browser tidak mendukung GPS.';
                    return;
                }
                this.loading = true;
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.lat = position.coords.latitude.toFixed(7);
                        this.lng = position.coords.longitude.toFixed(7);
                        this.message = `Lokasi diambil (akurasi ± ${Math.round(position.coords.accuracy)} m). Jangan lupa simpan.`;
                        this.loading = false;
                    },
                    (error) => {
                        this.message = `Gagal mengambil lokasi: ${error.message}`;
                        this.loading = false;
                    },
                    { enableHighAccuracy: true, timeout: 15000 },
                );
            },
        };
    }
</script>
@endpush

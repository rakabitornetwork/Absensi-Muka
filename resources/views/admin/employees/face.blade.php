@extends('layouts.admin')

@section('title', 'Rekam Wajah: '.$employee->name)

@section('actions')
    <a href="{{ route('admin.employees.index') }}" class="btn-secondary">Kembali</a>
@endsection

@section('content')
<div x-data="faceEnrollment({
        modelsUrl: @js(asset('models')),
        photoUrl: @js($employee->photo_path ? route('admin.files.show', $employee->photo_path) : null),
    })" class="grid max-w-4xl gap-4 lg:grid-cols-2">

    <section class="card space-y-3">
        <h2 class="font-bold">Opsi 1 — Kamera (3 sampel)</h2>
        <div class="relative aspect-[3/4] overflow-hidden rounded-lg bg-slate-900">
            <video x-ref="video" playsinline muted class="size-full object-cover" :class="facing === 'user' && '-scale-x-100'"></video>
            <div class="pointer-events-none absolute inset-x-[18%] inset-y-[14%] rounded-[50%] border-4 border-dashed border-white/70"></div>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn-secondary" @click="openCamera()" :disabled="busy">Buka Kamera</button>
            <button type="button" class="btn-secondary" @click="switchCamera()" :disabled="busy || !cameraOn">Ganti Kamera</button>
            <button type="button" class="btn-primary" @click="capture()" :disabled="busy || !cameraOn || samples.length >= 3">
                <span x-text="`Ambil Sampel (${samples.length}/3)`">Ambil Sampel</span>
            </button>
        </div>
    </section>

    <section class="space-y-4">
        <div class="card space-y-3">
            <h2 class="font-bold">Opsi 2 — Pas foto</h2>
            <input type="file" x-ref="file" accept="image/png,image/jpeg,image/webp" class="input" @change="fromFile()" :disabled="busy">
            <template x-if="photoUrl">
                <button type="button" class="btn-secondary" @click="fromStoredPhoto()" :disabled="busy">Gunakan pas foto tersimpan</button>
            </template>
        </div>

        <div class="card space-y-3">
            <p role="status" class="text-sm font-medium" x-text="status"></p>
            <form method="POST" action="{{ route('admin.employees.face.update', $employee) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2">
                @csrf
                @method('PUT')
                <input type="hidden" name="descriptor" :value="descriptor ? JSON.stringify(descriptor) : ''">
                <input type="file" name="photo" x-ref="upload" class="hidden">
                <button class="btn-primary" :disabled="!descriptor">Simpan Data Wajah</button>
                <button type="button" class="btn-secondary" @click="reset()" :disabled="busy">Ulangi</button>
            </form>
        </div>

        @if ($employee->hasFace())
            <form method="POST" action="{{ route('admin.employees.face.destroy', $employee) }}" class="card" onsubmit="return confirm('Hapus data wajah pegawai ini?')">
                @csrf
                @method('DELETE')
                <p class="mb-2 text-sm text-emerald-700">Wajah sudah terdaftar. Menyimpan lagi akan menggantinya.</p>
                <button class="btn-danger">Hapus Data Wajah</button>
            </form>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<x-face-scripts />
<script>
    function faceEnrollment({ modelsUrl, photoUrl }) {
        return {
            photoUrl, facing: 'user', cameraOn: false, busy: false, samples: [], descriptor: null,
            status: 'Pilih salah satu cara perekaman.',

            async run(task) {
                this.busy = true;
                try {
                    this.status = 'Memuat model wajah…';
                    await FaceKit.loadModels(modelsUrl);
                    await task();
                } catch (error) {
                    this.status = `Gagal: ${error.message}`;
                } finally {
                    this.busy = false;
                }
            },

            openCamera() {
                return this.run(async () => {
                    await FaceKit.startCamera(this.$refs.video, this.facing);
                    this.cameraOn = true;
                    this.status = 'Posisikan wajah di dalam bingkai, lalu ambil sampel.';
                });
            },

            switchCamera() {
                this.facing = this.facing === 'user' ? 'environment' : 'user';
                return this.openCamera();
            },

            capture() {
                return this.run(async () => {
                    this.status = 'Memindai…';
                    const result = await FaceKit.detect(this.$refs.video);
                    if (!result) {
                        this.status = 'Wajah tidak terdeteksi. Perbaiki pencahayaan lalu coba lagi.';
                        return;
                    }
                    // A new sample series replaces anything taken from a photo.
                    this.$refs.upload.value = '';
                    this.samples.push(Array.from(result.descriptor));
                    if (this.samples.length < 3) {
                        this.descriptor = null;
                        this.status = `Sampel ${this.samples.length} tersimpan. Ambil lagi dengan sedikit mengubah sudut wajah.`;
                        return;
                    }
                    this.descriptor = this.samples[0].map((_, i) => this.samples.reduce((sum, s) => sum + s[i], 0) / this.samples.length);
                    FaceKit.stopCamera(this.$refs.video);
                    this.cameraOn = false;
                    this.status = '3 sampel lengkap. Tekan "Simpan Data Wajah".';
                });
            },

            async extract(source) {
                const image = await faceapi.bufferToImage(source);
                const result = await FaceKit.detect(image, 512);
                this.samples = [];
                this.descriptor = result ? Array.from(result.descriptor) : null;
                this.status = result
                    ? 'Wajah ditemukan pada foto. Tekan "Simpan Data Wajah".'
                    : 'Wajah tidak ditemukan pada foto. Gunakan foto yang jelas dan menghadap depan.';
                return Boolean(result);
            },

            fromFile() {
                const file = this.$refs.file.files[0];
                if (!file) {
                    return;
                }
                return this.run(async () => {
                    this.$refs.upload.value = '';
                    if (await this.extract(file)) {
                        // Also keep this picture as the employee's pas foto.
                        const transfer = new DataTransfer();
                        transfer.items.add(file);
                        this.$refs.upload.files = transfer.files;
                    }
                });
            },

            fromStoredPhoto() {
                return this.run(async () => {
                    this.$refs.upload.value = '';
                    await this.extract(await (await fetch(this.photoUrl)).blob());
                });
            },

            reset() {
                this.samples = [];
                this.descriptor = null;
                this.$refs.file.value = '';
                this.$refs.upload.value = '';
                this.status = 'Pilih salah satu cara perekaman.';
            },
        };
    }
</script>
@endpush

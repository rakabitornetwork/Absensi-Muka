@extends('layouts.base')

@section('title', 'Presensi Wajah')

@section('body')
<div x-data="kiosk({
        modelsUrl: @js(asset('models')),
        identifyUrl: @js(route('kiosk.identify')),
        storeUrl: @js(route('kiosk.store')),
        challengeUrl: @js(route('kiosk.challenge')),
        liveness: @js($instansi['liveness_enabled'] === '1'),
        maxFrontYaw: @js(\App\Services\LivenessChallenge::MAX_FRONT_YAW),
        minTurnYaw: @js(\App\Services\LivenessChallenge::MIN_TURN_YAW),
        office: { lat: {{ (float) $instansi['office_latitude'] }}, lng: {{ (float) $instansi['office_longitude'] }} },
        maxRadius: {{ (int) $instansi['max_radius_meters'] }},
        serverTime: {{ now()->getTimestampMs() }},
    })" class="mx-auto flex min-h-screen max-w-md flex-col bg-white shadow-lg">

    <header class="bg-blue-950 px-4 py-4 text-center text-white">
        @if ($instansi['agency_logo'])
            <img src="{{ asset('storage/'.$instansi['agency_logo']) }}" alt="Logo" class="mx-auto mb-2 h-14 w-auto">
        @endif
        <p class="text-xs tracking-wide text-blue-200 uppercase">{{ $instansi['government_name'] }}</p>
        <h1 class="text-lg font-extrabold uppercase">{{ $instansi['agency_name'] }}</h1>
        <p class="mt-2 font-display text-3xl font-bold tabular-nums"><span x-text="clock">--:--:--</span> <span class="text-base">WIB</span></p>
        <p class="text-sm text-blue-100">{{ now()->translatedFormat('l, j F Y') }}</p>
    </header>

    <main class="flex-1 space-y-3 p-4">
        @if ($holiday)
            <p class="rounded-lg bg-amber-100 px-3 py-2 text-center text-sm font-semibold text-amber-900">Hari libur: {{ $holiday }}</p>
        @endif

        <p role="status" class="rounded-lg px-3 py-2 text-center text-sm font-semibold"
            :class="{ 'bg-emerald-100 text-emerald-800': gps.ok === true, 'bg-red-100 text-red-800': gps.ok === false, 'bg-slate-100 text-slate-600': gps.ok === null }"
            x-text="gps.text">Mencari lokasi GPS…</p>

        <div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-slate-900">
            <video x-ref="video" playsinline muted class="size-full object-cover" :class="facing === 'user' && '-scale-x-100'"></video>
            <div class="pointer-events-none absolute inset-x-[16%] inset-y-[13%] rounded-[50%] border-4 transition"
                :class="faceFound ? 'border-emerald-400' : 'border-dashed border-white/70'"></div>
            <p class="absolute inset-x-0 bottom-0 bg-black/60 px-3 py-2 text-center text-sm text-white" x-text="cameraStatus"></p>
            <p x-cloak x-show="instruction" x-text="instruction" role="alert" class="absolute inset-x-3 top-12 rounded-xl bg-amber-400 px-3 py-3 text-center text-lg font-extrabold text-slate-900"></p>
            <button type="button" @click="switchCamera()" class="absolute top-2 right-2 rounded-full bg-black/60 px-3 py-1.5 text-xs font-semibold text-white">Ganti Kamera</button>
        </div>

        <template x-if="cameraError">
            <button type="button" class="btn-secondary w-full" @click="startCamera()">Coba Nyalakan Kamera Lagi</button>
        </template>

        <div x-cloak x-show="person" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
            <p class="font-display text-base font-bold" x-text="person?.name"></p>
            <p class="text-sm text-slate-600" x-text="[person?.position, person?.division].filter(Boolean).join(' · ')"></p>
            <p class="mt-1 text-sm">
                Masuk: <strong x-text="person?.clock_in ?? '—'"></strong> ·
                Pulang: <strong x-text="person?.clock_out ?? '—'"></strong>
                <span x-show="person?.status" x-text="`(${person?.status})`"></span>
            </p>
        </div>

        <div x-cloak x-show="result" role="alert" class="rounded-xl p-3 text-center text-sm font-semibold"
            :class="result?.ok ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'">
            <p x-show="result?.name" class="text-base" x-text="result?.name"></p>
            <p x-text="result?.message"></p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <button type="button" class="btn bg-emerald-600 py-4 text-base text-white hover:bg-emerald-700" @click="submit('in')" :disabled="!faceFound || submitting">Presensi Masuk</button>
            <button type="button" class="btn bg-blue-800 py-4 text-base text-white hover:bg-blue-900" @click="submit('out')" :disabled="!faceFound || submitting">Presensi Pulang</button>
        </div>
    </main>

    <footer class="border-t border-slate-100 px-4 py-3 text-center text-xs text-slate-500">
        <p>{{ $instansi['agency_address'] }}</p>
        <a href="{{ route('login') }}" class="text-blue-800 hover:underline">Login Admin</a>
    </footer>
</div>
@endsection

@push('scripts')
<x-face-scripts />
<script>
    function kiosk(config) {
        return {
            clock: '--:--:--', facing: 'user', faceFound: false, submitting: false, cameraError: false,
            cameraStatus: 'Menyiapkan kamera…', instruction: '', person: null, result: null,
            gps: { ok: null, text: 'Mencari lokasi GPS…', coords: null },
            timer: null, lastIdentify: 0, lastSeen: 0,

            init() {
                // The clock follows the server, not the phone, and is always shown in WIB.
                const offset = config.serverTime - Date.now();
                const format = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit' });
                const tick = () => { this.clock = format.format(new Date(Date.now() + offset)); };
                tick();
                setInterval(tick, 1000);

                this.watchLocation();
                // Wait for the deferred face-api script.
                document.readyState === 'complete' ? this.startCamera() : window.addEventListener('load', () => this.startCamera(), { once: true });
            },

            watchLocation() {
                if (!navigator.geolocation) {
                    this.gps = { ok: false, text: 'Perangkat tidak mendukung GPS.', coords: null };
                    return;
                }
                const options = { enableHighAccuracy: true, timeout: 20000, maximumAge: 5000 };
                const success = ({ coords }) => this.updateLocation(coords);
                const failure = (error) => {
                    if (!this.gps.coords) {
                        this.gps = { ok: false, coords: null, text: error.code === 1 ? 'Izin lokasi ditolak. Aktifkan GPS di pengaturan browser.' : 'Lokasi GPS belum terbaca.' };
                    }
                };
                navigator.geolocation.getCurrentPosition(success, failure, options);
                navigator.geolocation.watchPosition(success, failure, options);
            },

            updateLocation({ latitude, longitude, accuracy }) {
                const rad = (deg) => (deg * Math.PI) / 180;
                const a = Math.sin(rad(config.office.lat - latitude) / 2) ** 2
                    + Math.cos(rad(latitude)) * Math.cos(rad(config.office.lat)) * Math.sin(rad(config.office.lng - longitude) / 2) ** 2;
                const distance = Math.round(6371000 * 2 * Math.asin(Math.min(1, Math.sqrt(a))));
                const inside = config.maxRadius === 0 || distance <= config.maxRadius;

                this.gps = {
                    ok: inside,
                    coords: { latitude, longitude, accuracy },
                    text: `Jarak Anda dari kantor: ${distance} meter (${config.maxRadius === 0 ? 'Kunci GPS nonaktif' : inside ? 'Dalam Area Kantor' : 'Di Luar Area Kantor'})`,
                };
            },

            async startCamera() {
                clearTimeout(this.timer);
                this.cameraError = false;
                try {
                    this.cameraStatus = 'Memuat model wajah…';
                    await FaceKit.loadModels(config.modelsUrl);
                    await FaceKit.startCamera(this.$refs.video, this.facing);
                    this.cameraStatus = 'Posisikan wajah di dalam bingkai';
                    this.schedule();
                } catch (error) {
                    this.cameraError = true;
                    this.cameraStatus = error.name === 'NotAllowedError' ? 'Izin kamera ditolak.' : error.message;
                }
            },

            switchCamera() {
                this.facing = this.facing === 'user' ? 'environment' : 'user';
                return this.startCamera();
            },

            schedule() {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.scan(), 400);
            },

            async scan() {
                const video = this.$refs.video;
                try {
                    if (!this.submitting && !document.hidden && video.readyState >= 2) {
                        const face = await FaceKit.detect(video);
                        this.faceFound = Boolean(face);

                        if (face) {
                            this.lastSeen = Date.now();
                            this.cameraStatus = 'Wajah terdeteksi';
                            if (Date.now() - this.lastIdentify > 2000) {
                                this.lastIdentify = Date.now();
                                await this.identify(face.descriptor);
                            }
                        } else if (Date.now() - this.lastSeen > 2000) {
                            this.person = null;
                            this.lastIdentify = 0;
                            this.cameraStatus = 'Posisikan wajah di dalam bingkai';
                        }
                    }
                } catch (error) {
                    this.cameraStatus = 'Pemindaian bermasalah, mencoba lagi…';
                }
                this.schedule();
            },

            async post(url, body) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(body),
                });

                // The session expired while the page stayed open.
                if (response.status === 419) {
                    window.location.reload();
                }
                if (response.status === 429) {
                    throw new Error('Terlalu banyak permintaan. Tunggu sebentar.');
                }

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data.message ?? 'Server bermasalah. Coba lagi.');
                }

                return data;
            },

            async identify(descriptor) {
                try {
                    const data = await this.post(config.identifyUrl, { descriptor: Array.from(descriptor) });
                    this.person = data.matched ? data : null;
                    if (!data.matched) {
                        this.cameraStatus = 'Wajah belum dikenali';
                    }
                } catch (error) {
                    this.cameraStatus = error.message;
                }
            },

            /** Keep scanning until a frame satisfies `accept`, or give up. */
            async waitForFace(accept, failureMessage, seconds = 12) {
                const deadline = Date.now() + seconds * 1000;
                while (Date.now() < deadline) {
                    const face = await FaceKit.detect(this.$refs.video);
                    const yaw = face ? FaceKit.yaw(face) : null;
                    if (face && accept(yaw)) {
                        return { descriptor: Array.from(face.descriptor), yaw };
                    }
                    await new Promise((resolve) => setTimeout(resolve, 150));
                }
                throw new Error(failureMessage);
            },

            async submit(type) {
                this.submitting = true;
                this.result = null;
                try {
                    const challenge = config.liveness ? await this.post(config.challengeUrl, {}) : null;

                    if (challenge) {
                        this.instruction = 'Hadap lurus ke kamera';
                    }
                    // Fresh frame at the moment of pressing, so the photo and descriptor belong together.
                    const front = await this.waitForFace(
                        (yaw) => !challenge || Math.abs(yaw) <= config.maxFrontYaw,
                        'Wajah tidak terdeteksi menghadap lurus. Coba lagi.',
                    );
                    const payload = {
                        type,
                        descriptor: front.descriptor,
                        photo: FaceKit.snapshot(this.$refs.video),
                        latitude: this.gps.coords?.latitude ?? null,
                        longitude: this.gps.coords?.longitude ?? null,
                        accuracy: this.gps.coords?.accuracy ?? null,
                    };

                    if (challenge) {
                        const sign = challenge.direction === 'left' ? 1 : -1;
                        this.instruction = challenge.direction === 'left' ? '⬅ Tengok ke KIRI Anda' : 'Tengok ke KANAN Anda ➡';
                        // A little beyond the server's minimum, so rounding never fails a real turn.
                        const turned = await this.waitForFace(
                            (yaw) => yaw * sign >= config.minTurnYaw + 0.01,
                            'Gerakan kepala tidak terdeteksi. Coba lagi.',
                        );
                        Object.assign(payload, {
                            challenge: challenge.token,
                            front_yaw: front.yaw,
                            turn_yaw: turned.yaw,
                            turn_descriptor: turned.descriptor,
                        });
                    }

                    this.instruction = '';
                    const data = await this.post(config.storeUrl, payload);
                    this.result = { ok: true, ...data };
                    this.person = null;
                } catch (error) {
                    this.result = { ok: false, message: error.message };
                }
                this.instruction = '';
                this.submitting = false;
                const shown = this.result;
                setTimeout(() => { if (this.result === shown) { this.result = null; } }, 8000);
            },
        };
    }
</script>
@endpush

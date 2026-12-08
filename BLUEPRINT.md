# MASTER PROMPT: SISTEM ABSENSI WAJAH PEGAWAI HONORER (NON-ASN) DINAS PEMERINTAHAN

Bertindaklah sebagai Senior Full-Stack Laravel Developer. Bangun aplikasi web **Sistem Absensi Pengenalan Wajah (Face Recognition Attendance)** khusus untuk **Pegawai Honorer / Tenaga Non-ASN / THL di Lingkungan Dinas Pemerintahan Indonesia**, lengkap, siap produksi, mobile-first (optimal diakses lewat HP pegawai), dan tanpa proses build Node.js di server.

---

## 1. Gambaran Umum & Konteks Kedinasan
Aplikasi ini digunakan oleh pegawai honorer di instansi/dinas pemerintahan untuk melakukan presensi **Apel/Masuk Pagi** dan **Pulang Kerja** langsung melalui browser HP masing-masing (atau tablet/HP di meja piket/resepsionis) menggunakan pengenalan wajah (*face recognition*) dan validasi titik koordinat GPS kantor dinas (*geofencing*).

Sistem mencakup panel Admin Kepegawaian (Subbag Umum & Kepegawaian) untuk mengelola data pegawai honorer, bidang/seksi, jadwal kerja ASN/Non-ASN (Senin–Kamis & Jumat), kalender hari libur nasional/cuti bersama, pengajuan izin/sakit/dinas luar, serta cetak rekapitulasi absensi bulanan resmi lengkap dengan kolom tanda tangan Kepala Dinas / Kasubbag Kepegawaian untuk dasar pencairan honorarium bulanan.

---

## 2. Tech Stack & Arsitektur (Tanpa Build Node.js di Server)
- **Backend:** Laravel (versi terbaru yang terpasang di project) + SQLite (`database/database.sqlite`).
- **Frontend:** Laravel Blade + Tailwind CSS (via CDN) + Alpine.js (via CDN). **Jangan gunakan Vite (`@vite`), React, Vue, atau `npm run build`** di dalam kode Blade maupun alur deployment karena aplikasi akan langsung di-deploy ke VPS yang tidak menjalankan proses build Node.js.
- **Face Recognition Engine (Mobile-Optimized Client-Side CDN):**
  - Gunakan `@vladmandic/face-api` (atau `face-api.js`) via CDN dengan model ringan khusus perangkat HP: **`tinyFaceDetector`**, **`faceLandmark68TinyNet`**, dan **`faceRecognitionNet`** yang disimpan secara lokal di `public/models/` agar pemuatan cepat dan ringan di browser HP pegawai.
  - Gunakan kamera depan (`facingMode: 'user'`) secara default dengan efek cermin (`scaleX(-1)`), tombol ganti kamera (`user` ↔ `environment`), dan interval pemindaian `400ms` agar hemat baterai dan tidak lag.
- **Ikon & Font:** Gunakan Lucide Icons (`https://unpkg.com/lucide@latest`) atau inline SVG dan Google Fonts (`Plus Jakarta Sans` & `Inter`).
- **Autentikasi:** Sistem login manual berbasis Blade Session Auth (`Auth::attempt`) khusus akses Admin Kepegawaian (tanpa fitur registrasi publik, tanpa Breeze/Jetstream yang bergantung pada Vite).
- **Penyimpanan Media:** Laravel Storage (`public` disk via `php artisan storage:link`) untuk menyimpan pas foto pegawai, logo pemda/dinas, bukti surat izin/sakit/SPT (Surat Perintah Tugas), dan foto *snapshot* tangkapan kamera saat presensi.

---

## 3. Akun Default Admin (Seeder)
Buat `DatabaseSeeder` yang otomatis membuat akun Admin Kepegawaian utama:
- **Nama:** Admin Kepegawaian
- **Email:** `amon@teslatech.my.id`
- **Password:** `gantengmax` (di-hash dengan `Hash::make()`)

---

## 4. Struktur Database (SQLite Migrations)
Rancang migrasi dan relasi Eloquent yang sesuai struktur dinas pemerintahan:

1. **`users`** (Admin Kepegawaian / Operator Dinas)
   - `id`, `name`, `email` (unique), `password`, `remember_token`, `timestamps`.

2. **`divisions`** (Bidang / Sekretariat / UPTD)
   - `id`, `name` (misal: Sekretariat, Bidang Pelayanan, Bidang Teknis, UPTD), `code` (nullable), `timestamps`.

3. **`work_schedules`** (Jadwal Jam Kerja Kedinasan)
   - `id`, `name` (misal: Jam Kerja Reguler Dinas, Shift Piket),
   - `mon_thu_in` (time, default `07:30:00`), `mon_thu_out` (time, default `16:00:00`),
   - `fri_in` (time, default `07:30:00`), `fri_out` (time, default `16:30:00`),
   - `sat_sun_work` (boolean, default `false` — khusus jika ada shift piket akhir pekan),
   - `late_tolerance_minutes` (integer, default `15`),
   - `timestamps`.

4. **`employees`** (Data Pegawai Honorer / Non-ASN)
   - `id`, `nik` (string 16 digit, unique), `registration_number` (Nomor Induk Honorer / THL, nullable), `name` (lengkap dengan gelar), `gender` (`L`/`P`), `phone` (nomor WhatsApp), `division_id` (foreignId nullable), `work_schedule_id` (foreignId nullable), `position` (Jabatan / Tugas, misal: Pengadministrasi Umum, Operator Layanan, Pramu Bakti, Satpol PP/Keamanan), `employment_type` (string, default `Tenaga Honorer / Non-ASN`), `photo_path` (nullable), `face_descriptor` (longText / JSON array 128-float hasil ekstraksi wajah), `is_active` (boolean, default `true`), `timestamps`.

5. **`attendances`** (Log Presensi Harian)
   - `id`, `employee_id` (foreignId cascadeOnDelete), `date` (date, indexed),
   - `clock_in` (datetime nullable), `clock_out` (datetime nullable),
   - `clock_in_photo` (string nullable), `clock_out_photo` (string nullable),
   - `clock_in_confidence` (float nullable), `clock_out_confidence` (float nullable),
   - `clock_in_lat` (decimal 10,7 nullable), `clock_in_lng` (decimal 10,7 nullable), `clock_in_distance_meters` (integer nullable),
   - `clock_out_lat` (decimal 10,7 nullable), `clock_out_lng` (decimal 10,7 nullable), `clock_out_distance_meters` (integer nullable),
   - `late_minutes` (integer, default `0` — menghitung keterlambatan dalam menit untuk rekap potongan/evaluasi),
   - `early_leave_minutes` (integer, default `0` — menghitung pulang cepat),
   - `status` (enum/string: `hadir`, `terlambat`, `dinas_luar`, `izin`, `sakit`, `cuti`, `alpha`),
   - `attachment_path` (string nullable — untuk bukti surat dokter / Surat Perintah Tugas dinas luar),
   - `notes` (text nullable),
   - `timestamps`.

6. **`holidays`** (Kalender Hari Libur Nasional & Cuti Bersama)
   - `id`, `date` (date, unique), `name` (misal: Hari Raya Idul Fitri, HUT RI), `timestamps`.

7. **`settings`** (Identitas Instansi & Pengaturan Geofencing)
   - `id`, `key` (unique), `value` (text nullable), `timestamps`.
   - Seed pengaturan default kedinasan:
     - `government_name`: `"PEMERINTAH KABUPATEN / KOTA ..."`
     - `agency_name`: `"DINAS ..."`
     - `agency_address`: `"Jl. ..."`
     - `agency_logo`: `null`
     - `office_latitude`: `"-6.3265000"`
     - `office_longitude`: `"108.3200000"`
     - `max_radius_meters`: `"100"` (jarak maksimal dari titik kantor dinas; `0` untuk menonaktifkan kunci GPS)
     - `face_match_threshold`: `"0.45"`
     - `head_of_agency_name`: `"Nama Kepala Dinas, S.Sos., M.Si."`
     - `head_of_agency_nip`: `"19750101 200003 1 001"`
     - `hr_officer_name`: `"Nama Kasubbag Umum & Kepegawaian"`
     - `hr_officer_nip`: `"19820510 200801 1 005"`

---

## 5. Fitur Utama & Alur Pengguna

### A. Halaman Utama Presensi Mobile / Kiosk (`/`)
- Tampilan bersih ber nuansa instansi pemerintahan (menampilkan Kop/Nama Dinas & Logo Pemda, jam digital real-time WIB, serta tanggal format Indonesia misal: *Selasa, 8 Desember 2026*).
- **Pengecekan Lokasi GPS Otomatis (Geofencing):**
  - Saat halaman dibuka di HP pegawai, langsung meminta izin GPS (`navigator.geolocation.getCurrentPosition` dengan `enableHighAccuracy: true`) dan menampilkan status jarak secara live: *"Jarak Anda dari kantor: 24 meter (Dalam Area Kantor)"* atau peringatan merah jika di luar radius.
- **Live Camera HP & Pemindaian Wajah:**
  - Kamera depan menyala otomatis dengan bingkai panduan wajah (*face frame guide*).
  - Mendeteksi wajah secara otomatis di browser, mencocokkan descriptor wajah dengan data pegawai aktif, lalu menampilkan kartu konfirmasi identitas sebelum submit (atau langsung proses saat tombol **Presensi Masuk** / **Presensi Pulang** ditekan).
- **Validasi Backend Ketat:**
  1. Cek apakah hari ini tanggal merah (`holidays`) atau akhir pekan (jika `sat_sun_work == false`).
  2. Hitung jarak koordinat HP ke koordinat kantor dinas dengan rumus **Haversine** di backend; tolak jika melebihi `max_radius_meters` (kecuali mode Dinas Luar).
  3. Cocokkan skor kemiripan wajah (`face_match_threshold`).
  4. Simpan foto *snapshot* kamera ke `storage/app/public/attendances/YYYY-MM-DD/`.
  5. Otomatis bedakan jadwal Senin–Kamis vs Jumat saat menghitung status `hadir` / `terlambat` dan jumlah `late_minutes`.

### B. Autentikasi Admin (`/login` & `/logout`)
- Halaman login resmi Admin Kepegawaian berbasis Blade Session Auth (`Auth::attempt`), tanpa registrasi publik.

### C. Panel Admin Kepegawaian (`/admin/*`)
1. **Dashboard Kepegawaian (`/admin/dashboard`):**
   - Kartu statistik hari ini: Total Pegawai Honorer Aktif, Hadir Tepat Waktu, Terlambat, Dinas Luar/Izin/Sakit, dan Belum Presensi.
   - Daftar presensi masuk/pulang terbaru hari ini lengkap dengan foto bukti kamera, jam, selisih menit keterlambatan, dan jarak GPS (meter).
2. **Manajemen Pegawai Honorer & Pendaftaran Wajah (`/admin/employees`):**
   - CRUD data pegawai honorer (NIK, No. Registrasi Honorer, Nama, Jabatan, Bidang/UPTD, Jadwal Kerja, No. WA, Pas Foto).
   - **Modul Rekam Wajah (*Face Enrollment*):** Mendukung rekam wajah langsung lewat kamera HP/laptop (mengambil 3 sampel wajah lalu menghitung rata-rata 128D descriptor) maupun unggah pas foto jelas untuk diekstrak descriptor-nya otomatis.
   - Status badge di tabel: **"Wajah Terdaftar"** vs **"Belum Rekam Wajah"**.
3. **Manajemen Bidang, Jadwal Kerja & Hari Libur (`/admin/divisions`, `/admin/schedules`, `/admin/holidays`):**
   - Kelola daftar Bidang/Seksi/UPTD.
   - Kelola jam masuk & pulang Senin–Kamis serta khusus hari Jumat.
   - Kelola daftar tanggal merah / libur nasional / cuti bersama agar tidak dihitung `alpha` pada rekap bulanan.
4. **Data Presensi & Input Izin / Dinas Luar (`/admin/attendances`):**
   - Filter per tanggal, bulan, Bidang, pegawai, dan status.
   - Modal detail bukti presensi: menampilkan foto selfie *Clock In* & *Clock Out*, titik jarak GPS dari kantor, dan skor kecocokan wajah.
   - Form input/koreksi status (`dinas_luar`, `izin`, `sakit`, `cuti`) beserta upload bukti surat dokter / Surat Perintah Tugas (SPT).
5. **Laporan & Cetak Rekapitulasi Kedinasan (`/admin/reports`):**
   - **Rekapitulasi Bulanan Per Pegawai:** Menghitung otomatis jumlah hari kerja efektif dalam bulan terpilih (dikurangi Sabtu/Minggu & `holidays`), total **Hadir**, **Terlambat (kali & total menit)**, **Dinas Luar**, **Izin**, **Sakit**, **Alpha**, serta **Persentase Kehadiran (%)**.
   - **Cetak Laporan Resmi (Print-Ready A4 Landscape):** Dilengkapi Kop Surat Dinas (Nama Pemda, Nama Dinas, Alamat, Logo), tabel rekapitulasi rapi, dan **Blok Tanda Tangan Mengetahui Kepala Dinas & Kasubbag Umum/Kepegawaian** (NIP & Nama otomatis diambil dari pengaturan).
   - **Export Excel (.xls) / CSV** murni via PHP tanpa library tambahan.
6. **Pengaturan Instansi & Titik Koordinat (`/admin/settings`):**
   - Form pengaturan Kop Dinas, Logo Pemda/Dinas, Titik Koordinat Kantor (`latitude`, `longitude`) dengan tombol **"Ambil Lokasi Saat Ini"**, Radius GPS (meter), Ambang Batas Wajah, serta Nama & NIP Pejabat Penandatangan Laporan.

---

## 6. Standar Kode & Keamanan
- Pastikan `DB_CONNECTION=sqlite` dan file `database/database.sqlite` siap pakai.
- Gunakan `@csrf` dan validasi Form Request di seluruh endpoint.
- Sertakan perintah `curl` untuk mengunduh file bobot model `tiny_face_detector`, `face_landmark_68_tiny`, dan `face_recognition` ke `public/models/`.
- Tuliskan seluruh kode secara lengkap (Migrations, Models, Seeders, Controllers, Routes, dan Blade Views) tanpa placeholder atau kode yang dipotong.

---

## 7. Tahapan Eksekusi
Kerjakan secara bertahap dan laporkan progres setiap fase:
- **Fase 1:** Konfigurasi SQLite, Migrations kedinasan, Models & relasi, serta `DatabaseSeeder` (akun admin `amon@teslatech.my.id` & pengaturan default dinas).
- **Fase 2:** Sistem Login Admin (`/login`), Layout Admin Kepegawaian, serta CRUD Bidang, Jadwal Kerja (Senin–Kamis & Jumat), Kalender Libur, dan Pengaturan Instansi/GPS.
- **Fase 3:** CRUD Pegawai Honorer & Modul Pendaftaran Wajah (*Face Enrollment* optimal HP/Webcam).
- **Fase 4:** Halaman Presensi Mobile (`/`) dengan `tinyFaceDetector`, validasi GPS Haversine, dan penyimpanan foto snapshot.
- **Fase 5:** Dashboard Statistik, Input Izin/Dinas Luar, Rekap Bulanan, Export Excel/CSV, dan Cetak Laporan Resmi berkop surat dinas + TTD Pejabat.
# Absensi Muka Honorer

Sistem presensi pengenalan wajah untuk Pegawai Honorer / Tenaga Non-ASN / THL di lingkungan dinas. Pegawai presensi masuk dan pulang lewat browser HP dengan validasi wajah dan lokasi GPS; Admin Kepegawaian mengelola data dan mencetak rekap bulanan.

Dibangun dengan Laravel 13, SQLite, dan Blade. Tailwind, Alpine, face-api, dan Lucide dimuat dari CDN, jadi **server tidak memerlukan Node.js**.

## Kebutuhan server

- PHP 8.4.1 atau lebih baru, dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, `dom`, `xml`, `sodium` (dan `gd` untuk menjalankan test)
- Composer 2
- Apache (dengan `mod_rewrite`) atau Nginx
- Domain dengan **HTTPS**. Browser HP hanya mengizinkan kamera dan GPS lewat HTTPS.
- Di `php.ini`: `upload_max_filesize` minimal `4M` dan `post_max_size` minimal `8M`

## Deploy otomatis dengan `deploy.sh`

Cara tercepat di VPS. Jalankan sebagai user yang menjalankan PHP (bukan root):

```bash
# instalasi pertama (akan meminta kata sandi admin baru)
APP_URL=https://domain-anda.go.id ./deploy.sh

# pembaruan berikutnya
./deploy.sh
```

Jika user tersebut `www-data`: `sudo -u www-data ./deploy.sh`.

Skrip memeriksa kebutuhan server, mengambil kode terbaru (jika ada remote Git), memasang dependensi, mengunduh model wajah, mencadangkan database ke `database/backups/`, menjalankan migrasi, dan menyusun cache. Konfigurasi web server dan sertifikat HTTPS tetap dilakukan manual (lihat [Web server](#web-server)).

Jika skrip gagal di tengah pembaruan, aplikasi tetap dalam mode pemeliharaan sampai skrip berhasil dijalankan ulang atau `php artisan up` dijalankan.

## Instalasi manual

Salin atau clone kode ke server, lalu jalankan dari folder proyek:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env`:

```dotenv
APP_NAME="Absensi Dinas"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.go.id
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=sqlite
```

Siapkan database dan penyimpanan:

```bash
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

`storage/`, `bootstrap/cache/`, dan folder `database/` (beserta file SQLite-nya) harus bisa ditulis oleh user yang menjalankan PHP.

## Model pengenalan wajah

Jika folder `public/models/` belum berisi file model, unduh dengan:

```bash
mkdir -p public/models && cd public/models
BASE=https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model
for m in tiny_face_detector face_landmark_68_tiny face_recognition; do
  curl -fLO "$BASE/${m}_model-weights_manifest.json"
  curl -fLO "$BASE/${m}_model.bin"
done
cd ../..
```

## Web server

Arahkan *document root* ke folder `public/`, **bukan** folder proyek, agar `.env` dan database tidak bisa diakses dari luar.

Apache:

```apache
<VirtualHost *:443>
    ServerName domain-anda.go.id
    DocumentRoot /path/ke/proyek/public

    <Directory /path/ke/proyek/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Tambahkan konfigurasi SSL dan PHP-FPM sesuai server
</VirtualHost>
```

Nginx:

```nginx
server {
    listen 443 ssl;
    server_name domain-anda.go.id;
    root /path/ke/proyek/public;
    index index.php;
    client_max_body_size 8m;

    # Tambahkan ssl_certificate dan ssl_certificate_key

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
}
```

## Akun admin

Seeder membuat akun `amon@teslatech.my.id` dengan kata sandi awal yang tertulis di `database/seeders/DatabaseSeeder.php`. **Segera ganti** setelah instalasi:

```bash
php artisan tinker --execute 'App\Models\User::first()->update(["password" => "KATA-SANDI-BARU"]);'
```

Login admin ada di `/login`. Tidak ada pendaftaran akun publik.

## Pengaturan awal

1. **Pengaturan**: isi kop dinas, logo, titik koordinat kantor (tombol *Ambil Lokasi Saat Ini*), radius GPS, dan pejabat penandatangan.
2. **Bidang / UPTD**, **Jadwal Kerja**, dan **Hari Libur**: sesuaikan.
3. **Pegawai Honorer**: tambah pegawai, lalu rekam wajahnya.
4. Pegawai membuka halaman utama (`/`) untuk presensi.

## Lisensi pemakaian

Tanpa aktivasi, aplikasi berjalan sebagai **versi percobaan dengan maksimal 3 data pegawai** (aktif maupun nonaktif).

Untuk pemakaian tanpa batas:

1. Buka menu **Lisensi** dan salin **kode permintaan**.
2. Kirim kode tersebut ke [Teslatech Media Data](https://cv.teslatech.my.id).
3. Tempel **kode aktivasi** yang diterima, lalu klik **Aktifkan**.

Kode aktivasi hanya berlaku untuk satu instalasi, satu domain, dan satu **nama dinas**. Sebelum meminta kode, isi nama dinas yang benar di menu **Pengaturan** dan pastikan `APP_URL` di `.env` sudah benar.

Mengganti nama dinas, mengganti domain, atau memakai database baru memerlukan kode baru. Perbedaan huruf besar/kecil, spasi, dan tanda baca pada nama dinas diabaikan. Alamat, nama pemerintah daerah, logo, dan pengaturan lain bebas diubah.

## Keamanan presensi

Diatur di menu **Pengaturan**:

| Pengamanan | Awal | Keterangan |
|---|---|---|
| Tantangan gerak kepala | Aktif | Pegawai diminta menengok ke kiri atau kanan secara acak |
| Ketelitian GPS | 100 m | Sinyal yang lebih buruk ditolak; `0` untuk menonaktifkan |
| IP jaringan kantor | Nonaktif | Isi dengan IP publik tetap kantor |
| Wajib perangkat meja piket | Nonaktif | Daftarkan tablet/HP piket lebih dulu |

Mendaftarkan perangkat piket: login admin **dari perangkat tersebut**, klik **Daftarkan Perangkat Ini**, centang kewajibannya, simpan, lalu keluar dari akun admin.

Pas foto, foto presensi, dan surat izin disimpan di `storage/app/private/` dan hanya bisa dibuka admin yang login.

Jika server berada di belakang Cloudflare atau *reverse proxy*, konfigurasikan *trusted proxies* Laravel sebelum memakai kunci IP.

**Batasan:** tantangan gerak dan GPS diukur di browser, sehingga masih bisa dikelabui oleh pengguna yang paham teknis. Periksa foto bukti secara berkala sebelum rekap honor ditandatangani.

## Aturan perhitungan

- Datang dalam batas toleransi dihitung `hadir`; lewat toleransi dihitung `terlambat` sejak jam masuk.
- Presensi pulang memerlukan presensi masuk di hari yang sama. Shift yang melewati tengah malam belum didukung.
- Dinas luar dicatat admin lebih dulu. Pegawai tersebut dikecualikan dari kunci GPS, jaringan, dan perangkat.
- Alpha dihitung setelah hari berlalu, sejak pegawai terdaftar di sistem.
- Persentase kehadiran = (hadir + terlambat + dinas luar) ÷ hari kerja yang sudah terhitung.

## Memperbarui aplikasi

Cadangkan data lebih dulu, lalu setelah kode baru terpasang:

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

## Cadangan data

Cadangkan secara berkala tiga hal ini:

- `database/database.sqlite`
- `storage/app/` (foto, surat, dan logo)
- `.env`

## Pemecahan masalah

| Gejala | Penyebab umum |
|---|---|
| Kamera atau GPS tidak mau menyala | Situs tidak dibuka lewat HTTPS, atau izin ditolak di browser |
| Model wajah gagal dimuat | File di `public/models/` belum lengkap, atau CDN tidak bisa diakses |
| "Sinyal GPS belum akurat" | Berada di dalam gedung; naikkan batas ketelitian |
| Logo tidak tampil | `php artisan storage:link` belum dijalankan |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan optimize` lagi |

## Pengembangan dan pengujian

Memerlukan dependensi lengkap (`composer install` tanpa `--no-dev`):

```bash
php artisan config:clear
php artisan test --compact
```

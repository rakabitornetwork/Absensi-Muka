#!/usr/bin/env bash
#
# Instalasi pertama dan pembaruan di VPS. Aman dijalankan berulang kali.
#
#   ./deploy.sh                                     pembaruan
#   APP_URL=https://absen.dinas.go.id ./deploy.sh   instalasi pertama
#
# Jalankan sebagai user yang menjalankan PHP (bukan root), misalnya:
#   sudo -u www-data ./deploy.sh
#
# Variabel opsional:
#   PHP=php8.4      perintah PHP yang dipakai
#   SKIP_PULL=1     jangan jalankan git pull (kode diunggah manual)
#   KEEP_BACKUPS=14 jumlah cadangan database yang disimpan

set -Eeuo pipefail
umask 002

PHP="${PHP:-php}"
KEEP_BACKUPS="${KEEP_BACKUPS:-14}"
DATABASE=database/database.sqlite
MODELS_URL=https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model
MAINTENANCE=0

info() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33mPERHATIAN: %s\033[0m\n' "$*"; }
fail() { printf '\033[1;31mGAGAL: %s\033[0m\n' "$*" >&2; exit 1; }

on_error() {
    printf '\n\033[1;31mDeploy berhenti pada baris %s.\033[0m\n' "$1" >&2
    if [[ $MAINTENANCE == 1 ]]; then
        echo "Aplikasi masih dalam mode pemeliharaan. Perbaiki masalahnya lalu jalankan ulang," >&2
        echo "atau aktifkan kembali dengan: $PHP artisan up" >&2
    fi
}

check_requirements() {
    info "Memeriksa kebutuhan server"

    [[ $EUID -ne 0 ]] || fail "Jangan jalankan sebagai root. Contoh: sudo -u www-data ./deploy.sh"
    command -v "$PHP" >/dev/null || fail "PHP tidak ditemukan."
    command -v composer >/dev/null || fail "Composer tidak ditemukan."
    command -v curl >/dev/null || fail "curl tidak ditemukan."

    "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);' \
        || fail "Butuh PHP 8.4.1 atau lebih baru."

    local extension
    for extension in pdo_sqlite mbstring openssl fileinfo curl dom xml sodium; do
        "$PHP" -r "exit(extension_loaded('$extension') ? 0 : 1);" || fail "Ekstensi PHP '$extension' belum terpasang."
    done

    [[ -w . && -w storage && -w bootstrap/cache && -w database ]] \
        || fail "User $(id -un) tidak bisa menulis ke folder proyek, storage, bootstrap/cache, atau database."
}

maintenance_on() {
    if [[ -f vendor/autoload.php && -f .env ]]; then
        info "Mengaktifkan mode pemeliharaan"
        "$PHP" artisan down --retry=30
        MAINTENANCE=1
    fi
}

pull_code() {
    if [[ ${SKIP_PULL:-0} == 1 || ! -d .git ]] || ! git rev-parse --abbrev-ref '@{upstream}' >/dev/null 2>&1; then
        warn "git pull dilewati (tanpa repository/upstream, atau SKIP_PULL=1)."
        return
    fi

    info "Mengambil kode terbaru"
    git pull --ff-only
}

install_dependencies() {
    info "Memasang dependensi PHP"
    # Composer butuh folder HOME yang bisa ditulis; user web server sering tidak punya.
    if [[ ! -w ${HOME:-/nonexistent} ]]; then
        export COMPOSER_HOME="$PWD/storage/framework/cache/composer"
    fi
    "$PHP" "$(command -v composer)" install --no-dev --prefer-dist --optimize-autoloader --no-interaction
}

set_env() {
    local key=$1 value
    value=$(printf '%s' "$2" | sed 's/[&|\\]/\\&/g')

    if grep -q "^$key=" .env; then
        sed -i "s|^$key=.*|$key=$value|" .env
    else
        printf '%s=%s\n' "$key" "$2" >>.env
    fi
}

prepare_environment() {
    if [[ -f .env ]]; then
        if grep -q '^APP_DEBUG=true' .env; then
            warn "APP_DEBUG=true di .env. Ubah ke false di server produksi."
        fi
        return
    fi

    info "Membuat .env"
    local url=${APP_URL:-}
    if [[ -z $url && -t 0 ]]; then
        read -rp "Alamat situs (contoh https://absen.dinas.go.id): " url
    fi
    [[ $url == https://* ]] || fail "APP_URL wajib diisi dan diawali https:// (kamera & GPS HP butuh HTTPS)."

    cp .env.example .env
    chmod 640 .env
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "$url"
    set_env APP_TIMEZONE Asia/Jakarta
    set_env LOG_LEVEL warning
    set_env SESSION_SECURE_COOKIE true
}

ensure_app_key() {
    # Cache konfigurasi lama tidak boleh dipakai oleh langkah-langkah berikutnya.
    "$PHP" artisan config:clear

    if ! grep -q '^APP_KEY=base64:' .env; then
        "$PHP" artisan key:generate --force
    fi
}

download_models() {
    info "Memeriksa model pengenalan wajah"
    mkdir -p public/models

    local model file
    for model in tiny_face_detector face_landmark_68_tiny face_recognition; do
        for file in "${model}_model-weights_manifest.json" "${model}_model.bin"; do
            if [[ ! -s public/models/$file ]]; then
                curl -fsSL --retry 3 -o "public/models/$file.part" "$MODELS_URL/$file"
                mv "public/models/$file.part" "public/models/$file"
                echo "Diunduh: $file"
            fi
        done
    done
}

backup_database() {
    [[ -s $DATABASE ]] || return 0

    info "Mencadangkan database"
    mkdir -p database/backups
    local target
    target="database/backups/database-$(date +%Y%m%d-%H%M%S).sqlite"
    # VACUUM INTO menghasilkan salinan utuh walau database sedang dipakai.
    "$PHP" -r '(new PDO("sqlite:".$argv[1]))->exec("VACUUM INTO ".var_export($argv[2], true));' "$DATABASE" "$target"
    chmod 640 "$target"
    echo "$target"

    ls -1t database/backups/database-*.sqlite | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm --
}

user_count() {
    "$PHP" -r 'echo (new PDO("sqlite:".$argv[1]))->query("SELECT COUNT(*) FROM users")->fetchColumn();' "$DATABASE"
}

# Seeder hanya dijalankan saat belum ada admin, agar akun bawaan tidak muncul lagi di kemudian hari.
seed_first_admin() {
    [[ $(user_count) == 0 ]] || return 0

    info "Mengisi data awal"
    "$PHP" artisan db:seed --force

    local password='' confirmation=''
    if [[ -t 0 ]]; then
        while true; do
            read -rsp "Kata sandi admin baru (min. 8 karakter): " password; echo
            read -rsp "Ulangi kata sandi: " confirmation; echo
            [[ ${#password} -ge 8 && $password == "$confirmation" ]] && break
            echo "Kata sandi terlalu pendek atau tidak sama. Coba lagi."
        done
    else
        password=${ADMIN_PASSWORD:-}
    fi

    if [[ -z $password ]]; then
        warn "Akun admin masih memakai kata sandi bawaan seeder. Segera ganti!"
        return
    fi

    ADMIN_PASSWORD="$password" "$PHP" artisan tinker --execute \
        'App\Models\User::query()->firstOrFail()->update(["password" => getenv("ADMIN_PASSWORD")]);'
    echo "Kata sandi admin sudah diganti."
}

migrate_database() {
    backup_database

    info "Menjalankan migrasi"
    [[ -f $DATABASE ]] || touch "$DATABASE"
    "$PHP" artisan migrate --force
    seed_first_admin
}

finalize() {
    info "Menyiapkan penyimpanan dan cache"
    [[ -L public/storage ]] || "$PHP" artisan storage:link
    "$PHP" artisan optimize:clear
    "$PHP" artisan optimize

    # Hanya berkas milik user ini yang bisa diubah; sisanya dibiarkan.
    chmod -R ug+rwX storage bootstrap/cache database 2>/dev/null || true

    if [[ $MAINTENANCE == 1 ]] || [[ -f storage/framework/down ]]; then
        "$PHP" artisan up
        MAINTENANCE=0
    fi
}

main() {
    cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")"
    trap 'on_error $LINENO' ERR

    check_requirements
    maintenance_on
    pull_code
    install_dependencies
    prepare_environment
    ensure_app_key
    download_models
    migrate_database
    finalize

    info "Selesai"
    echo "Pastikan document root web server mengarah ke: $PWD/public"
}

# Dibungkus fungsi agar git pull yang mengubah skrip ini tidak mengacaukan eksekusi.
main "$@"; exit

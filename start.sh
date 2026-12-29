#!/usr/bin/env bash
# Entrypoint container production Octa CMS (Render / Docker).
# Konfigurasi penting dibaca dari environment (jangan menaruh rahasia di image).
set -euo pipefail

cd /var/www/html

PORT="${PORT:-8080}"
UPLOADS_DIR="${UPLOADS_ROOT:-/var/www/html/public/uploads}"

log() {
    echo "[octa-start] $*"
}

# 1. Folder runtime & izin tulis untuk user Apache (www-data).
mkdir -p \
    storage/app/private/livewire-tmp \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/cache/locks \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    "$UPLOADS_DIR"

# Jika Render Persistent Disk / volume baru dipasang kosong di folder uploads,
# salin berkas bawaan image (foto lama + unggahan pemilik) tanpa menimpa berkas
# yang sudah ada. Bila memakai R2, folder ini hanya sumber media legacy.
if [ -d /var/www/uploads-seed ]; then
    cp -a -n /var/www/uploads-seed/. "$UPLOADS_DIR/" 2>/dev/null || true
fi

chown -R www-data:www-data storage bootstrap/cache "$UPLOADS_DIR" 2>/dev/null || true

# Bila UPLOADS_ROOT diarahkan ke luar public/ (mis. Persistent Disk terpisah),
# layani URL /uploads lewat Alias Apache supaya gambar lokal tetap tampil.
if [ "$UPLOADS_DIR" != "/var/www/html/public/uploads" ]; then
    cat > /etc/apache2/conf-enabled/zz-octa-uploads.conf <<EOF
Alias /uploads "$UPLOADS_DIR"
<Directory "$UPLOADS_DIR">
    Options -Indexes -ExecCGI +FollowSymLinks
    AllowOverride None
    Require all granted
    <FilesMatch "\.(?i:php|phtml|phar)$">
        Require all denied
    </FilesMatch>
    <IfModule mod_headers.c>
        Header set Cache-Control "public, max-age=2592000"
    </IfModule>
</Directory>
EOF
fi

# 2. Periksa konfigurasi production SEBELUM menyentuh database.
# Gagal cepat dengan pesan jelas bila APP_KEY, APP_URL, database permanen,
# atau kredensial media (R2) belum lengkap. Tidak ada fallback diam-diam ke SQLite.
log "Memeriksa konfigurasi production..."
if ! php artisan octa:config-check; then
    log "GAGAL: konfigurasi production belum lengkap. Perbaiki Environment Variables lalu deploy ulang."
    exit 1
fi

# Tautan storage publik bila belum ada (disk lokal "public").
if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# 3. Migrasi database dengan kunci bersama (aman untuk multi-instance,
#    tidak menjalankan seeder, tidak menimpa data admin).
log "Menjalankan migrasi database..."
php artisan octa:migrate --force

# 4. Bersihkan & bangun cache production.
php artisan optimize:clear >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Apache: pastikan hanya mpm_prefork (wajib untuk mod_php) yang aktif.
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork rewrite headers expires >/dev/null 2>&1 || true

# 6. Apache mendengarkan PORT dari platform (Render mengisi PORT otomatis).
if ! [[ "$PORT" =~ ^[0-9]+$ ]]; then
    log "GAGAL: PORT tidak valid: $PORT"
    exit 1
fi

sed -ri "s/^Listen 80$/Listen 0.0.0.0:${PORT}/" /etc/apache2/ports.conf
sed -ri "s/^<VirtualHost \*:80>$/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

log "Octa CMS siap di port ${PORT} (document root: /var/www/html/public, health check: /up)"
exec apache2-foreground

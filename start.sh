#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

PORT="${PORT:-8080}"

# Pastikan folder runtime ada dan bisa ditulis oleh user Apache.
mkdir -p \
    storage/app/private/livewire-tmp \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/cache/locks \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads

# Jika Railway Volume baru dipasang di /var/www/html/public/uploads dalam
# keadaan kosong, salin berkas bawaan image (foto lama + unggahan pemilik)
# tanpa menimpa berkas yang sudah ada di volume.
if [ -d /var/www/uploads-seed ]; then
    cp -a -n /var/www/uploads-seed/. /var/www/html/public/uploads/ 2>/dev/null || true
fi

chown -R www-data:www-data storage bootstrap/cache public/uploads

# Tautan storage publik bila belum ada (fitur unggah utama memakai disk uploads).
if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Jalankan migrasi yang belum dijalankan (aman & berulang: tabel yang sudah ada dilewati
# karena tercatat di tabel `migrations`). Tanpa ini kolom baru dari kode terbaru tidak
# akan ada di database produksi dan form admin bisa gagal saat menyimpan.
php artisan migrate --force --no-interaction

# Cache konfigurasi, rute, dan tampilan sesuai environment Railway.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Railway VM runtime dapat mengaktifkan lebih dari satu MPM Apache.
# Pastikan hanya mpm_prefork (wajib untuk mod_php) yang aktif.
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Apache mendengarkan port dinamis yang diberikan Railway.
sed -ri "s/^Listen 80$/Listen 0.0.0.0:${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

echo "Octa CMS siap di port ${PORT}"
exec apache2-foreground

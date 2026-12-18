#!/bin/bash
set -e

PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Cache cấu hình và route với biến môi trường thực tế khi container khởi chạy
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Tự động chạy migration nếu kết nối DB sẵn sàng
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force || echo "Warning: migration failed or DB not ready yet"
fi

exec apache2-foreground

FROM php:8.3-apache

# Cài đặt extension PHP cần thiết (pdo_mysql) và công cụ cho Composer
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Cho phép .htaccess hoạt động trong /var/www/html
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Cài Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Cài đặt thư viện PHP trước (tối ưu cache Docker)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader

# Chép mã nguồn dự án
COPY . .

# Đảm bảo thư mục logs/ và uploads/ có quyền ghi cho Apache (www-data)
RUN mkdir -p logs uploads \
    && chown -R www-data:www-data logs uploads \
    && chmod -R 755 logs uploads

# Entrypoint cấu hình cổng PORT động theo Render
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80
ENTRYPOINT ["docker-entrypoint.sh"]

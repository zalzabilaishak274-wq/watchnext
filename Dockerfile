# Web server: Apache + PHP 8.3
FROM php:8.3-apache

# Ekstensi PHP untuk koneksi MySQL dan string multibyte
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers expires

# Izinkan .htaccess di /var/www/html
RUN sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Konfigurasi PHP produksi dengan pengaturan ringan
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "expose_php = Off"; \
        echo "session.cookie_httponly = 1"; \
        echo "session.cookie_samesite = Lax"; \
        echo "session.use_strict_mode = 1"; \
        echo "date.timezone = Asia/Jakarta"; \
    } > "$PHP_INI_DIR/conf.d/watchnext.ini"

COPY src/ /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health.php") === false ? 1 : 0);'

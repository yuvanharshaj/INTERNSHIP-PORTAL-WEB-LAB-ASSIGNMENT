# InternLaunch Dockerfile — PHP 8.2 + Apache (Render free-tier friendly)
FROM php:8.2-apache

# Enable Apache modules required by .htaccess rules and security headers
RUN a2enmod rewrite headers

# Verify required PHP extensions exist (install only if missing in base image)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/* \
    && (php -m | grep -qi '^pdo_sqlite$' || docker-php-ext-install pdo_sqlite) \
    && (php -m | grep -qi '^fileinfo$' || docker-php-ext-install fileinfo) \
    && (php -m | grep -qi '^zip$' || docker-php-ext-install zip)

# Configure safe production PHP settings (keep upload_max_filesize > 2 MB so our app returns clear errors)
RUN { \
        echo "upload_max_filesize = 5M"; \
        echo "post_max_size = 8M"; \
        echo "max_file_uploads = 5"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /dev/stderr"; \
        echo "expose_php = Off"; \
        echo "session.use_strict_mode = 1"; \
        echo "date.timezone = Asia/Kolkata"; \
    } > /usr/local/etc/php/conf.d/internlaunch.ini

# Allow .htaccess overrides inside /var/www/html and hide Apache version banners
RUN sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && { \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "ErrorDocument 404 /404.php"; \
    } > /etc/apache2/conf-available/internlaunch-security.conf \
    && a2enconf internlaunch-security

WORKDIR /var/www/html

# Copy application source
COPY . /var/www/html/

# Create runtime directories and assign Apache user ownership
RUN mkdir -p /var/www/html/database /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/database /var/www/html/uploads \
    && chmod -R 755 /var/www/html \
    && chmod 775 /var/www/html/database /var/www/html/uploads

# Expose default port (Render injects $PORT dynamically at runtime)
EXPOSE 80

# Idempotent startup script: validates numeric $PORT (default 80), binds Apache, and ensures writable dirs
CMD ["sh", "-c", "case \"${PORT:-80}\" in ''|*[!0-9]*) PORT=80 ;; esac; sed -ri \"s/Listen [0-9]+/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/*.conf; mkdir -p /var/www/html/database /var/www/html/uploads; chown -R www-data:www-data /var/www/html/database /var/www/html/uploads; exec apache2-foreground"]

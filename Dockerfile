# syntax=docker/dockerfile:1

# ─────────────────────────────────────────────────────────────
# FoodHouse Restaurant — Dockerfile
# Target: Render Free Tier (PHP 8.2 + Apache)
# ─────────────────────────────────────────────────────────────

FROM php:8.2-apache

# ─── System dependencies ─────────────────────────────────────
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libzip-dev \
    unzip \
    curl \
    && rm -rf /var/lib/apt/lists/*

# ─── PHP extensions ──────────────────────────────────────────
RUN docker-php-ext-configure gd \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install \
        pdo \
        pdo_mysql \
        mysqli \
        gd \
        zip \
        opcache

# ─── PHP config (production tuning) ──────────────────────────
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/custom.ini"

# ─── Apache config ────────────────────────────────────────────
# Enable mod_rewrite for clean URLs
RUN a2enmod rewrite headers

# Use our custom vhost (sets AllowOverride All)
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# ─── Application files ────────────────────────────────────────
WORKDIR /var/www/html

COPY . .

# Create upload dir and set permissions
RUN mkdir -p assets/images/menu \
    && chown -R www-data:www-data assets/images/menu \
    && chmod -R 755 assets/images/menu \
    && chown -R www-data:www-data /var/www/html

# ─── Entrypoint ───────────────────────────────────────────────
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Render assigns PORT via env variable (default 80 for Apache)
EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
CMD ["apache2-foreground"]

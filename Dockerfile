# Use PHP 8.3 with FPM
FROM php:8.3-fpm

# Set working directory
WORKDIR /var/www/html

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    zip unzip curl git libxml2-dev libonig-dev && \
    docker-php-ext-install soap mbstring

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Ensure required directories exist before changing ownership
RUN mkdir -p /var/www/html/storage/cache/smarty /var/www/html/storage/logs && \
    chown -R www-data:www-data /var/www/html/storage

# Expose PHP-FPM port
EXPOSE 9000

CMD ["php-fpm"]

FROM php:8.5-fpm-alpine

ENV LANGUAGE=en_US.UTF-8
ENV LC_ALL=en_US.UTF-8
ENV LC_CTYPE=en_US.UTF-8
ENV LANG=en_US.UTF-8

# Install system dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    curl \
    oniguruma-dev \
    postgresql-client \
    postgresql-dev \
    rabbitmq-c-dev \
    autoconf \
    g++ \
    make \
    linux-headers \
    libsodium-dev

# Install PHP extensions
RUN docker-php-ext-install pdo pgsql pdo_pgsql gd mbstring exif pcntl bcmath sockets sodium

RUN pecl install amqp && docker-php-ext-enable amqp

# Create directories
RUN mkdir -p /var/run/nginx /var/log/nginx /var/lib/nginx/tmp /app/storage/framework/cache/data /app/storage/logs

# Copy application code (dockerignore excludes tooling)
COPY . /app

# Copy nginx configuration
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Copy supervisord configuration
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Set permissions
RUN mkdir -p /app/storage
RUN mkdir -p /app/bootstrap/cache
RUN chown -R www-data:www-data /app/storage /app/bootstrap/cache
RUN chmod -R 755 /app/storage

# Install Composer
RUN curl -sS https://getcomposer.org/installer -o composer-setup.php \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && rm composer-setup.php

# Set working directory
WORKDIR /app

# Expose port
EXPOSE 9000

# Start supervisord
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
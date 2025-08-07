FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libzip-dev \
    unzip \
    postgresql-dev \
    bash

# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    zip \
    gd

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files first for better caching
COPY composer.json composer.lock ./

# Copy minimal Laravel structure needed for composer install
COPY app/ ./app/
COPY database/ ./database/
COPY bootstrap/ ./bootstrap/
COPY config/ ./config/
COPY artisan ./
COPY .env.example ./

# Install dependencies (with dev dependencies for development)
RUN composer install --optimize-autoloader --no-scripts

# Copy the rest of the application
COPY . .

# Set up directory structure and permissions (will be overridden by volume mount)
RUN mkdir -p /var/www/html/bootstrap/cache \
    && mkdir -p /var/www/html/storage/logs \
    && mkdir -p /var/www/html/storage/framework/cache \
    && mkdir -p /var/www/html/storage/framework/sessions \
    && mkdir -p /var/www/html/storage/framework/views

EXPOSE 9000

# Create entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

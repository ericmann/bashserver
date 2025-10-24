FROM php:8.4-cli-alpine

# Install dependencies
RUN apk add --no-cache \
    bash \
    linux-headers

# Install PHP extensions
RUN docker-php-ext-install sockets pcntl

# Create app directory
WORKDIR /app

# Copy application files
COPY . /app

# Install composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader

# Expose default port
EXPOSE 5555

# Run server
CMD ["php", "src/server.php"]

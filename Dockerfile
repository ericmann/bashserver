FROM php:8.4-cli-alpine

# Install dependencies
RUN apk add --no-cache \
    openssl \
    bash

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

# Generate self-signed SSL certificate if not exists
RUN if [ ! -f cert.pem ]; then \
        openssl req -x509 -newkey rsa:4096 -keyout key.pem -out cert.pem \
        -days 365 -nodes \
        -subj "/C=US/ST=State/L=City/O=Organization/CN=localhost"; \
    fi

# Expose default port
EXPOSE 5555

# Run server
CMD ["php", "src/server.php"]

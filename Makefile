.PHONY: help install test serve build run stop certs clean

help:
	@echo "Bash Server - Makefile Commands"
	@echo "================================"
	@echo ""
	@echo "  make install       - Install PHP dependencies"
	@echo "  make test          - Run PHPUnit tests"
	@echo "  make serve         - Start the PHP server"
	@echo "  make build  - Build Docker image"
	@echo "  make run    - Run Docker container"
	@echo "  make stop   - Stop Docker container"
	@echo "  make certs         - Generate SSL certificates"
	@echo "  make clean         - Clean up generated files"
	@echo ""

install:
	@echo "Installing dependencies..."
	composer install

test:
	@echo "Running tests..."
	./vendor/bin/phpunit

serve:
	@echo "Starting server..."
	php src/server.php

build:
	@echo "Building Docker image..."
	docker compose build

run:
	@echo "Running Docker container..."
	docker compose up

stop:
	@echo "Stopping Docker container..."
	docker compose down

certs:
	@echo "Generating SSL certificates..."
	./generate-certs.sh

clean:
	@echo "Cleaning up..."
	rm -rf vendor/
	rm -rf .phpunit.cache/
	rm -f cert.pem key.pem
	@echo "✓ Cleaned"

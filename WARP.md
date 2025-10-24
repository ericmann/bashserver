# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Project Overview

This is a security research tool that detects when shell scripts are being executed via `curl | bash` or `wget -O - | bash` patterns using timing analysis. The server delivers different payloads based on whether the script is being piped directly to bash or downloaded normally.

**Core Concept**: The server uses timing analysis to detect if the HTTP response is being buffered (normal download) or immediately executed line-by-line (piped to bash). It exploits the timing difference in TCP buffer consumption to identify these patterns.

**Original Research**: Based on the technique by Phil (idontplaydarts.com, 2016)
**Current Implementation**: Modern PHP 8.4 with Docker support

## Architecture (PHP 8.4)

### Core Components

- **`src/Server.php`**: Main HTTP server with socket handling and client connection management
- **`src/DetectionEngine.php`**: Timing analysis algorithm that calculates variance and detects bash pipe execution
- **`src/ResponseHandler.php`**: HTTP chunked encoding implementation and payload delivery
- **`src/Config.php`**: Configuration management with environment variable support
- **`src/server.php`**: Entry point script with signal handling

### Detection Mechanism

1. Send initial payload containing a delay command (`ticker.sh` with `sleep 3`)
2. Send multiple padding chunks (null bytes) to fill TCP buffers
3. Measure timing of each chunk transmission
4. Analyze timing data:
   - Calculate differences between consecutive timestamps
   - Find maximum jump (indicates sleep/bash execution)
   - Calculate variance of remaining timings
   - If `variance < max_variance` AND `max_jump > min_jump`: **bash pipe detected**
5. Deliver `bad.sh` if detected, otherwise `good.sh`

### Payload Files

Located in `payloads/` directory:
- **`ticker.sh`**: Delay command sent to all clients
- **`good.sh`**: Benign payload for normal downloads
- **`bad.sh`**: "Malicious" payload (ASCII art) for detected curl|bash

## Development Commands

### Setup

```bash
# Install dependencies
make install
# or
composer install
```

### Running the Server

```bash
# Direct PHP execution
make serve
# or
php src/server.php

# With Docker
make docker-run
# or
docker-compose up
```

### Testing

```bash
# Run all tests
make test
# or
composer test
# or
./vendor/bin/phpunit

# Run specific test suite
./vendor/bin/phpunit tests/Unit
./vendor/bin/phpunit tests/Integration
```

### Test the Detection

```bash
# Normal download (should receive good.sh)
curl http://localhost:5555/setup.bash

# Piped to bash (should receive bad.sh)
curl http://localhost:5555/setup.bash | bash

# With wget
wget -O - http://localhost:5555/setup.bash | bash
```

## Configuration

### Environment Variables

All configuration via environment variables (see `Config.php`):

- `BASH_SERVER_HOST`: Bind address (default: `0.0.0.0`)
- `BASH_SERVER_PORT`: Listen port (default: `5555`)
- `BASH_SERVER_ENDPOINT`: URL endpoint (default: `/setup.bash`)
- `BASH_SERVER_BUFFER_SIZE`: TCP send buffer size (default: `87380`)
- `BASH_SERVER_TIMEOUT`: Socket timeout seconds (default: `10`)
- `BASH_SERVER_MAX_PADDING`: Number of padding chunks (default: `32`)
- `BASH_SERVER_MIN_JUMP`: Minimum timing jump for detection (default: `2.0`)
- `BASH_SERVER_MAX_VARIANCE`: Maximum variance for stable connection (default: `0.1`)
- `BASH_SERVER_ENABLE_SSL`: Enable SSL/TLS (default: `false`)
- `BASH_SERVER_CERT_FILE`: SSL certificate path (default: `cert.pem`)
- `BASH_SERVER_KEY_FILE`: SSL private key path (default: `key.pem`)

### Docker Configuration

Edit `docker-compose.yml` to adjust environment variables or port mappings.

## Project Structure

```
.
├── src/                        # PHP source code
│   ├── Config.php             # Configuration management
│   ├── DetectionEngine.php    # Timing analysis & detection
│   ├── ResponseHandler.php    # HTTP chunked encoding
│   ├── Server.php             # Main HTTP server
│   └── server.php             # Entry point
├── tests/                      # PHPUnit tests
│   ├── Unit/                  # Unit tests
│   └── Integration/           # Integration tests
├── payloads/                   # Shell script payloads
│   ├── ticker.sh
│   ├── good.sh
│   └── bad.sh
├── Dockerfile                  # Docker image definition
├── docker-compose.yml          # Docker Compose configuration
├── composer.json               # PHP dependencies
├── phpunit.xml                 # PHPUnit configuration
├── Makefile                    # Common tasks
└── generate-certs.sh          # SSL certificate generation
```

## Key Technical Details

- **PHP Version**: Requires PHP 8.4+ with `sockets` and `pcntl` extensions
- **Socket Handling**: Uses `stream_socket_*` functions for low-level TCP control
- **Buffer Management**: Sets fixed TCP send buffer size to reduce timing variance
- **Chunked Encoding**: Manually implements HTTP chunked transfer encoding
- **Timing**: Uses `microtime(true)` for microsecond precision timing analysis
- **Signal Handling**: Graceful shutdown on SIGINT/SIGTERM via `pcntl_signal`

## Legacy Python Code

The original Python 2.7 implementation (`mogui.py`) is preserved for reference but is no longer maintained. The PHP implementation provides the same functionality with modern language features and better deployment options.

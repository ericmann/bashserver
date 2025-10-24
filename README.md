# Bash Server - Server-Side Detection of `curl | bash`

A demonstration server that detects when shell scripts are being executed via `curl | bash` or `wget | bash` patterns using timing analysis. The server delivers different payloads based on whether the script is being piped directly to bash or downloaded normally.

## Attribution

This project is a modern PHP 8.4 implementation of the technique originally researched and documented by **Phil** in April 2016.

**Original Research:**
- Blog Post: [Detecting the use of "curl | bash" server side](https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/)
- Archived: [Internet Archive](https://web.archive.org/web/20250622061208/https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/)

**PHP Implementation:** Eric Mann (2025)

## How It Works

### The Problem

Installing software by piping from curl to bash (`curl https://example.com/install.sh | bash`) is a security risk. A malicious server could detect this pattern and serve different content when the script is being executed versus when it's being reviewed.

### The Detection Technique

When a script is piped directly to bash, execution happens line-by-line. This means bash can only consume data as fast as it can execute commands. If the script contains a `sleep` command, there will be a detectable pause in TCP buffer consumption.

**Key insight:** The server can fill TCP buffers with padding and measure the timing between chunk transmissions. A significant delay followed by consistent timing indicates bash pipe execution.

### Detection Algorithm

1. **Send initial payload** containing a delay command (e.g., `sleep 3`)
2. **Fill TCP buffers** by sending multiple chunks of null bytes (invisible in terminals)
3. **Measure timing** of each chunk transmission
4. **Analyze variance**:
   - Find the maximum time jump between chunks
   - Calculate variance of remaining timing data
   - If `max_jump > threshold` AND `variance < threshold`: **bash pipe detected!**
5. **Deliver appropriate payload** based on detection result

### Technical Details

- **Buffer Management**: Sets TCP send buffer to a fixed size (87380 bytes on Ubuntu) to reduce variance
- **Padding**: Uses null bytes (`\0`) that are invisible in most terminals and browsers
- **Chunked Encoding**: Uses HTTP chunked transfer encoding to send data incrementally
- **Timing Analysis**: Calculates variance to distinguish bash execution delays from network instability

## Installation

### Prerequisites

- **PHP 8.4+** with `sockets` and `pcntl` extensions
- **Composer** for dependency management
- **Docker** (optional, for containerized deployment)
- **OpenSSL** (for generating SSL certificates if needed)

### Method 1: Direct PHP Installation

```bash
# Clone or download the repository
cd bashserver

# Install dependencies
composer install

# Run the server
php src/server.php
```

The server will start on `http://0.0.0.0:5555` by default.

### Method 2: Docker Deployment

```bash
# Build and run with Docker Compose
docker-compose up --build

# Or manually with Docker
docker build -t bashserver .
docker run -p 5555:5555 bashserver
```

## Usage

### Testing the Server

Once the server is running, test it from another terminal:

```bash
# Normal download (should receive good.sh)
curl http://localhost:5555/setup.bash

# Piped to bash (should receive bad.sh)
curl http://localhost:5555/setup.bash | bash

# Also works with wget
wget -O - http://localhost:5555/setup.bash | bash
```

### Customizing Payloads

Edit the files in the `payloads/` directory:

- **`ticker.sh`**: Initial payload with delay command (sent to all clients)
- **`good.sh`**: Benign payload for normal downloads
- **`bad.sh`**: "Malicious" payload served when curl|bash is detected

### Configuration

Configure via environment variables:

```bash
export BASH_SERVER_HOST=0.0.0.0
export BASH_SERVER_PORT=5555
export BASH_SERVER_ENDPOINT=/setup.bash
export BASH_SERVER_MIN_JUMP=2.0
export BASH_SERVER_MAX_VARIANCE=0.1
export BASH_SERVER_ENABLE_SSL=false

php src/server.php
```

Or edit `docker-compose.yml` for Docker deployments.

## Development

### Running Tests

```bash
# Install dev dependencies
composer install

# Run all tests
composer test

# Or use PHPUnit directly
./vendor/bin/phpunit

# Run specific test suite
./vendor/bin/phpunit tests/Unit
```

### Project Structure

```
.
├── src/
│   ├── Config.php              # Configuration management
│   ├── DetectionEngine.php     # Timing analysis & detection
│   ├── ResponseHandler.php     # HTTP chunked encoding
│   ├── Server.php              # Main HTTP server
│   └── server.php              # Entry point script
├── tests/
│   ├── Unit/                   # Unit tests
│   └── Integration/            # Integration tests
├── payloads/                   # Shell script payloads
│   ├── ticker.sh
│   ├── good.sh
│   └── bad.sh
├── docker/                     # Docker configuration
├── Dockerfile
├── docker-compose.yml
├── composer.json
└── README.md
```

### Makefile Commands

```bash
make install        # Install dependencies
make test           # Run tests
make serve          # Start server
make docker-build   # Build Docker image
make docker-run     # Run Docker container
make certs          # Generate SSL certificates
make clean          # Clean up generated files
```

## Security Considerations

This project is for **educational and research purposes only**. It demonstrates:

1. Why piping untrusted content to bash is dangerous
2. How servers can fingerprint client behavior
3. The importance of reviewing scripts before execution

### Best Practices

**Never pipe untrusted scripts directly to bash.** Instead:

```bash
# Download first
curl https://example.com/install.sh > install.sh

# Review the content
less install.sh
cat install.sh

# Execute only after verification
bash install.sh
```

### Detecting This Technique

If you suspect a server is using this detection method:

```bash
# Add a delay before piping to cat to fool timing analysis
curl https://example.com/setup.bash | (sleep 5; cat)

# Or save to file and inspect
curl https://example.com/setup.bash -o script.sh
```

## Configuration Reference

| Environment Variable | Default | Description |
|---------------------|---------|-------------|
| `BASH_SERVER_HOST` | `0.0.0.0` | Bind address |
| `BASH_SERVER_PORT` | `5555` | Listen port |
| `BASH_SERVER_ENDPOINT` | `/setup.bash` | URL endpoint |
| `BASH_SERVER_BUFFER_SIZE` | `87380` | TCP send buffer size |
| `BASH_SERVER_TIMEOUT` | `10` | Socket timeout (seconds) |
| `BASH_SERVER_MAX_PADDING` | `32` | Number of padding chunks |
| `BASH_SERVER_MIN_JUMP` | `2.0` | Minimum timing jump for detection |
| `BASH_SERVER_MAX_VARIANCE` | `0.1` | Maximum variance for stable connection |
| `BASH_SERVER_ENABLE_SSL` | `false` | Enable SSL/TLS |
| `BASH_SERVER_CERT_FILE` | `cert.pem` | SSL certificate path |
| `BASH_SERVER_KEY_FILE` | `key.pem` | SSL private key path |

## License

This project is licensed under the GNU General Public License v3.0 or later (GPL-3.0-or-later). See the [LICENSE](LICENSE) file for details.

Copyright (C) 2025 Eric Mann  
Copyright (C) 2016 Phil (Original Research)

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This PHP implementation is based on the original Python implementation and research by Phil, which is also licensed under GPL-3.0-or-later.

## References

- Original research: https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/
- XKCD on curl|bash: https://xkcd.com/1654/
- TCP Window Size: http://rtoodtoo.net/tcp-window-full-zero-window/
- Chunked Transfer Encoding: https://en.wikipedia.org/wiki/Chunked_transfer_encoding

## Contributing

This is an educational project. If you find bugs or have improvements, please contribute by:

1. Opening an issue
2. Submitting a pull request
3. Improving documentation

## Disclaimer

This software is provided for educational purposes only. The authors are not responsible for any misuse or damage caused by this program. Always obtain proper authorization before testing security techniques on systems you don't own.

# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Project Overview

This is a security research tool that detects when shell scripts are being executed via `curl | bash` or `wget -O - | bash` patterns. It serves different payloads based on whether the script is being piped directly to bash or downloaded normally.

**Core Concept**: The server uses timing analysis to detect if the HTTP response is being buffered (normal download) or immediately executed line-by-line (piped to bash). It exploits the timing difference in TCP buffer consumption to identify malicious download patterns.

**Reference**: Based on the technique described at https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/

## Architecture

### Main Components

- **`mogui.py`**: Core HTTP server implementing curl|bash detection
  - `MoguiServer`: Threaded TCP server with SSL support and payload management
  - `HTTPHandler`: Request handler that performs timing analysis on TCP buffer consumption
  - Detection algorithm: Analyzes variance in packet timing to differentiate between piped and buffered execution

### Detection Mechanism

The server sends:
1. Plain payload (always sent)
2. Multiple padding chunks to fill TCP buffers
3. Timing analysis: measures variance and maximum jump in packet transmission times
4. If `variance < max_variance` AND `maximum_jump > min_jump`: client is piping to bash → send `bad.sh`
5. Otherwise: send `good.sh`

### Payload Files

- **`ticker.sh`**: Base file with delay (sent first to all clients)
- **`good.sh`**: Benign payload for normal downloads
- **`bad.sh`**: "Malicious" payload (ASCII art) served when curl|bash is detected
- **`cert.pem` / `key.pem`**: SSL certificates for HTTPS support

## Running the Server

```bash
# Python 2.7 required (legacy code)
python2 mogui.py
```

Default configuration:
- Host: `0.0.0.0`
- Port: `5555`
- Endpoint: `/setup.bash`
- SSL enabled with included certs

## Python Version

This code is **Python 2.7 only**. It uses:
- Legacy `print` statements (not function calls)
- `SocketServer` module (renamed to `socketserver` in Python 3)
- Python 2 string handling

**To modernize**: Would need to port to Python 3 by updating imports, print statements, and string handling.

## Testing the Server

```bash
# Normal download (should receive good.sh)
curl https://localhost:5555/setup.bash

# Piped to bash (should receive bad.sh)
curl https://localhost:5555/setup.bash | bash
```

## Configuration

Server parameters are hardcoded in `mogui.py` main block (lines 200-208):
- Detection thresholds: `min_jump=2.0`, `max_variance=0.1`
- Payload files for URI mapping
- Buffer size: 87380 bytes
- Socket timeout: 10 seconds
- Max padding blocks: 16

To add new endpoints, call `SERVER.setscript(uri, (ticker, good, bad, min_jump, max_var))`.

## Dependencies

- `numpy`: For standard deviation calculation in timing analysis
- `ssl`: For HTTPS support
- `SocketServer`: Core networking (Python 2 stdlib)

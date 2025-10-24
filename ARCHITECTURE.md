# Architecture Documentation

This document provides a technical deep-dive into the implementation details of the bash server curl|bash detection system.

## Overview

The system detects when HTTP responses are being piped directly to bash by analyzing TCP buffer consumption timing patterns. This is accomplished through a carefully orchestrated sequence of HTTP chunk transmissions and statistical analysis.

## Core Detection Algorithm

### The Physics of Bash Pipe Execution

When content is piped to bash (`curl url | bash`), bash executes commands line-by-line. This creates a fundamental constraint: **bash cannot consume the next line until the current command completes**.

Compare this to normal buffered downloads where the HTTP client (curl without pipe) consumes data as fast as the network allows, buffering everything into memory or disk.

### TCP Buffer Dynamics

```
┌─────────────┐         ┌─────────────┐         ┌─────────────┐
│   Server    │────────▶│ TCP Buffers │────────▶│   Client    │
│ Send Buffer │         │Send │ Recv  │         │   (curl)    │
└─────────────┘         └─────────────┘         └─────────────┘
                              │                         │
                              │                         ▼
                              │                   ┌─────────────┐
                              └──────Win=0────────│    bash     │
                                                  │  (blocked)  │
                                                  └─────────────┘
```

**Key Observations:**

1. **Buffer Cascade**: Data flows through server send buffer → TCP receive buffer (client side) → application (curl) → bash
2. **Window Size Zero**: When bash blocks on `sleep`, TCP receive buffer fills up and client sends `Win=0` (window size zero) to server
3. **Send Blocking**: Server's `fwrite()` calls block when all buffers are full
4. **Timing Signature**: This creates a measurable delay between chunk transmissions

### Detection Steps

#### 1. Initial Payload (Ticker)

```php
$handler->sendChunk($tickerPayload); // Contains "sleep 3"
```

This chunk is always sent first and contains a delay command. In bash pipe execution, this command will execute immediately, blocking bash from consuming further data.

#### 2. Buffer Filling (Padding Chunks)

```php
for ($i = 0; $i < 16; $i++) {
    $timings[] = $handler->sendChunk($padding); // null bytes
}
```

We send 16 chunks of null bytes (size = TCP send buffer size, typically 87380 bytes). This is designed to:

- Fill the server's send buffer
- Fill the TCP receive buffer on client side
- Potentially overflow into curl's application buffer

**Why null bytes?** They're invisible in terminals and browsers, hiding the detection mechanism from manual inspection.

#### 3. Timing Analysis

```php
// Calculate time differences between consecutive chunks
$differences = [];
for ($i = 1; $i < count($timings); $i++) {
    $differences[] = $timings[$i] - $timings[$i - 1];
}

// Find the maximum jump
$maxJump = max($differences);

// Calculate variance without the max jump
$filtered = array_diff($differences, [$maxJump]);
$variance = calculateVariance($filtered);

// Detection logic
if ($variance < 0.1 && $maxJump > 2.0) {
    // BASH PIPE DETECTED!
}
```

**The Statistical Signature:**

- **Normal Download**: Consistent timing between all chunks (low variance, small max jump)
- **Bash Pipe**: One large delay (when sleep executes) followed by consistent timing
- **Unstable Network**: High variance across all timings (rejected by variance check)

### Example Timing Data

**Normal curl (buffered):**
```
Chunk  Time    Diff
0      0.000   -
1      0.005   0.005
2      0.010   0.005
3      0.015   0.005
4      0.020   0.005
```
Max Jump: 0.005s, Variance: ~0.0 → **Not detected** ✓

**curl | bash (piped):**
```
Chunk  Time    Diff
0      0.000   -
1      0.005   0.005
2      0.010   0.005
3      3.015   3.005  ← sleep 3 executed here
4      3.020   0.005
5      3.025   0.005
```
Max Jump: 3.005s, Variance: ~0.0 → **DETECTED** ✓

**Unstable network:**
```
Chunk  Time    Diff
0      0.000   -
1      0.020   0.020
2      0.100   0.080
3      0.150   0.050
4      0.300   0.150
```
Max Jump: 0.150s, Variance: 0.0025 (high) → **Not detected** ✓

## Implementation Architecture

### Class Hierarchy

```
Server
├── DetectionEngine      (statistical analysis)
├── ResponseHandler      (HTTP chunked encoding)
└── Config               (configuration management)
```

### Component Details

#### Server.php

**Responsibilities:**
- Socket creation and management
- Client connection handling
- HTTP request parsing
- Orchestrating detection flow
- Logging

**Key Methods:**
- `start()`: Main server loop, accepts connections
- `handleClient()`: Processes individual HTTP requests
- `createServerSocket()`: Configures TCP socket with proper buffer size

**Socket Options:**
```php
stream_context_set_option($context, 'socket', 'so_sndbuf', 87380);
```
This fixes the send buffer size to reduce variance in buffer filling.

#### DetectionEngine.php

**Responsibilities:**
- Timing data analysis
- Variance calculation
- Detection decision logic

**Algorithm:**
```php
public function detectBashPipe(array $timings): bool
{
    // 1. Calculate time differences
    $differences = /* consecutive time diffs */;
    
    // 2. Extract maximum jump
    $maxJump = max($differences);
    
    // 3. Remove max jump and calculate variance
    $filtered = array_diff($differences, [$maxJump]);
    $variance = $this->calculateVariance($filtered);
    
    // 4. Apply thresholds
    return $variance < $this->maxVariance && 
           $maxJump > $this->minJump;
}
```

**Variance Calculation:**
```php
variance = Σ(xi - mean)² / n

where:
- xi = individual timing differences
- mean = average of timing differences
- n = number of samples
```

#### ResponseHandler.php

**Responsibilities:**
- HTTP response generation
- Chunked transfer encoding
- Socket I/O operations
- Payload file reading

**Chunked Encoding Format:**
```
HTTP/1.1 200 OK\r\n
Transfer-Encoding: chunked\r\n
\r\n
[size in hex]\r\n
[data]\r\n
[size in hex]\r\n
[data]\r\n
0\r\n
\r\n
```

**Key Methods:**
- `sendChunk()`: Sends single chunk and returns timestamp
- `sendPaddingChunks()`: Sends buffer-filling chunks with timing
- `sendFinalChunk()`: Sends terminal `0\r\n\r\n` chunk

#### Config.php

**Responsibilities:**
- Configuration value management
- Environment variable parsing
- Default value provision

**Configurable Parameters:**
| Parameter | Purpose | Default |
|-----------|---------|---------|
| `min_jump` | Minimum delay to detect (seconds) | 2.0 |
| `max_variance` | Maximum variance for stable connection | 0.1 |
| `buffer_size` | TCP send buffer size (bytes) | 87380 |
|| `max_padding` | Number of padding chunks to send | 32 |
| `socket_timeout` | Connection timeout (seconds) | 10 |

## Security Considerations

### Attack Mitigation

**This is a demonstration of a vulnerability, not a tool for exploitation.** The server is designed to:

1. Only work with curl/wget user agents
2. Use harmless payloads (ASCII art, not actual malicious code)
3. Log all detection events for transparency

### Detection Evasion

An attacker could evade detection by:

1. **Delayed Piping**: `curl url | (sleep 10; bash)` - adds delay before bash execution
2. **Different Timing**: Adjust sleep duration in ticker.sh to confuse analysis
3. **HTTP Callbacks**: Use alternative detection methods (not timing-based)

### Defense Against This Technique

Users can protect themselves by:

1. **Never pipe untrusted scripts to bash**
2. **Download first, inspect, then execute**
3. **Use content integrity checks** (checksums, signatures)
4. **Monitor for padding** - look for large responses with null bytes

## Performance Characteristics

### Resource Usage

- **Memory**: Minimal (<10MB per connection)
- **CPU**: Low (variance calculation is O(n) where n ≈ 16)
- **Network**: ~1.4MB padding per request (16 × 87KB)

### Scalability

- **Concurrent Connections**: Limited by PHP's single-threaded model
- **For production**: Would need process manager (PHP-FPM) or async framework (ReactPHP, Swoole)

### Latency

- **Normal request**: ~0.1 seconds (send padding + calculate)
- **Detected bash pipe**: ~3.1 seconds (sleep 3 + overhead)

## Testing Strategy

### Unit Tests

Focus on pure logic without I/O:

- `DetectionEngineTest`: Variance calculation, threshold logic
- `ConfigTest`: Configuration parsing and defaults

### Integration Tests

Test component interactions:

- Response generation with chunked encoding
- Full request/response cycle (mocked sockets)

### Functional Tests

End-to-end testing:

- Actual server startup
- Real curl requests
- Detection accuracy validation

## Future Enhancements

### Possible Improvements

1. **Async I/O**: Use ReactPHP or Swoole for better concurrency
2. **Multiple Detection Methods**: Combine timing with HTTP callbacks
3. **Configurable Payloads**: Support multiple endpoints with different payloads
4. **Metrics Dashboard**: Real-time detection statistics
5. **TLS/SSL Improvements**: Full certificate management
6. **Docker Optimization**: Multi-stage builds, smaller images

### Alternative Detection Methods

Beyond timing analysis:

1. **HTTP Range Requests**: Bash doesn't support, curl does
2. **DNS Callbacks**: Embed unique domains in scripts
3. **HTTP Callbacks**: Embedded curl commands that phone home
4. **JavaScript Execution**: Works in browsers but not bash

## References

### Academic & Research

- Original blog post: https://www.idontplaydarts.com/2016/04/detecting-curl-pipe-bash-server-side/
- TCP Buffer Tuning: Linux kernel documentation
- Statistical Variance: Standard deviation and variance calculations

### Technical Standards

- RFC 7230: HTTP/1.1 Message Syntax and Routing (Chunked Transfer Coding)
- RFC 793: Transmission Control Protocol (TCP)
- PHP Stream Contexts: https://www.php.net/manual/en/context.socket.php

## Conclusion

This implementation demonstrates how subtle timing differences in network protocols can reveal information about client-side behavior. The technique works because:

1. Bash's line-by-line execution creates blocking behavior
2. TCP buffers have finite capacity
3. Statistical analysis can distinguish intentional delays from network jitter

The PHP 8.4 implementation provides a modern, testable, and deployable version of this security research, making it accessible for educational purposes and security awareness training.

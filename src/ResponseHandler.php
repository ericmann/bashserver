<?php

declare(strict_types=1);

namespace BashServer;

/**
 * Handles HTTP responses with chunked transfer encoding
 */
class ResponseHandler
{
    private mixed $socket;
    private Config $config;
    private string $padding;

    public function __construct(mixed $socket, Config $config)
    {
        $this->socket = $socket;
        $this->config = $config;
        
        // Create padding of null bytes (invisible in terminals)
        $this->padding = str_repeat("\0", $config->getBufferSize());
    }

    /**
     * Send HTTP 200 OK response header with chunked encoding
     */
    public function sendHeaders(): void
    {
        $headers = "HTTP/1.1 200 OK\r\n";
        $headers .= "Server: Apache\r\n";
        $headers .= "Date: " . gmdate('D, d M Y H:i:s T') . "\r\n";
        $headers .= "Content-Type: text/plain; charset=us-ascii\r\n";
        $headers .= "Transfer-Encoding: chunked\r\n";
        $headers .= "Connection: keep-alive\r\n\r\n";

        $this->writeToSocket($headers);
    }

    /**
     * Send a single HTTP chunk
     * 
     * @param string $data Content to send
     * @return float Timestamp when chunk was sent
     */
    public function sendChunk(string $data): float
    {
        $size = dechex(strlen($data));
        $chunk = "{$size}\r\n{$data}\r\n";
        
        $this->writeToSocket($chunk);
        
        return microtime(true);
    }

    /**
     * Send padding chunks to fill TCP buffers
     * 
     * @return array<float> Array of timestamps when each chunk was sent
     */
    public function sendPaddingChunks(): array
    {
        $timings = [];
        
        for ($i = 0; $i < $this->config->getMaxPadding(); $i++) {
            $timings[] = $this->sendChunk($this->padding);
        }
        
        return $timings;
    }

    /**
     * Send final empty chunk to complete chunked transfer
     */
    public function sendFinalChunk(): void
    {
        $this->writeToSocket("0\r\n\r\n");
    }

    /**
     * Write data to socket with error handling
     */
    private function writeToSocket(string $data): void
    {
        $written = @fwrite($this->socket, $data);
        
        if ($written === false) {
            throw new \RuntimeException("Failed to write to socket");
        }

        // Ensure data is sent immediately
        @fflush($this->socket);
    }

    /**
     * Read file content for payload
     */
    public static function readPayloadFile(string $filepath): string
    {
        if (!file_exists($filepath)) {
            throw new \RuntimeException("Payload file not found: {$filepath}");
        }

        $content = file_get_contents($filepath);
        
        if ($content === false) {
            throw new \RuntimeException("Failed to read payload file: {$filepath}");
        }

        return $content;
    }
}

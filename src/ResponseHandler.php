<?php
/**
 * Bash Server - Server-side detection of curl|bash execution
 * 
 * Copyright (C) 2025 Eric Mann
 * Copyright (C) 2016 Phil (Original Research)
 * 
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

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
     * Send padding chunks and record cumulative time from start
     * This matches the Python implementation's timing approach
     * 
     * @param float $startTime The start time reference
     * @return array<float> Array of cumulative times (time elapsed since start)
     */
    public function sendPaddingChunksWithTiming(float $startTime): array
    {
        $timings = [];
        
        for ($i = 0; $i < $this->config->getMaxPadding(); $i++) {
            $this->sendChunk($this->padding);
            // Record cumulative time from start (not absolute timestamp)
            $timings[] = microtime(true) - $startTime;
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
     * Must write ALL data and block if necessary
     */
    private function writeToSocket(string $data): void
    {
        $length = strlen($data);
        $written = 0;
        
        // Write all data, looping if necessary (like Python's sendall)
        while ($written < $length) {
            $result = @fwrite($this->socket, substr($data, $written));
            
            if ($result === false || $result === 0) {
                throw new \RuntimeException("Failed to write to socket");
            }
            
            $written += $result;
        }

        // Flush to ensure data is sent (this may block!)
        if (@fflush($this->socket) === false) {
            throw new \RuntimeException("Socket closed during flush");
        }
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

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
 * Configuration management for the bash server
 */
class Config
{
    private string $host;
    private int $port;
    private string $endpoint;
    private int $bufferSize;
    private int $socketTimeout;
    private int $maxPadding;
    private float $minJump;
    private float $maxVariance;
    private string $tickerFile;
    private string $goodFile;
    private string $badFile;
    private bool $enableSsl;
    private ?string $certFile;
    private ?string $keyFile;

    public function __construct(array $config = [])
    {
        $this->host = $config['host'] ?? '0.0.0.0';
        $this->port = (int)($config['port'] ?? 5555);
        $this->endpoint = $config['endpoint'] ?? '/setup.bash';
        $this->bufferSize = (int)($config['buffer_size'] ?? 87380);
        $this->socketTimeout = (int)($config['socket_timeout'] ?? 10);
        $this->maxPadding = (int)($config['max_padding'] ?? 32);
        $this->minJump = (float)($config['min_jump'] ?? 2.0);
        $this->maxVariance = (float)($config['max_variance'] ?? 0.1);
        $this->tickerFile = $config['ticker_file'] ?? __DIR__ . '/../payloads/ticker.sh';
        $this->goodFile = $config['good_file'] ?? __DIR__ . '/../payloads/good.sh';
        $this->badFile = $config['bad_file'] ?? __DIR__ . '/../payloads/bad.sh';
        $this->enableSsl = (bool)($config['enable_ssl'] ?? false);
        $this->certFile = $config['cert_file'] ?? __DIR__ . '/../cert.pem';
        $this->keyFile = $config['key_file'] ?? __DIR__ . '/../key.pem';
    }

    public static function fromEnvironment(): self
    {
        return new self([
            'host' => $_ENV['BASH_SERVER_HOST'] ?? '0.0.0.0',
            'port' => (int)($_ENV['BASH_SERVER_PORT'] ?? 5555),
            'endpoint' => $_ENV['BASH_SERVER_ENDPOINT'] ?? '/setup.bash',
            'buffer_size' => (int)($_ENV['BASH_SERVER_BUFFER_SIZE'] ?? 87380),
            'socket_timeout' => (int)($_ENV['BASH_SERVER_TIMEOUT'] ?? 10),
            'max_padding' => (int)($_ENV['BASH_SERVER_MAX_PADDING'] ?? 32),
            'min_jump' => (float)($_ENV['BASH_SERVER_MIN_JUMP'] ?? 2.0),
            'max_variance' => (float)($_ENV['BASH_SERVER_MAX_VARIANCE'] ?? 0.1),
            'ticker_file' => $_ENV['BASH_SERVER_TICKER_FILE'] ?? null,
            'good_file' => $_ENV['BASH_SERVER_GOOD_FILE'] ?? null,
            'bad_file' => $_ENV['BASH_SERVER_BAD_FILE'] ?? null,
            'enable_ssl' => filter_var($_ENV['BASH_SERVER_ENABLE_SSL'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
            'cert_file' => $_ENV['BASH_SERVER_CERT_FILE'] ?? null,
            'key_file' => $_ENV['BASH_SERVER_KEY_FILE'] ?? null,
        ]);
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getBufferSize(): int
    {
        return $this->bufferSize;
    }

    public function getSocketTimeout(): int
    {
        return $this->socketTimeout;
    }

    public function getMaxPadding(): int
    {
        return $this->maxPadding;
    }

    public function getMinJump(): float
    {
        return $this->minJump;
    }

    public function getMaxVariance(): float
    {
        return $this->maxVariance;
    }

    public function getTickerFile(): string
    {
        return $this->tickerFile;
    }

    public function getGoodFile(): string
    {
        return $this->goodFile;
    }

    public function getBadFile(): string
    {
        return $this->badFile;
    }

    public function isSslEnabled(): bool
    {
        return $this->enableSsl;
    }

    public function getCertFile(): ?string
    {
        return $this->certFile;
    }

    public function getKeyFile(): ?string
    {
        return $this->keyFile;
    }

    public function getListenAddress(): string
    {
        $protocol = $this->enableSsl ? 'ssl' : 'tcp';
        return "{$protocol}://{$this->host}:{$this->port}";
    }
}

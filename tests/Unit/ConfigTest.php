<?php

declare(strict_types=1);

namespace BashServer\Tests\Unit;

use BashServer\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $config = new Config();

        $this->assertEquals('0.0.0.0', $config->getHost());
        $this->assertEquals(5555, $config->getPort());
        $this->assertEquals('/setup.bash', $config->getEndpoint());
        $this->assertEquals(87380, $config->getBufferSize());
        $this->assertEquals(10, $config->getSocketTimeout());
        $this->assertEquals(16, $config->getMaxPadding());
        $this->assertEquals(2.0, $config->getMinJump());
        $this->assertEquals(0.1, $config->getMaxVariance());
        $this->assertFalse($config->isSslEnabled());
    }

    public function testCustomConfiguration(): void
    {
        $config = new Config([
            'host' => '127.0.0.1',
            'port' => 8080,
            'endpoint' => '/install.sh',
            'min_jump' => 3.0,
            'max_variance' => 0.2,
            'enable_ssl' => true,
        ]);

        $this->assertEquals('127.0.0.1', $config->getHost());
        $this->assertEquals(8080, $config->getPort());
        $this->assertEquals('/install.sh', $config->getEndpoint());
        $this->assertEquals(3.0, $config->getMinJump());
        $this->assertEquals(0.2, $config->getMaxVariance());
        $this->assertTrue($config->isSslEnabled());
    }

    public function testGetListenAddressTcp(): void
    {
        $config = new Config(['enable_ssl' => false]);
        $this->assertEquals('tcp://0.0.0.0:5555', $config->getListenAddress());
    }

    public function testGetListenAddressSsl(): void
    {
        $config = new Config(['enable_ssl' => true]);
        $this->assertEquals('ssl://0.0.0.0:5555', $config->getListenAddress());
    }
}

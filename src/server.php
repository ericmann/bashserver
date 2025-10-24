<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use BashServer\Config;
use BashServer\Server;

// Handle Ctrl+C gracefully
$server = null;

pcntl_async_signals(true);
pcntl_signal(SIGINT, function() use (&$server) {
    echo "\nShutting down server...\n";
    if ($server) {
        $server->stop();
    }
    exit(0);
});

pcntl_signal(SIGTERM, function() use (&$server) {
    echo "\nShutting down server...\n";
    if ($server) {
        $server->stop();
    }
    exit(0);
});

try {
    // Load configuration from environment or use defaults
    $config = Config::fromEnvironment();
    
    // Create and start server
    $server = new Server($config);
    
    echo "=====================================\n";
    echo "  Bash Server - curl|bash Detector  \n";
    echo "=====================================\n\n";
    echo "Original research by Phil (idontplaydarts.com)\n";
    echo "PHP implementation by Eric Mann\n\n";
    
    $server->start();
    
} catch (\Exception $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}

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

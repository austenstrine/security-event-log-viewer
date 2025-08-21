<?php
/**
 * Simple PHP Development Server
 * 
 * This script starts a lightweight PHP server to serve the REST API
 * and static files for the security event log viewer.
 * 
 * Usage: php server.php
 */

$host = 'localhost';
$port = 8000;
$publicDir = __DIR__;

echo "🚀 Starting Security Event Log Server...\n";
echo "📁 Document Root: {$publicDir}\n";
echo "🌐 Server URL: http://{$host}:{$port}\n";
echo "📋 Dashboard: http://{$host}:{$port}/public/\n";
echo "🔌 API Endpoint: http://{$host}:{$port}/api/\n";
echo "\n";
echo "Press Ctrl+C to stop the server\n";
echo "=====================================\n\n";

// Start the built-in PHP server
$command = "php -S {$host}:{$port} -t {$publicDir}";
passthru($command);
?>

<?php
echo "🔌 Connecting to Enhanced Chat Server...\n";

$socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
if ($socket === false) {
    die("❌ Error creating socket: " . socket_strerror(socket_last_error()) . "\n");
}

$result = socket_connect($socket, '127.0.0.1', 9000);
if ($result === false) {
    die("❌ Error connecting: " . socket_strerror(socket_last_error($socket)) . "\n");
}

echo "✅ Connected to Enhanced Chat Server!\n\n";

// Set both socket and STDIN to non-blocking
socket_set_nonblock($socket);
stream_set_blocking(STDIN, false);

echo "💡 Type your messages below:\n";
echo "---------------------------\n";

$buffer = "";

while (true) {
    // Check for incoming data from server
    $data = socket_read($socket, 1024);
    if ($data !== false && $data !== '') {
        echo $data;
    }
    
    // Check for user input
    $input = fgets(STDIN);
    if ($input !== false) {
        $input = trim($input);
        
        if (!empty($input)) {
            if ($input === '/quit' || $input === '/exit') {
                socket_write($socket, "/quit\n");
                break;
            }
            
            // Send message to server
            socket_write($socket, $input . "\n");
            
            // Small delay to let server process
            usleep(50000);
        }
    }
    
    // Prevent CPU spinning
    usleep(100000); // 100ms
}

socket_close($socket);
echo "\n👋 Disconnected from server. Goodbye!\n";
?>
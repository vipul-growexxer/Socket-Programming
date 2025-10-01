<?php
// Test multiple clients simultaneously
echo "🧪 Starting Multi-Client Test...\n\n";

$clients = [];
$messages = ['Hello!', 'How are you?', '/rooms', '/users', 'Testing!', '/join tech', 'Tech room!'];

// Create 3 test clients
for ($i = 1; $i <= 3; $i++) {
    $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
    if (socket_connect($socket, '127.0.0.1', 9000)) {
        $clients[] = [
            'socket' => $socket,
            'name' => "TestUser$i",
            'messages' => $messages
        ];
        socket_write($socket, "/name TestUser$i\n");
        echo "✅ Test client $i connected\n";
    }
}

// Send messages from each client
foreach ($clients as $client) {
    foreach ($client['messages'] as $message) {
        socket_write($client['socket'], $message . "\n");
        usleep(200000); // 200ms between messages
    }
}

echo "\n🎯 Test completed. Check server output for results.\n";

// Cleanup
foreach ($clients as $client) {
    socket_close($client['socket']);
}
?>
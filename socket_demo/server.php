<?php
echo "🚀 Starting Enhanced Socket Server...\n";

class EnhancedServer {
    private $socket;
    private $clients = [];
    private $chatRooms = ['general' => [], 'tech' => [], 'random' => []];
    private $userNames = [];
    
    public function __construct($host = '127.0.0.1', $port = 9000) {
        $this->socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($this->socket === false) {
            die("❌ Error creating socket: " . socket_strerror(socket_last_error()) . "\n");
        }
        
        socket_set_option($this->socket, SOL_SOCKET, SO_REUSEADDR, 1);
        
        if (!socket_bind($this->socket, $host, $port)) {
            die("❌ Error binding socket: " . socket_strerror(socket_last_error($this->socket)) . "\n");
        }
        
        if (!socket_listen($this->socket, 10)) {
            die("❌ Error listening: " . socket_strerror(socket_last_error($this->socket)) . "\n");
        }
        
        echo "✅ Server started on $host:$port\n";
        echo "📡 Waiting for connections...\n\n";
    }
    
    public function run() {
        $this->clients[] = $this->socket;
        
        while (true) {
            $read = $this->clients;
            $write = $except = null;
            
            if (socket_select($read, $write, $except, 0) > 0) {
                foreach ($read as $socket) {
                    if ($socket == $this->socket) {
                        $this->acceptNewClient();
                    } else {
                        $this->handleClientMessage($socket);
                    }
                }
            }
            usleep(100000); // 100ms delay
        }
    }
    
    private function acceptNewClient() {
        $client = socket_accept($this->socket);
        if ($client !== false) {
            $this->clients[] = $client;
            socket_getpeername($client, $ip);
            
            $clientId = (int)$client;
            $this->userNames[$clientId] = "Guest$clientId";
            $this->chatRooms['general'][] = $clientId;
            
            $welcome = "🤖 Welcome to Enhanced Chat Server!\n";
            $welcome .= "💡 Available commands:\n";
            $welcome .= "   /name <newname> - Change your name\n";
            $welcome .= "   /join <room> - Join chat room (general, tech, random)\n";
            $welcome .= "   /rooms - List available rooms\n";
            $welcome .= "   /users - List online users\n";
            $welcome .= "   /whisper <user> <message> - Private message\n";
            $welcome .= "   /quit - Exit\n\n";
            
            socket_write($client, $welcome, strlen($welcome));
            $this->broadcast("🌟 {$this->userNames[$clientId]} joined the chat!", $client);
            
            echo "🔗 New client connected: $ip (ID: $clientId)\n";
        }
    }
    
    private function handleClientMessage($client) {
        $data = socket_read($client, 1024, PHP_NORMAL_READ);
        
        if ($data === false || trim($data) === '') {
            $this->disconnectClient($client);
            return;
        }
        
        $data = trim($data);
        $clientId = (int)$client;
        $userName = $this->userNames[$clientId];
        
        echo "📨 [$userName]: $data\n";
        
        // Handle commands
        if (strpos($data, '/') === 0) {
            $this->handleCommand($client, $data);
        } else {
            // Broadcast message to room
            $room = $this->getClientRoom($clientId);
            $this->broadcastToRoom("💬 $userName: $data", $room, $client);
        }
    }
    
    private function handleCommand($client, $command) {
        $clientId = (int)$client;
        $parts = explode(' ', $command, 3);
        $cmd = strtolower($parts[0]);
        
        switch ($cmd) {
            case '/name':
                if (isset($parts[1])) {
                    $oldName = $this->userNames[$clientId];
                    $this->userNames[$clientId] = $parts[1];
                    socket_write($client, "✅ Name changed to: {$parts[1]}\n");
                    $this->broadcast("🔄 $oldName changed name to {$parts[1]}");
                }
                break;
                
            case '/join':
                if (isset($parts[1]) && isset($this->chatRooms[$parts[1]])) {
                    $this->removeClientFromAllRooms($clientId);
                    $this->chatRooms[$parts[1]][] = $clientId;
                    socket_write($client, "✅ Joined room: {$parts[1]}\n");
                    $this->broadcastToRoom("🌟 {$this->userNames[$clientId]} joined the room!", $parts[1]);
                } else {
                    socket_write($client, "❌ Invalid room. Available: " . implode(', ', array_keys($this->chatRooms)) . "\n");
                }
                break;
                
            case '/rooms':
                $rooms = "📋 Available rooms:\n";
                foreach ($this->chatRooms as $roomName => $members) {
                    $rooms .= "   $roomName (" . count($members) . " users)\n";
                }
                socket_write($client, $rooms);
                break;
                
            case '/users':
                $users = "👥 Online users:\n";
                foreach ($this->userNames as $id => $name) {
                    $users .= "   $name\n";
                }
                socket_write($client, $users);
                break;
                
            case '/whisper':
                if (isset($parts[1]) && isset($parts[2])) {
                    $this->sendWhisper($clientId, $parts[1], $parts[2]);
                }
                break;
                
            case '/quit':
                $this->disconnectClient($client);
                break;
                
            default:
                socket_write($client, "❌ Unknown command. Type /help for available commands.\n");
        }
    }
    
    private function sendWhisper($fromClientId, $toUserName, $message) {
        foreach ($this->userNames as $clientId => $userName) {
            if ($userName === $toUserName) {
                $targetSocket = $this->getSocketById($clientId);
                if ($targetSocket) {
                    $fromName = $this->userNames[$fromClientId];
                    socket_write($targetSocket, "🔒 Whisper from $fromName: $message\n");
                }
                return;
            }
        }
        $fromSocket = $this->getSocketById($fromClientId);
        socket_write($fromSocket, "❌ User '$toUserName' not found.\n");
    }
    
    private function broadcast($message, $exclude = null) {
        foreach ($this->clients as $client) {
            if ($client != $this->socket && $client != $exclude) {
                socket_write($client, $message . "\n");
            }
        }
    }
    
    private function broadcastToRoom($message, $room, $exclude = null) {
        if (isset($this->chatRooms[$room])) {
            foreach ($this->chatRooms[$room] as $clientId) {
                $client = $this->getSocketById($clientId);
                if ($client && $client != $exclude) {
                    socket_write($client, $message . "\n");
                }
            }
        }
    }
    
    private function getClientRoom($clientId) {
        foreach ($this->chatRooms as $room => $members) {
            if (in_array($clientId, $members)) {
                return $room;
            }
        }
        return 'general';
    }
    
    private function removeClientFromAllRooms($clientId) {
        foreach ($this->chatRooms as $room => $members) {
            $key = array_search($clientId, $members);
            if ($key !== false) {
                unset($this->chatRooms[$room][$key]);
            }
        }
    }
    
    private function getSocketById($clientId) {
        foreach ($this->clients as $client) {
            if ((int)$client === $clientId) {
                return $client;
            }
        }
        return null;
    }
    
    private function disconnectClient($client) {
        $clientId = (int)$client;
        $userName = $this->userNames[$clientId];
        
        $this->removeClientFromAllRooms($clientId);
        
        $key = array_search($client, $this->clients);
        if ($key !== false) {
            unset($this->clients[$key]);
        }
        
        unset($this->userNames[$clientId]);
        
        socket_close($client);
        $this->broadcast("👋 $userName left the chat");
        echo "❌ Client disconnected: $userName\n";
    }
}

// Start the enhanced server
$server = new EnhancedServer();
$server->run();
?>
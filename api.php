<?php
require_once 'config.php';

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? ''; // 'places' or 'dream_places'
$userId = $_SESSION['user_id'];

try {
    switch ($action) {
        case 'get':
            getItems($type, $userId);
            break;
        case 'add':
            addItem($type, $userId);
            break;
        case 'update':
            updateItem($type, $userId);
            break;
        case 'delete':
            deleteItem($type, $userId);
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getItems($type, $userId) {
    $conn = getConnection();
    
    if ($type === 'places') {
        $stmt = $conn->prepare("SELECT id, place_name, country, description, rating, visited_date, created_at FROM places WHERE user_id = ? ORDER BY created_at DESC");
    } elseif ($type === 'dream_places') {
        $stmt = $conn->prepare("SELECT id, place_name, country, description, created_at FROM dream_places WHERE user_id = ? ORDER BY created_at DESC");
    } else {
        throw new Exception('Invalid type');
    }
    
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode($items);
}

function addItem($type, $userId) {
    $conn = getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($type === 'places') {
        if (!isset($data['place_name']) || !isset($data['country']) || !isset($data['rating'])) {
            throw new Exception('Missing required fields');
        }
        
        $stmt = $conn->prepare("INSERT INTO places (user_id, place_name, country, description, rating, visited_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssis", 
            $userId,
            $data['place_name'],
            $data['country'],
            $data['description'] ?? '',
            $data['rating'],
            $data['visited_date'] ?? null
        );
    } elseif ($type === 'dream_places') {
        if (!isset($data['place_name']) || !isset($data['country'])) {
            throw new Exception('Missing required fields');
        }
        
        $stmt = $conn->prepare("INSERT INTO dream_places (user_id, place_name, country, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", 
            $userId,
            $data['place_name'],
            $data['country'],
            $data['description'] ?? ''
        );
    } else {
        throw new Exception('Invalid type');
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'id' => $conn->insert_id]);
    } else {
        throw new Exception('Failed to add item');
    }
    
    $stmt->close();
    $conn->close();
}

function updateItem($type, $userId) {
    $conn = getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? null;
    
    if (!$id) {
        throw new Exception('Missing ID');
    }
    
    if ($type === 'places') {
        if (!isset($data['place_name']) || !isset($data['country']) || !isset($data['rating'])) {
            throw new Exception('Missing required fields');
        }
        
        $stmt = $conn->prepare("UPDATE places SET place_name = ?, country = ?, description = ?, rating = ?, visited_date = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssissi", 
            $data['place_name'],
            $data['country'],
            $data['description'] ?? '',
            $data['rating'],
            $data['visited_date'] ?? null,
            $id,
            $userId
        );
    } elseif ($type === 'dream_places') {
        if (!isset($data['place_name']) || !isset($data['country'])) {
            throw new Exception('Missing required fields');
        }
        
        $stmt = $conn->prepare("UPDATE dream_places SET place_name = ?, country = ?, description = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssii", 
            $data['place_name'],
            $data['country'],
            $data['description'] ?? '',
            $id,
            $userId
        );
    } else {
        throw new Exception('Invalid type');
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to update item');
    }
    
    $stmt->close();
    $conn->close();
}

function deleteItem($type, $userId) {
    $conn = getConnection();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        throw new Exception('Missing ID');
    }
    
    if ($type === 'places') {
        $stmt = $conn->prepare("DELETE FROM places WHERE id = ? AND user_id = ?");
    } elseif ($type === 'dream_places') {
        $stmt = $conn->prepare("DELETE FROM dream_places WHERE id = ? AND user_id = ?");
    } else {
        throw new Exception('Invalid type');
    }
    
    $stmt->bind_param("ii", $id, $userId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Failed to delete item');
    }
    
    $stmt->close();
    $conn->close();
}


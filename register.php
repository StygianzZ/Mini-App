<?php
header('Content-Type: application/json; charset=utf-8');

// Handle preflight and exit early
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = file_get_contents("php://input");
    error_log("[DEBUG] Register input: " . $input);
    
    // Force decode as array for consistent access
    $data = json_decode($input, true);
    error_log("[DEBUG] Parsed data: " . print_r($data, true));
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("[ERROR] JSON parse error: " . json_last_error_msg());
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
        exit;
    }
    
    if (!empty($data['full_name']) && !empty($data['email']) && !empty($data['password'])) {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["status" => "error", "message" => "Email already registered"]);
            exit;
        }
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user into database
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$data['full_name'], $data['email'], $hashed_password])) {
            echo json_encode(["status" => "success", "message" => "Registration successful"]);
        } else {
            error_log("[ERROR] Registration failed: " . print_r($stmt->errorInfo(), true));
            echo json_encode(["status" => "error", "message" => "Registration failed"]);
        }
    } else {
        echo json_encode(["message" => "All fields are required"]);
    }
}
?>
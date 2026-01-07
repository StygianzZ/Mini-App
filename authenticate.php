<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

// Check for Authorization header
$headers = getallheaders();
$authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';

if (!isset($_SESSION["user_id"]) && !$authHeader) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access"
    ]);
    exit;
}

// If we have an auth header, verify the token
if ($authHeader) {
    $token = str_replace('Bearer ', '', $authHeader);
    
    // Verify the token (you should implement proper token verification)
    // This is just a basic example - implement proper JWT verification in production
    $tokenData = json_decode(base64_decode($token), true);
    if (!$tokenData || !isset($tokenData['user_id'])) {
        http_response_code(401);
        echo json_encode([
            "status" => "error",
            "message" => "Invalid token"
        ]);
        exit;
    }
    
    $_SESSION["user_id"] = $tokenData['user_id'];
}

// If we reach here, the user is authenticated
echo json_encode([
    "status" => "success",
    "user_id" => $_SESSION["user_id"]
]);
?>

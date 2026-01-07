<?php
// Only set Content-Type, CORS is handled by Apache
header('Content-Type: application/json; charset=utf-8');

// Handle preflight request and exit early
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    // You can also set Access-Control-Max-Age here if desired
    http_response_code(200);
    exit();
}

require 'db.php';

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $data = json_decode(file_get_contents("php://input"));
        if (!empty($data->email) && !empty($data->password)) {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$data->email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($data->password, $user["password"])) {
                session_start();
                $_SESSION["user_id"] = $user["id"];
                unset($user["password"]);

                $token = base64_encode(json_encode([
                    "user_id" => $user["id"],
                    "email" => $user["email"],
                    "exp" => time() + 86400
                ]));

                echo json_encode([
                    "status" => "success",
                    "message" => "Login successful",
                    "user" => $user,
                    "token" => $token
                ]);
                exit();
            }

            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
            exit();
        }

        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Email and password required"]);
        exit();
    }

    // optional: respond to non-POST for sanity
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error"]);
}
?>

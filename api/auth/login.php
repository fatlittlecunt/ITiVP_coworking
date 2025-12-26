<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';
require_once '../../config/jwt.php';
require_once '../../models/User.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(["message" => "Email и пароль обязательны"]);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $user = new User($db);
    
    if ($user->login($email, $password)) {
        $jwt = new JWT();
        $token = $jwt->encode([
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'exp' => time() + (24 * 60 * 60) // 24 часа
        ]);
        
        http_response_code(200);
        echo json_encode([
            "message" => "Успешный вход",
            "token" => $token,
            "user" => [
                "id" => $user->id,
                "email" => $user->email,
                "name" => $user->name,
                "role" => $user->role
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["message" => "Неверный email или пароль"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


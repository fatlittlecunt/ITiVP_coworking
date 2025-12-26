<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../../config/database.php';
require_once '../../models/User.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $name = $data['name'] ?? '';
    
    if (empty($email) || empty($password) || empty($name)) {
        http_response_code(400);
        echo json_encode(["message" => "Все поля обязательны для заполнения"]);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $user = new User($db);
    
    if ($user->emailExists($email)) {
        http_response_code(409);
        echo json_encode(["message" => "Пользователь с таким email уже существует"]);
        exit;
    }
    
    $user->email = $email;
    $user->password = password_hash($password, PASSWORD_DEFAULT);
    $user->name = $name;
    $user->role = 'user';
    
    if ($user->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "Пользователь успешно зарегистрирован",
            "user_id" => $user->id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Ошибка при регистрации пользователя"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';
require_once '../../api/middleware/auth.php';
require_once '../../models/Coworking.php';

$decoded = verifyToken();
requireAdmin($decoded);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $name = $data['name'] ?? '';
    $address = $data['address'] ?? '';
    $description = $data['description'] ?? '';
    $rows_count = $data['rows_count'] ?? 0;
    $cols = $data['cols'] ?? 0;
    $price_per_hour = $data['price_per_hour'] ?? 0;
    
    if (empty($name) || empty($address) || empty($description) || $rows_count <= 0 || $cols <= 0 || $price_per_hour <= 0) {
        http_response_code(400);
        echo json_encode(["message" => "Все поля обязательны и должны быть корректными (в том числе ряды и столбцы)"]);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $coworking = new Coworking($db);
    
    $coworking->name = $name;
    $coworking->address = $address;
    $coworking->description = $description;
    $coworking->rows_count = $rows_count;
    $coworking->cols = $cols;
    $coworking->total_seats = $rows_count * $cols;
    $coworking->available_seats = $coworking->total_seats;
    $coworking->price_per_hour = $price_per_hour;
    $coworking->admin_id = $decoded['user_id'];
    
    if ($coworking->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "Коворкинг успешно создан",
            "id" => $coworking->id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Ошибка при создании коворкинга"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


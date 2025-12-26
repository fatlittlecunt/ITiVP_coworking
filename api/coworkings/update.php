<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PUT");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';
require_once '../../api/middleware/auth.php';
require_once '../../models/Coworking.php';

$decoded = verifyToken();
requireAdmin($decoded);

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["message" => "ID коворкинга не указан"]);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    $coworking = new Coworking($db);
    
    if (!$coworking->readOne($id)) {
        http_response_code(404);
        echo json_encode(["message" => "Коворкинг не найден"]);
        exit;
    }
    
    $coworking->name = $data['name'] ?? $coworking->name;
    $coworking->address = $data['address'] ?? $coworking->address;
    $coworking->description = $data['description'] ?? $coworking->description;
    $coworking->total_seats = $data['total_seats'] ?? $coworking->total_seats;
    $coworking->available_seats = $data['available_seats'] ?? $coworking->available_seats;
    $coworking->price_per_hour = $data['price_per_hour'] ?? $coworking->price_per_hour;
    
    if ($coworking->update()) {
        http_response_code(200);
        echo json_encode(["message" => "Коворкинг успешно обновлен"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Ошибка при обновлении коворкинга"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


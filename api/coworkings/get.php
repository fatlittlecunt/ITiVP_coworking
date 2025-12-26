<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once '../../config/database.php';
require_once '../../models/Coworking.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(["message" => "ID коворкинга не указан"]);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$coworking = new Coworking($db);

if ($coworking->readOne($id)) {
    http_response_code(200);
    echo json_encode([
        "id" => $coworking->id,
        "name" => $coworking->name,
        "address" => $coworking->address,
        "description" => $coworking->description,
        "total_seats" => $coworking->total_seats,
        "available_seats" => $coworking->available_seats,
        "price_per_hour" => $coworking->price_per_hour,
        "created_at" => $coworking->created_at
    ]);
} else {
    http_response_code(404);
    echo json_encode(["message" => "Коворкинг не найден"]);
}
?>


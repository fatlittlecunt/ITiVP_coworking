<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';
require_once '../../api/middleware/auth.php';
require_once '../../models/Coworking.php';

$decoded = verifyToken();
requireAdmin($decoded);

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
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
    $coworking->id = $id;
    
    if ($coworking->delete()) {
        http_response_code(200);
        echo json_encode(["message" => "Коворкинг успешно удален"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Ошибка при удалении коворкинга"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


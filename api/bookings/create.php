<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';
require_once '../../api/middleware/auth.php';
require_once '../../models/Booking.php';
require_once '../../models/Coworking.php';

$decoded = verifyToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $coworking_id = $data['coworking_id'] ?? null;
    $start_time = $data['start_time'] ?? '';
    $end_time = $data['end_time'] ?? '';
    $seat_row = $data['seat_row'] ?? null;
    $seat_col = $data['seat_col'] ?? null;
    
    if (!$coworking_id || empty($start_time) || empty($end_time) || !$seat_row || !$seat_col) {
        http_response_code(400);
        echo json_encode(["message" => "Все поля обязательны (коворкинг, время и место)"]);
        exit;
    }
    
    $database = new Database();
    $db = $database->getConnection();
    
    // Проверяем коворкинг
    $coworking = new Coworking($db);
    if (!$coworking->readOne($coworking_id)) {
        http_response_code(404);
        echo json_encode(["message" => "Коворкинг не найден"]);
        exit;
    }
    
    // Проверяем доступность конкретного места
    $booking = new Booking($db);
    $bookedKeys = $booking->getBookedSeats($coworking_id, $start_time, $end_time);
    $currentKey = $seat_row . '_' . $seat_col;
    if (in_array($currentKey, $bookedKeys)) {
        http_response_code(409);
        echo json_encode(["message" => "Выбраное место уже занято на это время"]);
        exit;
    }
    
    // Вычисляем цену
    $start = new DateTime($start_time);
    $end = new DateTime($end_time);
    $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
    $total_price = $hours * $coworking->price_per_hour;
    
    // Создаем бронирование
    $booking->user_id = $decoded['user_id'];
    $booking->coworking_id = $coworking_id;
    $booking->start_time = $start_time;
    $booking->end_time = $end_time;
    $booking->seat_row = $seat_row;
    $booking->seat_col = $seat_col;
    $booking->total_price = $total_price;
    $booking->status = 'confirmed';
    
    if ($booking->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "Бронирование успешно создано",
            "booking_id" => $booking->id,
            "total_price" => $total_price
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Ошибка при создании бронирования"]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Метод не разрешен"]);
}
?>


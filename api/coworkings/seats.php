<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once '../../config/database.php';
require_once '../../models/Coworking.php';
require_once '../../models/Booking.php';

$coworking_id = $_GET['coworking_id'] ?? null;
$start_time = $_GET['start_time'] ?? '';
$end_time = $_GET['end_time'] ?? '';

if (!$coworking_id || empty($start_time) || empty($end_time)) {
    http_response_code(400);
    echo json_encode(["message" => "Нужно указать coworking_id, start_time и end_time"]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$coworking = new Coworking($db);
if (!$coworking->readOne($coworking_id)) {
    http_response_code(404);
    echo json_encode(["message" => "Коворкинг не найден"]);
    exit;
}

$rows = (int)$coworking->rows_count;
$cols = (int)$coworking->cols;

if ($rows <= 0) $rows = 1;
if ($cols <= 0) $cols = 1;

$booking = new Booking($db);
$bookedKeys = $booking->getBookedSeats($coworking_id, $start_time, $end_time);

$seats = [];
for ($r = 1; $r <= $rows; $r++) {
    for ($c = 1; $c <= $cols; $c++) {
        $key = $r . '_' . $c;
        $seats[] = [
            "row" => $r,
            "col" => $c,
            "status" => in_array($key, $bookedKeys) ? "booked" : "free"
        ];
    }
}

http_response_code(200);
echo json_encode([
    "rows" => $rows,
    "cols" => $cols,
    "seats" => $seats
]);

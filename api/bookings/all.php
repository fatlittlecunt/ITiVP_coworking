<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Authorization");

require_once '../../config/database.php';
require_once '../../api/middleware/auth.php';
require_once '../../models/Booking.php';

$decoded = verifyToken();
requireAdmin($decoded);

$database = new Database();
$db = $database->getConnection();
$booking = new Booking($db);

$bookings = $booking->readAll();

http_response_code(200);
echo json_encode($bookings);
?>


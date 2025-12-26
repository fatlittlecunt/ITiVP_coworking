<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once '../../config/database.php';
require_once '../../models/Coworking.php';

$database = new Database();
$db = $database->getConnection();
$coworking = new Coworking($db);

$search = $_GET['search'] ?? '';

$coworkings = $coworking->readAll($search);

http_response_code(200);
echo json_encode($coworkings);
?>


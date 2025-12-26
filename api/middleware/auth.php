<?php
require_once '../../config/jwt.php';

function verifyToken() {
    // Нормализуем заголовки в нижний регистр и учитываем разные сервера
    $rawHeaders = [];
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $key => $value) {
            $rawHeaders[strtolower($key)] = $value;
        }
    } else {
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $headerName = strtolower(str_replace(' ', '-', str_replace('_', ' ', substr($name, 5))));
                $rawHeaders[$headerName] = $value;
            }
        }
    }

    $authHeader = $rawHeaders['authorization'] ?? null;
    $token = null;

    if ($authHeader && preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        $token = trim($matches[1]);
    }

    if (!$token) {
        http_response_code(401);
        echo json_encode(["message" => "Токен не предоставлен"]);
        exit;
    }

    $jwt = new JWT();
    $decoded = $jwt->decode($token);

    if (!$decoded) {
        http_response_code(401);
        echo json_encode(["message" => "Недействительный или истекший токен"]);
        exit;
    }

    return $decoded;
}

function requireAdmin($decoded) {
    if (!isset($decoded['role']) || $decoded['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(["message" => "Доступ запрещен. Требуются права администратора"]);
        exit;
    }
}
?>


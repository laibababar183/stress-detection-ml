<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\StressService;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

if ($uri === '/health' && $method === 'GET') {
    echo json_encode([
        'status' => 'healthy',
        'service' => 'stress-detection-php-backend',
        'version' => '1.0.0'
    ]);
    exit;
}

if ($uri === '/login' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
    $email = $input['email'] ?? 'student@university.edu';
    echo json_encode([
        'status' => 'authenticated',
        'user' => ['email' => $email, 'role' => 'researcher'],
        'token' => base64_encode($email . ':' . time())
    ]);
    exit;
}

if ($uri === '/predict' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    $service = new StressService();
    $validation = $service->validateInput($input);
    if (!$validation['valid']) {
        http_response_code(400);
        echo json_encode(['error' => $validation['error']]);
        exit;
    }

    $result = $service->predict($validation['data']);
    http_response_code($result['status']);
    echo json_encode($result['body']);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Endpoint not found', 'path' => $uri]);

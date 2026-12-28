<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    if (!User::hasRole('employee')) {
        http_response_code(401);
        echo json_encode(['error' => 'Je bent niet ingelogd als dépanneur.'], JSON_THROW_ON_ERROR);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo json_encode(['error' => 'Methode niet toegestaan.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $input = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($input) || !array_key_exists('available', $input) || !is_bool($input['available'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Ongeldige beschikbaarheid.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $employee = Employee::findByUserId((int) $_SESSION['user_id']);
    if ($employee === null) {
        http_response_code(404);
        echo json_encode(['error' => 'Dépanneur niet gevonden.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $employee->setAvailable($input['available']);

    echo json_encode([
        'available' => $employee->isAvailable(),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Beschikbaarheid kon niet worden opgeslagen.'], JSON_THROW_ON_ERROR);
}

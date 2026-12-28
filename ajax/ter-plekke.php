<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!User::hasRole('employee')) {
    http_response_code(403);
    echo json_encode(['error' => 'Geen toegang.'], JSON_THROW_ON_ERROR);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo json_encode(['error' => 'Methode niet toegestaan.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $input = json_decode((string) file_get_contents('php://input'), true);
    $callId = is_array($input) ? (int) ($input['callId'] ?? 0) : 0;
    $employeeId = isset($_SESSION['employee_id'])
        ? (int) $_SESSION['employee_id']
        : Employee::findIdByUserId((int) $_SESSION['user_id']);

    AssistanceCall::setStatusForEmployee($callId, (int) $employeeId, 'on_site');

    echo json_encode(['status' => 'on_site'], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code($error instanceof OutOfRangeException ? 404 : 500);
    echo json_encode(['error' => 'De status kon niet worden bijgewerkt.'], JSON_THROW_ON_ERROR);
}

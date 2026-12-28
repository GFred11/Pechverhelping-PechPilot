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
    $employeeId = isset($_SESSION['employee_id'])
        ? (int) $_SESSION['employee_id']
        : Employee::findIdByUserId((int) $_SESSION['user_id']);

    if ($employeeId === null || $employeeId < 1) {
        http_response_code(401);
        echo json_encode(['error' => 'Dépanneur niet gevonden.'], JSON_THROW_ON_ERROR);
        exit;
    }

    echo json_encode(
        ['call' => AssistanceCall::findActiveForEmployee($employeeId)],
        JSON_THROW_ON_ERROR
    );
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Actieve oproep kon niet worden geladen.'], JSON_THROW_ON_ERROR);
}

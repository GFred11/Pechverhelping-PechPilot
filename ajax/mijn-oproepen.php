<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Alleen een ingelogde dépanneur mag deze gegevens opvragen.
if (!User::hasRole('employee')) {
    http_response_code(isset($_SESSION['user_id']) ? 403 : 401);
    echo json_encode(['error' => 'Geen toegang.']);
    exit;
}

try {
    if (!User::hasRole('employee')) {
        http_response_code(401);
        echo json_encode(['error' => 'Je bent niet ingelogd als dépanneur.'], JSON_THROW_ON_ERROR);
        exit;
    }

    $employeeId = null;

    if (isset($_SESSION['employee_id'])) {
        $employeeId = (int) $_SESSION['employee_id'];
    } elseif (isset($_SESSION['user_id'])) {
        $employeeId = Employee::findIdByUserId((int) $_SESSION['user_id']);
    }

    if ($employeeId === null || $employeeId < 1) {
        http_response_code(401);
        echo json_encode(['error' => 'Je bent niet ingelogd als dépanneur.'], JSON_THROW_ON_ERROR);
        exit;
    }

    echo json_encode(
        ['calls' => AssistanceCall::findAssignedForEmployee($employeeId)],
        JSON_THROW_ON_ERROR
    );
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Oproepen konden niet worden geladen.'], JSON_THROW_ON_ERROR);
}

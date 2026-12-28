<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Alleen een ingelogde admin mag deze gegevens opvragen (issue #12).
// Een AJAX-bestand stuurt niet door naar login.php, maar geeft een JSON-foutmelding terug.
if (!User::hasRole('admin')) {
    // 401 = niet ingelogd, 403 = wel ingelogd maar geen admin
    http_response_code(isset($_SESSION['user_id']) ? 403 : 401);
    echo json_encode(['error' => 'Geen toegang.']);
    exit;
}

try {
    echo json_encode(
        [
            'calls' => AssistanceCall::findOpenWithDetails(),
            'stats' => AssistanceCall::dispatchStats(),
        ],
        JSON_THROW_ON_ERROR
    );
} catch (Throwable $error) {
    // De details gaan naar het logboek, niet naar de browser.
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Oproepen konden niet worden geladen.']);
}

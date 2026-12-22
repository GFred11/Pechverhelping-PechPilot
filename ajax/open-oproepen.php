<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// TODO (issue #12): alleen een admin mag deze gegevens opvragen.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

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

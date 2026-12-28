<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// AJAX (issue #19): een klant activeren zonder de pagina te herladen.
// JavaScript (assets/js/klant-activeren.js) stuurt met fetch een POST met customer_id en payment_received.
// Antwoord: JSON. Deze pagina bevat geen SQL: Customer::activate() doet het werk.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Hulpje: stuur een JSON-antwoord met een HTTP-statuscode en stop.
function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Enkel een ingelogde admin mag klanten activeren (401 = niet ingelogd, 403 = geen admin).
if (!User::hasRole('admin')) {
    respond(isset($_SESSION['user_id']) ? 403 : 401, ['error' => 'Geen toegang.']);
}

// Activeren verandert gegevens, dus alleen met POST (niet via een gewone link).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Gebruik POST.']);
}

$customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($customerId === false || $customerId === null) {
    respond(400, ['error' => 'Ongeldige klant.']);
}

if (($_POST['payment_received'] ?? '') !== '1') {
    respond(400, ['error' => 'Vink eerst aan dat de betaling ontvangen is.']);
}

try {
    $result = Customer::activate($customerId, true);
} catch (OutOfRangeException $e) {
    respond(404, ['error' => $e->getMessage()]);
} catch (DomainException $e) {
    // Een bedrijfsregel: "Deze klant is al actief." of "Deze klant heeft nog geen voertuig."
    respond(409, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'Activeren mislukt. Probeer het opnieuw.']);
}

$invoice = $result['invoice'];

respond(200, [
    'customerId' => $customerId,
    'status' => 'Actief',
    'validUntil' => $result['subscription']->getEndDate()?->format('Y-m-d'),
    'invoice' => [
        'number' => $invoice->getInvoiceNo(),
        'exclVat' => $invoice->getSubtotalExclVat(),
        'vat' => $invoice->getVatAmount(),
        'total' => $invoice->getTotalInclVat(),
    ],
]);

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admin: klantenoverzicht met zoeken (issue #36). Design: Figma A2 · Klanten.
User::requireRole('admin');

$rows = [];
$active = 0;
$overLimit = 0;
$cancelled = 0;
$openTotal = 0.0;

foreach (Overview::customers() as $customer) {
    $ended = $customer['end_date'] !== null && $customer['end_date'] < date('Y-m-d');
    [$key, $label, $tone] = match (true) {
        $customer['status'] === 'cancelled' => ['opgezegd', 'Opgezegd', 'bad'],
        $customer['status'] === 'expired' || ($customer['status'] === 'active' && $ended) => ['verlopen', 'Verlopen', 'off'],
        $customer['status'] === 'active' => ['actief', 'Actief', 'ok'],
        default => ['inactief', 'Niet actief', 'wait'],
    };
    $calls = (int) $customer['calls'];
    $included = (int) ($customer['included_calls'] ?? 3);
    $open = (float) $customer['open_amount'];

    $active += $key === 'actief' ? 1 : 0;
    $cancelled += $key === 'opgezegd' ? 1 : 0;
    $overLimit += $calls > $included ? 1 : 0;
    $openTotal += $open;

    $rows[] = ['tab' => $key, 'cells' => [
        ['text' => trim($customer['first_name'] . ' ' . $customer['last_name']), 'sub' => (string) $customer['email']],
        ['text' => (string) ($customer['customer_no'] ?? '—')],
        ['text' => (string) ($customer['vehicles'] ?? '—')],
        ['text' => $label, 'tone' => $tone],
        ['text' => shortDate($customer['end_date'])],
        ['text' => $calls . ' / ' . $included],
        ['text' => euro($open)],
    ]];
}

$activeMenu = 'klanten';
$title = 'Klanten';
$subtitle = 'Alle leden met een jaarabonnement';
$fileName = 'klanten';
$action = ['+ Klant toevoegen', 'klant-toevoegen.php'];
$stats = [
    ['Actieve abonnementen', (string) $active, 'lopend vandaag', 'kpi-klanten'],
    ['Meer dan 3 oproepen', (string) $overLimit, 'betalen €80 per extra oproep', 'kpi-oproepen'],
    ['Opzeggingen', (string) $cancelled, 'opgezegde abonnementen', 'info'],
    ['Openstaande facturen', euro($openTotal), 'incl. btw', 'kpi-omzet'],
];
$tabs = ['alle' => 'Alle', 'actief' => 'Actief', 'inactief' => 'Niet actief', 'opgezegd' => 'Opgezegd', 'verlopen' => 'Verlopen'];
$columns = ['Klant', 'Klantnr.', 'Voertuig', 'Abonnement', 'Geldig tot', 'Oproepen', 'Openstaand'];

require __DIR__ . '/../includes/admin-list.php';

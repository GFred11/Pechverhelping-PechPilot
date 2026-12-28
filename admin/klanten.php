<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admin: klantenoverzicht met zoeken (issue #36). Design: Figma A2 · Klanten.
// Klant activeren met de knop "Activeren" + venster (issue #19, Figma A7): zie includes/klant-activeren-dialog.php.
User::requireRole('admin');

// De factuur bij activeren: €200 per voertuig + 21% btw (berekend in PHP), bv. €200,00 + €42,00 = €242,00.
function money(float $amount): string
{
    return '€' . number_format($amount, 2, ',', '.');
}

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

    // Activeren kan voor een klant die nog niet actief is en minstens één voertuig heeft.
    $vehicleCount = (int) $customer['vehicle_count'];
    $canActivate = (int) $customer['is_active'] !== 1 && $vehicleCount > 0;
    $actionCell = ['text' => '', 'key' => 'action'];
    if ($canActivate) {
        $exclVat = Subscription::priceForVehicles($vehicleCount);
        $vat = Invoice::calculateVat($exclVat, Subscription::VAT_RATE);
        $actionCell['button'] = ['label' => 'Activeren', 'data' => [
            'activate' => (int) $customer['customer_id'],
            'name' => trim($customer['first_name'] . ' ' . $customer['last_name']),
            'first-name' => (string) $customer['first_name'],
            'excl' => money($exclVat),
            'vat' => money($vat),
            'total' => money($exclVat + $vat),
        ]];
    } elseif ((int) $customer['is_active'] !== 1) {
        $actionCell['text'] = 'Eerst een voertuig';
    }

    $rows[] = ['tab' => $key, 'class' => $canActivate ? 'row--inactive' : null, 'cells' => [
        ['text' => trim($customer['first_name'] . ' ' . $customer['last_name']), 'sub' => (string) $customer['email']],
        ['text' => (string) ($customer['customer_no'] ?? '—')],
        ['text' => (string) ($customer['vehicles'] ?? '—')],
        ['text' => $label, 'tone' => $tone, 'key' => 'status'],
        ['text' => shortDate($customer['end_date']), 'key' => 'end'],
        ['text' => $calls . ' / ' . $included],
        ['text' => euro($open), 'key' => 'open'],
        $actionCell,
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
$columns = ['Klant', 'Klantnr.', 'Voertuig', 'Abonnement', 'Geldig tot', 'Oproepen', 'Openstaand', ''];
$afterList = __DIR__ . '/../includes/klant-activeren-dialog.php';

require __DIR__ . '/../includes/admin-list.php';

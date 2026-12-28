<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admin: overzicht van de pechverhelpers (issue #37). Design: Figma A3 · Pechverhelpers.
User::requireRole('admin');

$rows = [];
$available = 0;
$busy = 0;
$paidTotal = 0.0;

foreach (Overview::helpers() as $helper) {
    [$key, $label, $tone] = match (true) {
        $helper['current_status'] === 'on_site' => ['onderweg', 'Ter plaatse', 'busy'],
        $helper['current_status'] === 'en_route' => ['onderweg', 'Onderweg', 'busy'],
        $helper['current_status'] !== null => ['onderweg', 'Toegewezen', 'busy'],
        (bool) $helper['is_available'] => ['beschikbaar', 'Beschikbaar', 'ok'],
        default => ['offline', 'Offline', 'off'],
    };
    $available += $key === 'beschikbaar' ? 1 : 0;
    $busy += $key === 'onderweg' ? 1 : 0;
    $paidTotal += (float) $helper['paid'];

    $rows[] = ['tab' => $key, 'cells' => [
        ['text' => trim($helper['first_name'] . ' ' . $helper['last_name']), 'sub' => (string) ($helper['phone'] ?: $helper['email'])],
        ['text' => (string) ($helper['employee_no'] ?? '—')],
        ['text' => $label, 'tone' => $tone],
        ['text' => (string) $helper['calls_month']],
        ['text' => euro((float) $helper['paid'])],
        ['text' => shortDate($helper['last_call'])],
    ]];
}

$activeMenu = 'helpers';
$title = 'Pechverhelpers';
$subtitle = 'Team, beschikbaarheid en uitbetalingen';
$fileName = 'pechverhelpers';
$stats = [
    ['Pechverhelpers', (string) count($rows), 'in dienst', 'kpi-klanten'],
    ['Nu beschikbaar', (string) $available, 'klaar voor een oproep', 'kpi-winst'],
    ['Met een oproep bezig', (string) $busy, 'toegewezen of onderweg', 'kpi-oproepen'],
    ['Uitbetaald', euro($paidTotal), 'geregistreerde uitbetalingen', 'kpi-omzet'],
];
$tabs = ['alle' => 'Alle', 'beschikbaar' => 'Beschikbaar', 'onderweg' => 'Bezig', 'offline' => 'Offline'];
$columns = ['Pechverhelper', 'Personeelsnr.', 'Status', 'Oproepen deze maand', 'Uitbetaald', 'Laatste oproep'];

require __DIR__ . '/../includes/admin-list.php';

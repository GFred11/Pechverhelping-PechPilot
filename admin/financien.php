<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admin: facturen, omzet en uitbetalingen. Design: Figma A5 · Financiën.
User::requireRole('admin');

$rows = [];
$openTotal = 0.0;
$openCount = 0;

foreach (Overview::invoices() as $invoice) {
    $late = $invoice['due_date'] !== null && substr($invoice['due_date'], 0, 10) < date('Y-m-d');
    [$key, $label, $tone] = match (true) {
        $invoice['status'] === 'paid' => ['betaald', 'Betaald', 'ok'],
        $invoice['status'] === 'cancelled' => ['geannuleerd', 'Geannuleerd', 'off'],
        $late => ['verlopen', 'Verlopen', 'bad'],
        default => ['openstaand', 'Openstaand', 'wait'],
    };
    if ($invoice['status'] === 'open') {
        $openTotal += (float) $invoice['total_incl_vat'];
        $openCount++;
    }

    $rows[] = ['tab' => $key, 'cells' => [
        ['text' => trim($invoice['first_name'] . ' ' . $invoice['last_name']), 'sub' => (string) $invoice['email']],
        ['text' => (string) ($invoice['invoice_no'] ?? '—')],
        ['text' => (string) ($invoice['description'] ?? '—')],
        ['text' => $label, 'tone' => $tone],
        ['text' => shortDate($invoice['invoice_date'])],
        ['text' => shortDate($invoice['due_date'])],
        ['text' => '€' . number_format((float) $invoice['total_incl_vat'], 2, ',', '.')],
    ]];
}

$year = (int) date('Y');
$totals = Report::totals((new Report($year))->months());

$activeMenu = 'financien';
$title = 'Financiën';
$subtitle = 'Facturen, omzet en uitbetalingen';
$fileName = 'facturen';
$action = ['Exporteer rapport', 'index.php?export=1'];
$stats = [
    ['Omzet ' . $year, euro($totals['revenue']), 'excl. btw', 'kpi-omzet'],
    ['Uitbetalingen', euro($totals['costs']), $totals['handled'] . ' afgehandelde oproepen', 'kpi-oproepen'],
    ['Nettowinst', euro($totals['profit']), 'omzet min kosten', 'kpi-winst'],
    ['Openstaande facturen', euro($openTotal), $openCount . ' facturen, incl. btw', 'info'],
];
$tabs = ['alle' => 'Alle', 'betaald' => 'Betaald', 'openstaand' => 'Openstaand', 'verlopen' => 'Verlopen'];
$columns = ['Klant', 'Factuur', 'Omschrijving', 'Status', 'Datum', 'Vervalt op', 'Bedrag'];

require __DIR__ . '/../includes/admin-list.php';

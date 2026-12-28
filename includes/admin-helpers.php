<?php
// Kleine hulpfuncties die de adminpagina's delen. Geen SQL.

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function euro(float $amount): string
{
    return ($amount < 0 ? '− ' : '') . '€' . number_format(abs($amount), 0, ',', '.');
}

function shortDate(?string $date): string
{
    return $date === null || $date === '' ? '—' : date('d/m/Y', strtotime($date));
}

/**
 * Stuurt rijen als CSV-bestand naar de browser en stopt de pagina.
 *
 * @param string[] $header
 * @param array<int, array<int, string>> $rows
 */
function sendCsv(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // zo leest Excel de accenten juist
    foreach (array_merge([$header], $rows) as $row) {
        // Een cel die met = + - @ begint zou Excel als formule uitvoeren.
        $safe = array_map(
            // Gewone (ook negatieve) getallen blijven getallen.
            static fn ($cell) => preg_match('/^[=+\-@\t\r]/', (string) $cell) && !preg_match('/^-?\d+(,\d+)?$/', (string) $cell)
                ? "'" . $cell
                : (string) $cell,
            $row
        );
        fputcsv($out, $safe, ';', '"', '');
    }
    fclose($out);
    exit;
}

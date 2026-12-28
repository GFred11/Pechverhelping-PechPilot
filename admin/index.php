<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admindashboard (issue #35). Alleen een ingelogde admin mag deze pagina zien.
User::requireRole('admin');

/** Verschil met vorig jaar, of null als er niets is om mee te vergelijken. */
function change(float $now, float $before): ?string
{
    if ($before <= 0) {
        return null;
    }
    $percent = ($now - $before) / $before * 100;

    return ($percent >= 0 ? '+' : '−') . number_format(abs($percent), 1, ',', '.') . '%';
}

$currentYear = (int) date('Y');
$years = Report::availableYears();
$year = (int) ($_GET['year'] ?? $currentYear);
if (!in_array($year, $years, true)) {
    $year = $currentYear;
}

$report = new Report($year);
$months = $report->months();
$totals = Report::totals($months);
$previous = Report::totals((new Report($year - 1))->months());

// Knop "Exporteer rapport": de cijfers per maand als CSV.
if (isset($_GET['export'])) {
    $lines = [];
    foreach ($months as $number => $month) {
        $revenue = $month['subscriptions'] + $month['extra'];
        $lines[] = array_map('strval', [
            $number . '/' . $year,
            number_format($month['subscriptions'], 2, ',', ''),
            number_format($month['extra'], 2, ',', ''),
            $month['handled'],
            number_format($month['costs'], 2, ',', ''),
            number_format($revenue - $month['costs'], 2, ',', ''),
        ]);
    }
    sendCsv('rapport-' . $year, ['Maand', 'Abonnementen', 'Extra oproepen', 'Afgehandeld', 'Kosten', 'Winst'], $lines);
}

// Huidig jaar: klanten van vandaag. Ouder jaar: klanten op 31 december.
$referenceDay = $year === $currentYear ? new DateTimeImmutable('today') : new DateTimeImmutable("$year-12-31");
$customers = Report::activeCustomers($referenceDay);
$customersBefore = Report::activeCustomers(new DateTimeImmutable(($year - 1) . '-12-31'));

$activeCalls = Report::countActiveCalls();
$liveCalls = Report::liveCalls();

// Grafiek: alleen de maanden die al begonnen zijn.
$monthNames = [1 => 'Jan', 'Feb', 'Mrt', 'Apr', 'Mei', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dec'];
$lastMonth = $year === $currentYear ? (int) date('n') : 12;
$chart = [];
$highest = 0.0;
$warning = null;
foreach (array_slice($months, 0, $lastMonth, true) as $number => $month) {
    $revenue = $month['subscriptions'] + $month['extra'];
    $chart[$number] = ['revenue' => $revenue, 'costs' => $month['costs']];
    $highest = max($highest, $revenue, $month['costs']);
    if ($month['costs'] > $revenue) {
        $warning = $number; // de laatste maand met verlies
    }
}
// Bovenkant van de as afronden tot een veelvoud van 3 × 100, 1.000, ...
$unit = 10 ** max(2, strlen((string) (int) ($highest / 3)) - 1);
$axisMax = max(1, (int) ceil($highest / (3 * $unit))) * 3 * $unit;

$statusBadges = [
    'requested' => ['Wacht', 'wait'],
    'open' => ['Wacht', 'wait'],
    'assigned' => ['Toegewezen', 'busy'],
    'accepted' => ['Toegewezen', 'busy'],
    'en_route' => ['Onderweg', 'busy'],
    'on_site' => ['Ter plaatse', 'busy'],
];

$days = ['Zondag', 'Maandag', 'Dinsdag', 'Woensdag', 'Donderdag', 'Vrijdag', 'Zaterdag'];
$fullMonths = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
$today = $days[(int) date('w')] . ' ' . (int) date('j') . ' ' . $fullMonths[(int) date('n')] . ' ' . $currentYear;

$customerChange = change($customers, $customersBefore);
$callChange = change($totals['handled'], $previous['handled']);
$revenueChange = change($totals['revenue'], $previous['revenue']);
$margin = $totals['revenue'] > 0 ? number_format($totals['profit'] / $totals['revenue'] * 100, 1, ',', '.') . '%' : '–';

$pageTitle = 'PechPilot – Dashboard';
$activeMenu = 'dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-dashboard.css">

<main class="admin-main dashboard">
    <header class="dashboard__top">
        <div>
            <h1>Dashboard</h1>
            <p class="muted"><?= e($today) ?> · cijfers excl. btw</p>
        </div>
        <div class="actions">
        <form class="search" method="get" action="klanten.php" role="search">
            <input type="search" name="q" placeholder="Zoek klant of nummerplaat…" aria-label="Zoek klant of nummerplaat">
            <button type="submit">Zoek</button>
        </form>
        <a class="action action--round" href="oproepen.php" aria-label="Oproepen bekijken"><img src="../assets/img/icon-nav-oproepen.svg" alt="" width="20" height="20"></a>
        <form class="year-picker" method="get">
            <label for="year">Jaar</label>
            <select id="year" name="year" onchange="this.form.submit()">
                <?php foreach ($years as $option): ?>
                    <option value="<?= $option ?>" <?= $option === $year ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit">Toon</button></noscript>
        </form>
        <a class="action action--primary" href="?year=<?= $year ?>&amp;export=1">Exporteer rapport</a>
        </div>
    </header>

    <ul class="kpis">
        <li class="kpi">
            <div class="kpi__head">
                <a class="kpi__link" href="klanten.php?tab=actief">Actieve klanten</a>
                <span class="kpi__icon"><img src="../assets/img/icon-kpi-klanten.svg" alt="" width="18" height="18"></span>
            </div>
            <strong class="kpi__value"><?= number_format($customers, 0, ',', '.') ?></strong>
            <p class="kpi__note">
                <?php if ($customerChange !== null): ?>
                    <span class="chip"><?= e($customerChange) ?></span> t.o.v. <?= $year - 1 ?>
                <?php else: ?>
                    met een lopend abonnement
                <?php endif; ?>
            </p>
        </li>
        <li class="kpi">
            <div class="kpi__head">
                <a class="kpi__link" href="pechverhelpers.php">Afgehandelde oproepen</a>
                <span class="kpi__icon"><img src="../assets/img/icon-kpi-oproepen.svg" alt="" width="18" height="18"></span>
            </div>
            <strong class="kpi__value"><?= number_format($totals['handled'], 0, ',', '.') ?></strong>
            <p class="kpi__note">
                <?php if ($callChange !== null): ?>
                    <span class="chip"><?= e($callChange) ?></span>
                <?php endif; ?>
                <?= $customers > 0 ? 'Ø ' . number_format($totals['handled'] / $customers, 2, ',', '.') . ' per klant' : 'in ' . $year ?>
            </p>
        </li>
        <li class="kpi">
            <div class="kpi__head">
                <a class="kpi__link" href="financien.php">Omzet</a>
                <span class="kpi__icon"><img src="../assets/img/icon-kpi-omzet.svg" alt="" width="18" height="18"></span>
            </div>
            <strong class="kpi__value"><?= euro($totals['revenue']) ?></strong>
            <p class="kpi__note">
                <?php if ($revenueChange !== null): ?>
                    <span class="chip"><?= e($revenueChange) ?></span>
                <?php endif; ?>
                abonnementen + extra
            </p>
        </li>
        <li class="kpi kpi--dark">
            <div class="kpi__head">
                <a class="kpi__link" href="financien.php">Nettowinst</a>
                <span class="kpi__icon"><img src="../assets/img/icon-kpi-winst.svg" alt="" width="18" height="18"></span>
            </div>
            <strong class="kpi__value"><?= euro($totals['profit']) ?></strong>
            <p class="kpi__note">marge <?= e($margin) ?></p>
        </li>
    </ul>

    <div class="dashboard__row">
        <section class="panel chart" aria-labelledby="chart-title">
            <div class="chart__head">
                <div>
                    <h2 id="chart-title">Omzet vs. kosten pechverhelpers</h2>
                    <p class="muted small">Per maand, <?= $year ?></p>
                </div>
                <p class="legend">
                    <span class="legend__key legend__key--revenue">Omzet</span>
                    <span class="legend__key legend__key--costs">Kosten (€100/oproep)</span>
                </p>
            </div>

            <div class="plot">
                <div class="plot__axis" aria-hidden="true">
                    <?php for ($step = 3; $step >= 0; $step--): ?>
                        <span><?= euro($axisMax / 3 * $step) ?></span>
                    <?php endfor; ?>
                </div>
                <ul class="plot__months">
                    <?php foreach ($chart as $number => $values): ?>
                        <?php $text = $monthNames[$number] . ': omzet ' . euro($values['revenue']) . ', kosten ' . euro($values['costs']); ?>
                        <li class="plot__month" title="<?= e($text) ?>">
                            <span class="plot__bars" aria-hidden="true">
                                <span class="plot__bar plot__bar--revenue" style="height: <?= round($values['revenue'] / $axisMax * 100, 2) ?>%"></span>
                                <span class="plot__bar plot__bar--costs" style="height: <?= round($values['costs'] / $axisMax * 100, 2) ?>%"></span>
                            </span>
                            <span class="plot__label" aria-hidden="true"><?= $monthNames[$number] ?></span>
                            <span class="visually-hidden"><?= e($text) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php if ($warning !== null): ?>
                <p class="warning">
                    <img src="../assets/img/icon-info.svg" alt="" width="18" height="18">
                    <?= e(ucfirst($fullMonths[$warning])) ?>: kosten (<?= euro($chart[$warning]['costs']) ?>) hoger dan omzet (<?= euro($chart[$warning]['revenue']) ?>).
                </p>
            <?php endif; ?>
        </section>

        <section class="panel breakdown" aria-labelledby="breakdown-title">
            <h2 id="breakdown-title">Winstgevendheid <?= $year ?></h2>
            <dl>
                <div>
                    <dt>Abonnementen <span><?= $totals['vehicles'] ?> × voertuigabonnement</span></dt>
                    <dd>+ <?= euro($totals['subscriptions']) ?></dd>
                </div>
                <div>
                    <dt>Extra oproepen <span><?= $totals['extraCalls'] ?> × €80 (excl. btw)</span></dt>
                    <dd>+ <?= euro($totals['extra']) ?></dd>
                </div>
                <div>
                    <dt>Uitbetalingen pechverhelpers <span><?= $totals['handled'] ?> oproepen</span></dt>
                    <dd class="negative">− <?= euro($totals['costs']) ?></dd>
                </div>
                <div class="breakdown__total">
                    <dt>Nettowinst</dt>
                    <dd><?= euro($totals['profit']) ?></dd>
                </div>
            </dl>
            <div class="breakeven">
                <h3>Break-even</h3>
                <p>Een klant is winstgevend tot 2 oproepen per jaar (€200 ÷ €100). Bij de 3e oproep verliezen we €100; vanaf de 4e dekt de €80-toeslag het grootste deel.</p>
            </div>
        </section>
    </div>

    <section class="panel live" aria-labelledby="live-title">
        <div class="live__head">
            <h2 id="live-title">Live oproepen</h2>
            <span class="status status--wait"><?= $activeCalls ?> actief</span>
            <a class="live__all" href="oproepen.php">Alle oproepen</a>
        </div>
        <div class="live__scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Oproep</th>
                        <th scope="col">Klant</th>
                        <th scope="col">Locatie</th>
                        <th scope="col">Pechverhelper</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aangevraagd</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($liveCalls as $call): ?>
                        <?php
                        $requested = $call['requested_at'] === null ? null : new DateTimeImmutable($call['requested_at']);
                        $customer = trim($call['customer_first'] . ' ' . $call['customer_last']);
                        $helper = trim($call['employee_first'] . ' ' . $call['employee_last']);
                        [$label, $tone] = $statusBadges[$call['status']];
                        ?>
                        <tr>
                            <td><strong>#<?= e(($requested ? $requested->format('Y') : (string) $currentYear) . '-' . str_pad((string) $call['id'], 4, '0', STR_PAD_LEFT)) ?></strong></td>
                            <td><strong><?= e($customer !== '' ? $customer : 'Onbekende klant') ?></strong></td>
                            <td><?= e($call['breakdown_address'] ?? '—') ?></td>
                            <td><?= e($helper !== '' ? $helper : '—') ?></td>
                            <td><span class="status status--<?= $tone ?>"><?= e($label) ?></span></td>
                            <td><?= $requested ? e($requested->format($requested->format('Y-m-d') === date('Y-m-d') ? 'H:i' : 'd/m H:i')) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($liveCalls === []): ?>
                        <tr><td colspan="6">Geen lopende oproepen.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Uitbetalingen van de ingelogde pechverhelper (issue #39). Design: Figma P5.
User::requireRole('employee');

$rows = HelperCalls::payouts((int) Employee::findIdByUserId((int) $_SESSION['user_id']));

// Totaal van deze maand, verdeeld over de weken (dag 1-7, 8-14, 15-21, rest).
$weeks = [1 => 0.0, 0.0, 0.0, 0.0];
$count = 0;
foreach ($rows as $row) {
    $done = new DateTimeImmutable($row['done_at']);
    if ($done->format('Y-m') === date('Y-m')) {
        $weeks[min(4, intdiv((int) $done->format('j') - 1, 7) + 1)] += (float) $row['amount'];
        $count++;
    }
}
$highest = max($weeks) ?: 1;
$showAll = isset($_GET['alles']);
$months = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];

$activeTab = 'uitbetalingen';
$pageTitle = 'PechPilot – Uitbetalingen';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-pechverhelper.php';
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-paginas.css">

<main class="assigned-calls-page helper-page">
    <h1>Uitbetalingen</h1>
    <section class="helper-card helper-card--dark">
        <p class="helper-eyebrow"><?= e($months[(int) date('n')] . ' ' . date('Y')) ?></p>
        <p class="helper-total">€<?= number_format(array_sum($weeks), 2, ',', '.') ?></p>
        <p><?= $count ?> afgehandelde oproepen × €100</p>
        <ul class="helper-bars">
            <?php foreach ($weeks as $week => $amount): ?>
                <li title="<?= e(euro($amount)) ?>">
                    <span style="height: <?= max(4, round($amount / $highest * 56)) ?>px"></span>
                    W<?= $week ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <div class="helper-row">
        <h2>Recente oproepen</h2>
        <?php if (count($rows) > 5): ?>
            <a href="<?= $showAll ? 'uitbetalingen.php' : '?alles=1' ?>"><?= $showAll ? 'Minder tonen' : 'Alles bekijken' ?></a>
        <?php endif; ?>
    </div>

    <?php foreach ($showAll ? $rows : array_slice($rows, 0, 5) as $row): ?>
        <article class="helper-card helper-row">
            <span>
                <strong><?= e((string) ($row['problem_description'] ?? 'Pechoproep')) ?></strong>
                <span class="helper-muted"><?= e((string) $row['breakdown_address']) ?> · <?= e(shortDate($row['done_at'])) ?></span>
            </span>
            <span class="helper-amount">
                <strong>€<?= number_format((float) $row['amount'], 2, ',', '.') ?></strong>
                <span class="helper-badge<?= $row['paid_at'] === null ? '' : ' helper-badge--paid' ?>"><?= $row['paid_at'] === null ? 'In verwerking' : 'Uitbetaald' ?></span>
            </span>
        </article>
    <?php endforeach; ?>
    <?php if ($rows === []): ?>
        <section class="assigned-calls-empty">
            <h2>Nog geen uitbetalingen</h2>
            <p>Na het afsluiten van een oproep verschijnt die hier.</p>
        </section>
    <?php endif; ?>
</main>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// De actieve oproep: vertrekken, ter plaatse en afsluiten (issues #30, #31, #32).
User::requireRole('employee');

$employeeId = (int) Employee::findIdByUserId((int) $_SESSION['user_id']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $callId = (int) ($_POST['id'] ?? 0);
    $ok = hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''));
    if ($ok) {
        $ok = match ((string) ($_POST['action'] ?? '')) {
            'depart' => HelperCalls::depart($employeeId, $callId),
            'arrive' => HelperCalls::arrive($employeeId, $callId),
            'close' => HelperCalls::close(
                $employeeId,
                $callId,
                (string) ($_POST['resolution'] ?? ''),
                mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 1000)
            ),
            default => false,
        };
    }
    $closed = $ok && ($_POST['action'] ?? '') === 'close';
    $_SESSION['flash_call'] = $ok
        ? ($closed ? 'Dossier afgesloten. Je uitbetaling van €100 is geregistreerd.' : 'Status bijgewerkt.')
        : 'Dat lukte niet. Rond eerst je lopende oproep af of laad de pagina opnieuw.';

    // Post/Redirect/Get: F5 voert de actie zo niet een tweede keer uit.
    header('Location: actief.php' . ($closed ? '' : '?id=' . $callId));
    exit;
}

$message = $_SESSION['flash_call'] ?? null;
unset($_SESSION['flash_call']);
$call = HelperCalls::findActive($employeeId, isset($_GET['id']) ? (int) $_GET['id'] : null);

$steps = ['Aanvaard', 'Onderweg', 'Ter plaatse', 'Afgerond'];
$current = match ($call['status'] ?? '') {
    'en_route' => 1,
    'on_site' => 2,
    default => 0,
};

$activeTab = 'actief';
$pageTitle = 'PechPilot – Actieve oproep';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-pechverhelper.php';
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-paginas.css">

<main class="assigned-calls-page helper-page<?= $call !== null ? ' helper-page--with-map' : '' ?>">
    <h1>Actieve oproep</h1>
    <?php if ($message !== null): ?>
        <p class="helper-note" role="status"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($call === null): ?>
        <section class="assigned-calls-empty">
            <h2>Geen actieve oproep</h2>
            <p>Kies een oproep in je lijst.</p>
            <p><a class="helper-button" href="oproepen.php">Naar mijn oproepen</a></p>
        </section>
    <?php else: ?>
        <div class="helper-active-layout">
            <section class="helper-route-map" aria-label="Route naar klant">
                <article class="helper-route-map__summary">
                    <span class="helper-route-map__icon" aria-hidden="true">⌖</span>
                    <span><strong>Over 800 m rechtsaf</strong><small>Richting 140 Brussel</small></span>
                    <span class="helper-route-map__time"><strong>12 min</strong><small>14:18</small></span>
                </article>
                <span class="helper-route-map__yellow-route" aria-hidden="true"></span>
                <span class="helper-route-map__helper" aria-label="Jouw locatie"></span>
                <span class="helper-route-map__customer" aria-label="Locatie klant"></span>
            </section>

            <section class="helper-card">
                <h2><?= e(trim($call['first_name'] . ' ' . $call['last_name']) ?: 'Onbekende klant') ?></h2>
                <p class="helper-muted"><?= e((string) ($call['problem_description'] ?? 'Geen omschrijving')) ?> · <?= e(trim($call['brand'] . ' ' . $call['model'] . ' ' . $call['licence_plate'])) ?></p>
                <p><?= e((string) ($call['breakdown_address'] ?? 'Geen adres')) ?></p>
                <?php if (!empty($call['phone'])): ?>
                    <p><a class="helper-button helper-button--light" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $call['phone'])) ?>">Bel <?= e($call['phone']) ?></a></p>
                <?php endif; ?>
                <ol class="helper-steps">
                    <?php foreach ($steps as $index => $step): ?>
                        <li<?= $index <= $current ? ' class="done"' : '' ?>><?= $step ?></li>
                    <?php endforeach; ?>
                </ol>

                <form method="post" action="actief.php">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="id" value="<?= (int) $call['id'] ?>">
                    <?php if ($current === 0): ?>
                        <button class="helper-button" name="action" value="depart">Ik vertrek</button>
                    <?php elseif ($current === 1): ?>
                        <button class="helper-button" name="action" value="arrive">Ik ben ter plaatse</button>
                    <?php else: ?>
                        <fieldset class="helper-choices">
                            <legend>Hoe is de pech opgelost?</legend>
                            <?php foreach (HelperCalls::RESOLUTIONS as $value => $label): ?>
                                <label><input type="radio" name="resolution" value="<?= $value ?>" required> <?= $label ?></label>
                            <?php endforeach; ?>
                        </fieldset>
                        <label class="helper-label" for="notes">Notities</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="1000"></textarea>
                        <button class="helper-button" name="action" value="close">Dossier afsluiten</button>
                    <?php endif; ?>
                </form>
            </section>

        </div>
    <?php endif; ?>
</main>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

User::requireRole('employee');

$activeTab = 'actief';
$pageTitle = 'PechPilot – Actieve oproep';
$firstName = trim((string) ($_SESSION['first_name'] ?? ''));
$displayName = $firstName !== '' ? $firstName : 'Pechverhelper';
$initials = strtoupper(substr($displayName, 0, 1));
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-actief.css">

<main class="active-call-page">
    <aside class="active-call-sidebar" aria-label="Pechverhelper navigatie">
        <a class="active-call-sidebar__brand" href="oproepen.php" aria-label="PechPilot">
            <span class="active-call-sidebar__brand-mark">P</span>
            <strong>PechPilot</strong>
        </a>
        <nav class="active-call-sidebar__nav" aria-label="Hoofdnavigatie">
            <a class="active-call-sidebar__link" href="oproepen.php">
                <span aria-hidden="true">♧</span>
                Oproepen
            </a>
            <a class="active-call-sidebar__link active-call-sidebar__link--active" href="actief.php" aria-current="page">
                <span aria-hidden="true">⌖</span>
                Actief
            </a>
            <a class="active-call-sidebar__link" href="uitbetalingen.php">
                <span aria-hidden="true">€</span>
                Uitbetalingen
            </a>
            <a class="active-call-sidebar__link" href="profiel.php">
                <span aria-hidden="true">♙</span>
                Profiel
            </a>
        </nav>
        <div class="active-call-sidebar__profile">
            <span class="active-call-sidebar__avatar"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
            <span>
                <strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
                <small>Pechverhelper</small>
            </span>
        </div>
    </aside>

    <section class="active-call-content">
        <p class="active-call-content__error" id="active-call-error" role="alert" hidden></p>
        <div id="active-call" aria-live="polite">
            <p class="active-call-content__loading">Actieve oproep laden…</p>
        </div>
    </section>

    <section class="active-call-map" aria-label="Route naar klant" id="active-call-map">
        <div class="active-call-map__route active-call-map__route--vertical"></div>
        <div class="active-call-map__route active-call-map__route--horizontal"></div>
        <span class="active-call-map__helper" aria-label="Jouw locatie"></span>
        <span class="active-call-map__customer" aria-label="Locatie klant"></span>
    </section>
</main>

<?php require __DIR__ . '/../includes/nav-pechverhelper.php'; ?>
<script src="../assets/js/pechverhelper-actief.js"></script>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

User::requireRole('employee');

$callId = (int) ($_GET['call_id'] ?? 0);
$pageTitle = 'PechPilot – Dossier afsluiten';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-actief.css">
<main class="active-call-page active-call-page--dossier">
    <section class="active-call-content">
        <article class="active-call-card">
            <span class="active-call-card__status">Ter plaatse</span>
            <h1>Dossier afsluiten</h1>
            <p>Oproep #<?= $callId > 0 ? $callId : '—' ?> is ter plaatse gemeld.</p>
            <a class="active-call-card__button" href="actief.php">Terug naar actieve oproep</a>
        </article>
    </section>
</main>
</body>
</html>

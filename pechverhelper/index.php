<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Tijdelijke startpagina voor de pechverhelper (issue #50): hier kom je terecht na het inloggen.
// TODO (issue #12): alleen een ingelogde pechverhelper mag deze pagina zien.

$firstName = $_SESSION['first_name'] ?? '';

$pageTitle = 'PechPilot – Start';
require __DIR__ . '/../includes/header.php';
?>
<main style="padding: var(--space-6);">
    <h1>Welkom<?= $firstName !== '' ? ', ' . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') : '' ?></h1>
    <p>Je bent ingelogd als pechverhelper. Deze pagina wordt later uitgewerkt.</p>
</main>
</body>
</html>

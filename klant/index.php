<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Tijdelijke startpagina voor de klant (issue #50): hier kom je terecht na het inloggen.
// Alleen een ingelogde klant mag deze pagina zien (issue #12).
User::requireRole('customer');

$firstName = $_SESSION['first_name'] ?? '';

$pageTitle = 'PechPilot – Start';
require __DIR__ . '/../includes/header.php';
?>
<main style="padding: var(--space-6);">
    <h1>Welkom<?= $firstName !== '' ? ', ' . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') : '' ?></h1>
    <p>Je bent ingelogd als klant. Deze pagina wordt later uitgewerkt.</p>
    <p><a class="btn btn--primary" href="profiel.php">Mijn profiel</a></p>
    <p><a href="../logout.php">Uitloggen</a></p>
</main>
</body>
</html>

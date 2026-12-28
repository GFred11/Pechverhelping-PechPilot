<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Admin: profiel van de ingelogde beheerder. Design: Figma A6 · Profiel.
User::requireRole('admin');

$profile = Overview::profile((int) $_SESSION['user_id']) ?? [];

$activeMenu = 'profiel';
$pageTitle = 'PechPilot – Profiel';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-dashboard.css">

<main class="admin-main dashboard">
    <h1>Profiel</h1>
    <section class="panel profile" aria-label="Mijn gegevens">
        <dl>
            <div><dt>Naam</dt><dd><?= e(trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''))) ?: '—' ?></dd></div>
            <div><dt>Rol</dt><dd>Beheerder</dd></div>
            <div><dt>E-mail</dt><dd><?= e((string) ($profile['email'] ?? '—')) ?></dd></div>
            <div><dt>Telefoon</dt><dd><?= e((string) ($profile['phone'] ?: '—')) ?></dd></div>
        </dl>
    </section>
    <p><a class="action action--danger" href="../logout.php">Uitloggen</a></p>
</main>
</body>
</html>

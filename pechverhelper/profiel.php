<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../includes/admin-helpers.php';

// Profiel van de pechverhelper. Design: Figma P6.
User::requireRole('employee');

$userId = (int) $_SESSION['user_id'];
$profile = Overview::profile($userId) ?? [];
$employee = Employee::findByUserId($userId);
$isAvailable = $employee !== null && $employee->isAvailable();
$name = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')) ?: 'Pechverhelper';

$activeTab = 'profiel';
$pageTitle = 'PechPilot – Profiel';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-pechverhelper.php';
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-paginas.css">

<main class="assigned-calls-page helper-page">
    <h1>Profiel</h1>
    <section class="helper-card">
        <h2><?= e($name) ?></h2>
        <p class="helper-muted"><?= e((string) $employee?->getEmployeeNo()) ?></p>
    </section>

    <section class="assigned-calls-notice" aria-label="Beschikbaarheid">
        <span>
            <strong id="availability-label"><?= $isAvailable ? 'Je bent beschikbaar' : 'Je bent niet beschikbaar' ?></strong>
            <small id="availability-description"><?= $isAvailable ? 'Je ontvangt nieuwe oproepen in je buurt' : 'Je ontvangt momenteel geen nieuwe oproepen' ?></small>
        </span>
        <button type="button" id="availability-toggle" role="switch" aria-label="Beschikbaarheid"
            class="assigned-calls-notice__toggle<?= $isAvailable ? ' assigned-calls-notice__toggle--active' : '' ?>"
            aria-checked="<?= $isAvailable ? 'true' : 'false' ?>" data-available="<?= $isAvailable ? 'true' : 'false' ?>"></button>
    </section>
    <p class="assigned-calls-page__availability-error" id="availability-error" role="alert" hidden></p>

    <h2>Mijn gegevens</h2>
    <dl class="helper-card">
        <dt>E-mail</dt>
        <dd><?= e((string) ($profile['email'] ?? '—')) ?></dd>
        <dt>Telefoon</dt>
        <dd><?= e((string) ($profile['phone'] ?: '—')) ?></dd>
    </dl>

    <a class="helper-logout" href="../logout.php">Uitloggen</a>
</main>
<script src="../assets/js/mijn-oproepen.js"></script>
</body>
</html>

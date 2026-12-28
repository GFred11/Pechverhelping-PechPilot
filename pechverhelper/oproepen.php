<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

User::requireRole('employee');

$activeTab = 'oproepen';
$pageTitle = 'PechPilot – Mijn oproepen';
$firstName = trim((string) ($_SESSION['first_name'] ?? ''));
$displayName = $firstName !== '' ? $firstName : 'Pechverhelper';
$initials = strtoupper(substr($displayName, 0, 1));
$employee = Employee::findByUserId((int) $_SESSION['user_id']);
$isAvailable = $employee !== null && $employee->isAvailable();
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-pechverhelper.php';
?>

<main class="assigned-calls-page">
    <header class="assigned-calls-page__header">
        <p class="assigned-calls-page__eyebrow">Pechverhelper · <?= htmlspecialchars((string) $employee?->getEmployeeNo(), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="assigned-calls-page__title-row">
            <h1>Hoi <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h1>
            <span class="assigned-calls-page__avatar" aria-label="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <section class="assigned-calls-notice" aria-label="Beschikbaarheid">
            <span>
                <strong id="availability-label"><?= $isAvailable ? 'Je bent beschikbaar' : 'Je bent niet beschikbaar' ?></strong>
                <small id="availability-description"><?= $isAvailable ? 'Je ontvangt nieuwe oproepen in je buurt' : 'Je ontvangt momenteel geen nieuwe oproepen' ?></small>
            </span>
            <button
                type="button"
                class="assigned-calls-notice__toggle<?= $isAvailable ? ' assigned-calls-notice__toggle--active' : '' ?>"
                id="availability-toggle"
                role="switch"
                aria-checked="<?= $isAvailable ? 'true' : 'false' ?>"
                aria-label="Beschikbaarheid"
                data-available="<?= $isAvailable ? 'true' : 'false' ?>"
            ></button>
        </section>
        <p class="assigned-calls-page__availability-error" id="availability-error" role="alert" hidden></p>
    </header>

    <section class="assigned-calls-map" aria-label="Kaart met oproeplocaties">
        <span class="assigned-calls-map__road assigned-calls-map__road--one"></span>
        <span class="assigned-calls-map__road assigned-calls-map__road--two"></span>
        <span class="assigned-calls-map__point assigned-calls-map__point--one"></span>
        <span class="assigned-calls-map__point assigned-calls-map__point--center"></span>
        <span class="assigned-calls-map__point assigned-calls-map__point--two"></span>
        <span class="assigned-calls-map__point assigned-calls-map__point--three"></span>
    </section>

    <section class="assigned-calls-section" aria-labelledby="assigned-calls-title">
        <h2 id="assigned-calls-title" class="assigned-calls-section__title">Toegewezen aan jou</h2>
        <p class="assigned-calls-section__source">door de centrale</p>
    </section>

    <p class="assigned-calls-page__error" id="call-error" role="alert" hidden></p>
    <div id="call-list" class="assigned-calls-page__list" aria-live="polite"></div>
</main>

<script src="../assets/js/mijn-oproepen.js"></script>
</body>
</html>

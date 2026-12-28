<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Alleen een ingelogde admin mag deze pagina zien (issue #12).
User::requireRole('admin');

$pageTitle = 'PechPilot – Oproepen';
$activeMenu = 'oproepen';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-oproepen.css">

<main class="admin-main calls-page">
    <header>
        <h1>Oproepen</h1>
        <p class="calls-page__subtitle">Alle actieve pechoproepen, live</p>
    </header>

    <ul class="stats">
        <li class="stat">
            <span class="stat__icon stat__icon--yellow">
                <img src="../assets/img/icon-users.svg" alt="" width="20" height="20">
            </span>
            <div class="stat__text">
                <span class="stat__label">Actieve oproepen</span>
                <strong class="stat__value" id="stat-active">–</strong>
                <span class="stat__note">live nu</span>
            </div>
        </li>
        <li class="stat">
            <span class="stat__icon stat__icon--red">
                <img src="../assets/img/icon-alert.svg" alt="" width="20" height="20">
            </span>
            <div class="stat__text">
                <span class="stat__label">Vandaag</span>
                <strong class="stat__value" id="stat-today">–</strong>
                <span class="stat__note" id="stat-completed">&nbsp;</span>
            </div>
        </li>
        <li class="stat">
            <span class="stat__icon stat__icon--blue">
                <img src="../assets/img/icon-euro.svg" alt="" width="20" height="20">
            </span>
            <div class="stat__text">
                <span class="stat__label">Wacht op pechverhelper</span>
                <strong class="stat__value" id="stat-waiting">–</strong>
                <span class="stat__note">nog niet toegewezen</span>
            </div>
        </li>
    </ul>

    <p class="calls-page__error" id="call-error" role="alert" hidden></p>

    <div class="calls-card">
        <table class="calls">
            <thead>
                <tr>
                    <th scope="col">Klant</th>
                    <th scope="col">Oproep</th>
                    <th scope="col">Locatie</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aangevraagd</th>
                    <th scope="col">Pechverhelper</th>
                    <th scope="col">Uitbetaling</th>
                </tr>
            </thead>
            <tbody id="call-list"></tbody>
        </table>
        <p class="calls-card__footer" id="call-count" role="status">Laden…</p>
    </div>
</main>

<script src="../assets/js/open-oproepen.js"></script>
</body>
</html>

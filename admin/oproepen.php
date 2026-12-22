<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// TODO (issue #12): alleen een admin mag deze pagina zien.
// TODO (issue #14): de sidebar toevoegen.

$pageTitle = 'PechPilot – Oproepen';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/admin-oproepen.css">

<main class="calls-page">
    <header>
        <h1>Oproepen</h1>
        <p class="calls-page__subtitle">Open pechoproepen, live</p>
    </header>

    <ul class="stats">
        <li class="stat">
            <span class="stat__label">Actieve oproepen</span>
            <strong class="stat__value" id="stat-active">–</strong>
            <span class="stat__note">live nu</span>
        </li>
        <li class="stat">
            <span class="stat__label">Vandaag</span>
            <strong class="stat__value" id="stat-today">–</strong>
            <span class="stat__note" id="stat-completed">&nbsp;</span>
        </li>
        <li class="stat">
            <span class="stat__label">Wacht op pechverhelper</span>
            <strong class="stat__value" id="stat-waiting">–</strong>
            <span class="stat__note">nog niet toegewezen</span>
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

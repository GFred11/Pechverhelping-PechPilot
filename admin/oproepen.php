<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// TODO (issue #12): alleen een admin mag deze pagina zien.
// TODO (issue #14): de sidebar toevoegen en de teller daarin tonen.

$pageTitle = 'PechPilot – Inkomende oproepen';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/admin-oproepen.css">

<main class="calls-page">
    <header class="calls-page__header">
        <h1>Inkomende oproepen</h1>
        <p class="calls-page__count" id="call-count" role="status">Laden…</p>
    </header>

    <p class="calls-page__error" id="call-error" role="alert" hidden></p>

    <ul class="calls-grid" id="call-list"></ul>
</main>

<script src="../assets/js/open-oproepen.js"></script>
</body>
</html>

<?php
// Zijbalk voor de adminpagina's (issue #14). Zet vóór de include: $activeMenu = 'dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$adminName = (string) ($_SESSION['first_name'] ?? 'Admin');

// href null = die pagina bestaat nog niet.
$menu = [
    'dashboard' => ['Dashboard', 'index.php'],
    'klanten' => ['Klanten', 'klant-toevoegen.php'],
    'helpers' => ['Pechverhelpers', null],
    'oproepen' => ['Oproepen', 'oproepen.php'],
    'financien' => ['Financiën', null],
];
?>
<link rel="stylesheet" href="../assets/css/admin-nav.css">
<aside class="admin-sidebar">
    <p class="admin-sidebar__brand">
        <span class="admin-sidebar__mark"><img src="../assets/img/icon-logo.svg" alt="" width="20" height="20"></span>
        PechPilot
    </p>

    <nav class="admin-sidebar__nav" aria-label="Beheer">
        <p class="admin-sidebar__heading">Beheer</p>
        <?php foreach ($menu as $key => [$label, $href]): ?>
            <?php $current = $key === $activeMenu; ?>
            <<?= $href === null ? 'span' : 'a href="' . $href . '"' ?>
                class="admin-sidebar__link<?= $current ? ' admin-sidebar__link--active' : '' ?><?= $href === null ? ' admin-sidebar__link--disabled' : '' ?>"
                <?= $current ? 'aria-current="page"' : '' ?>>
                <img src="../assets/img/icon-nav-<?= $key ?>.svg" alt="" width="20" height="20">
                <?= $label ?>
            </<?= $href === null ? 'span' : 'a' ?>>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar__user">
        <span class="admin-sidebar__avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($adminName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
        <span>
            <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
            <a href="../logout.php">Uitloggen</a>
        </span>
    </div>
</aside>

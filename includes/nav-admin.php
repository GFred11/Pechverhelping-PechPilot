<?php
// Zijbalk voor de adminpagina's (issue #14). Zet vóór de include: $activeMenu = 'dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$adminName = (string) ($_SESSION['first_name'] ?? 'Admin');

$menu = [
    'dashboard' => ['Dashboard', 'index.php'],
    'klanten' => ['Klanten', 'klanten.php'],
    'helpers' => ['Pechverhelpers', 'pechverhelpers.php'],
    'oproepen' => ['Oproepen', 'oproepen.php'],
    'financien' => ['Financiën', 'financien.php'],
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
            <a href="<?= $href ?>" class="admin-sidebar__link<?= $current ? ' admin-sidebar__link--active' : '' ?>" <?= $current ? 'aria-current="page"' : '' ?>>
                <img src="../assets/img/icon-nav-<?= $key ?>.svg" alt="" width="20" height="20">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar__user">
        <span class="admin-sidebar__avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($adminName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
        <span>
            <a class="admin-sidebar__profile" href="profiel.php"><strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong></a>
            <a href="../logout.php">Uitloggen</a>
        </span>
    </div>
</aside>

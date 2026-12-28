<?php
$activeTab = $activeTab ?? 'oproepen';
$tabs = [
    'oproepen' => ['label' => 'Oproepen', 'href' => 'oproepen.php'],
    'actief' => ['label' => 'Actief', 'href' => 'actief.php'],
    'uitbetalingen' => ['label' => 'Uitbetalingen', 'href' => 'uitbetalingen.php'],
    'profiel' => ['label' => 'Profiel', 'href' => 'profiel.php'],
];
$helperName = trim((string) ($_SESSION['first_name'] ?? '')) ?: 'Pechverhelper';
$symbols = ['oproepen' => '♧', 'actief' => '⌖', 'uitbetalingen' => '€', 'profiel' => '♙'];
?>
<link rel="stylesheet" href="../assets/css/pechverhelper-oproepen.css">
<aside class="assigned-calls-sidebar" aria-label="Pechverhelper navigatie">
    <a class="assigned-calls-sidebar__brand" href="oproepen.php" aria-label="PechPilot">
        <span class="assigned-calls-sidebar__brand-mark">P</span>
        <strong>PechPilot</strong>
    </a>
    <nav class="assigned-calls-sidebar__nav" aria-label="Hoofdnavigatie">
        <?php foreach ($tabs as $tab => $details): ?>
            <a class="assigned-calls-sidebar__link<?= $activeTab === $tab ? ' assigned-calls-sidebar__link--active' : '' ?>"
                href="<?= $details['href'] ?>" <?= $activeTab === $tab ? 'aria-current="page"' : '' ?>>
                <span aria-hidden="true"><?= $symbols[$tab] ?></span>
                <?= $details['label'] ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="assigned-calls-sidebar__profile" href="profiel.php">
        <span class="assigned-calls-sidebar__avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($helperName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
        <span>
            <strong><?= htmlspecialchars($helperName, ENT_QUOTES, 'UTF-8') ?></strong>
            <small>Pechverhelper</small>
        </span>
    </a>
</aside>
<nav class="pechverhelper-bottom-nav" aria-label="Navigatie pechverhelper">
    <?php foreach ($tabs as $tab => $details): ?>
        <a
            class="pechverhelper-bottom-nav__link<?= $activeTab === $tab ? ' pechverhelper-bottom-nav__link--active' : '' ?>"
            href="<?= htmlspecialchars($details['href'], ENT_QUOTES, 'UTF-8') ?>"
            <?= $activeTab === $tab ? 'aria-current="page"' : '' ?>
        >
            <span class="pechverhelper-bottom-nav__icon" aria-hidden="true">
                <?php if ($tab === 'oproepen'): ?>
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                        <path d="M10 21h4" />
                    </svg>
                <?php elseif ($tab === 'actief'): ?>
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="m3 11 18-8-8 18-2-8-8-2Z" />
                        <path d="m11 13 5-5" />
                    </svg>
                <?php elseif ($tab === 'uitbetalingen'): ?>
                    <span class="pechverhelper-bottom-nav__euro">€</span>
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="8" r="3.5" />
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                    </svg>
                <?php endif; ?>
            </span>
            <span class="pechverhelper-bottom-nav__label"><?= htmlspecialchars($details['label'], ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    <?php endforeach; ?>
</nav>

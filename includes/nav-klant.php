<?php
// Bottomnav van de klant: dezelfde op Home, Facturen en Profiel.
// Zet vóór de include:
//   $navActive = 'home' | 'facturen' | 'profiel'
//   $navRoot   = '' in de hoofdmap, '../' in klant/
//   $navProfileUrl = link naar de profielpagina
$navActive = $navActive ?? 'home';
$navRoot = $navRoot ?? '';

// Op Home en Facturen opent "Pech melden" het venster op de pagina zelf.
$navHasDialog = $navRoot === '';

$navLinks = [
    'home' => ['Home', $navRoot . 'index.php'],
    'pech' => ['Pech melden', $navRoot . 'index.php?actie=pech'],
    'facturen' => ['Facturen', $navRoot . 'index.php?pagina=facturen'],
    'profiel' => ['Profiel', $navProfileUrl],
];
$navIcons = [
    'home' => '<path d="m4 10 8-7 8 7v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M9 21v-9h6v9"/>',
    'pech' => '<path d="M10.3 4.7 3 18a1.5 1.5 0 0 0 1.3 2.2h15.4A1.5 1.5 0 0 0 21 18L13.7 4.7a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 3h.01"/>',
    'facturen' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5m-10 4h6m-6 4h6"/>',
    'profiel' => '<circle cx="12" cy="7.5" r="3.5"/><path d="M5.5 20v-1.5a4 4 0 0 1 4-4h5a4 4 0 0 1 4 4V20"/>',
];
?>
<nav class="bottom-nav" aria-label="Hoofdnavigatie">
    <ul class="nav-list">
        <?php foreach ($navLinks as $key => [$label, $href]): ?>
            <li>
                <?php if ($key === 'pech' && $navHasDialog): ?>
                    <button class="nav-item" type="button" commandfor="report" command="show-modal">
                <?php else: ?>
                    <a class="nav-item" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= $key === $navActive ? ' aria-current="page"' : '' ?>>
                <?php endif; ?>
                    <span class="nav-icon"><svg class="nav-svg" viewBox="0 0 24 24" aria-hidden="true"><?= $navIcons[$key] ?></svg></span>
                    <?= $label ?>
                <?= $key === 'pech' && $navHasDialog ? '</button>' : '</a>' ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

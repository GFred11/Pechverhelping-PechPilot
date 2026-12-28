<?php
// Gedeelde opmaak voor de lijstpagina's (Klanten, Pechverhelpers, Financiën).
// Zet vóór de include:
//   $activeMenu, $title, $subtitle, $fileName
//   $stats   = [[label, waarde, toelichting, icoon], ...]
//   $tabs    = [sleutel => label]           (eerste is 'alle')
//   $columns = ['Kolom', ...]
//   $rows    = [['tab' => sleutel, 'cells' => [['text' => .., 'sub' => .., 'tone' => ..], ...]], ...]
//   $action  = [label, href]                (optioneel)
//   Optioneel per rij:  'class' => 'css-klasse'
//   Optioneel per cel:  'key' => 'naam'  (wordt data-cell="naam", zodat JavaScript de cel terugvindt)
//                       'button' => ['label' => .., 'data' => ['naam' => waarde, ...]]  (knop i.p.v. tekst)
//   $afterList = pad naar een bestand dat onder de lijst getoond wordt (optioneel, bv. een venster + script)

$search = trim((string) ($_GET['q'] ?? ''));
$tab = (string) ($_GET['tab'] ?? 'alle');
if (!isset($tabs[$tab])) {
    $tab = 'alle';
}

// Eerst zoeken, dan per tabblad tellen, dan het gekozen tabblad tonen.
if ($search !== '') {
    $rows = array_values(array_filter($rows, static function (array $row) use ($search): bool {
        $text = '';
        foreach ($row['cells'] as $cell) {
            $text .= ' ' . $cell['text'] . ' ' . ($cell['sub'] ?? '');
        }

        return mb_stripos($text, $search) !== false;
    }));
}
$counts = array_count_values(array_column($rows, 'tab'));
$counts['alle'] = count($rows);
if ($tab !== 'alle') {
    $rows = array_values(array_filter($rows, static fn (array $row) => $row['tab'] === $tab));
}

if (isset($_GET['export'])) {
    sendCsv($fileName, $columns, array_map(static fn (array $row) => array_map(
        static fn (array $cell) => trim($cell['text'] . ' ' . ($cell['sub'] ?? '')),
        $row['cells']
    ), $rows));
}

$perPage = 10;
$pages = max(1, (int) ceil(count($rows) / $perPage));
$page = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$visible = array_slice($rows, ($page - 1) * $perPage, $perPage);

// Link naar deze pagina met dezelfde zoekterm en hetzelfde tabblad.
$link = static function (array $changes) use ($search, $tab): string {
    $query = array_filter(array_merge(['tab' => $tab, 'q' => $search], $changes), static fn ($value) => $value !== '');

    return '?' . http_build_query($query);
};

$pageTitle = 'PechPilot – ' . $title;
require __DIR__ . '/header.php';
require __DIR__ . '/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-dashboard.css">

<main class="admin-main dashboard">
    <header class="dashboard__top">
        <div>
            <h1><?= e($title) ?></h1>
            <p class="muted"><?= e($subtitle) ?></p>
        </div>
        <div class="actions">
            <a class="action action--round" href="oproepen.php" aria-label="Oproepen bekijken"><img src="../assets/img/icon-nav-oproepen.svg" alt="" width="20" height="20"></a>
            <a class="action" href="<?= e($link(['export' => '1'])) ?>">Exporteer CSV</a>
            <?php if (isset($action)): ?>
                <a class="action action--primary" href="<?= e($action[1]) ?>"><?= e($action[0]) ?></a>
            <?php endif; ?>
        </div>
    </header>

    <ul class="kpis">
        <?php foreach ($stats as [$label, $value, $note, $icon]): ?>
            <li class="kpi">
                <div class="kpi__head">
                    <span><?= e($label) ?></span>
                    <span class="kpi__icon"><img src="../assets/img/icon-<?= e($icon) ?>.svg" alt="" width="18" height="18"></span>
                </div>
                <strong class="kpi__value"><?= e($value) ?></strong>
                <p class="kpi__note"><?= e($note) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="toolbar">
        <nav class="tabs" aria-label="Filter">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="tab<?= $key === $tab ? ' tab--active' : '' ?>" href="<?= e($link(['tab' => $key])) ?>"
                    <?= $key === $tab ? 'aria-current="true"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?? 0 ?></span></a>
            <?php endforeach; ?>
        </nav>
        <form class="search" method="get" role="search">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Zoeken…" aria-label="Zoeken">
            <button type="submit">Zoek</button>
        </form>
    </div>

    <section class="panel live">
        <div class="live__scroll">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th scope="col"><?= e($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visible as $row): ?>
                        <tr<?= !empty($row['class']) ? ' class="' . e($row['class']) . '"' : '' ?>>
                            <?php foreach ($row['cells'] as $cell): ?>
                                <td<?= isset($cell['key']) ? ' data-cell="' . e($cell['key']) . '"' : '' ?>>
                                    <?php if (isset($cell['button'])): ?>
                                        <button class="action action--primary" type="button"
                                            <?php foreach ($cell['button']['data'] as $name => $value): ?>
                                                data-<?= e($name) ?>="<?= e((string) $value) ?>"
                                            <?php endforeach; ?>><?= e($cell['button']['label']) ?></button>
                                    <?php elseif (isset($cell['tone'])): ?>
                                        <span class="status status--<?= e($cell['tone']) ?>"><?= e($cell['text']) ?></span>
                                    <?php else: ?>
                                        <?= e($cell['text']) ?>
                                    <?php endif; ?>
                                    <?php if (isset($cell['sub'])): ?>
                                        <small><?= e($cell['sub']) ?></small>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($visible === []): ?>
                        <tr><td colspan="<?= count($columns) ?>">Niets gevonden.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pager">
            <span><?= count($rows) ?> resultaten · pagina <?= $page ?> van <?= $pages ?></span>
            <?php if ($page > 1): ?>
                <a class="action" href="<?= e($link(['p' => $page - 1])) ?>">Vorige</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="action" href="<?= e($link(['p' => $page + 1])) ?>">Volgende</a>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php if (isset($afterList)) {
    require $afterList;
} ?>
</body>
</html>

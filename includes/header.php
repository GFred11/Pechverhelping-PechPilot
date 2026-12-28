<?php
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (preg_match('~/(admin|klant|pechverhelper|ajax)$~', $scriptDirectory) === 1) {
    $scriptDirectory = dirname($scriptDirectory);
}

// Op Windows geeft dirname() een backslash terug voor de hoofdmap, dus die halen we ook weg.
$assetBasePath = rtrim($scriptDirectory, '/\\');
if ($assetBasePath === '.') {
    $assetBasePath = '';
}

$pageTitle = $pageTitle ?? 'PechPilot – Pechverhelping';
$escapedAssetBasePath = htmlspecialchars($assetBasePath, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="nl-BE">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $escapedAssetBasePath ?>/assets/css/variables.css">
    <link rel="stylesheet" href="<?= $escapedAssetBasePath ?>/assets/css/base.css">
    <link rel="stylesheet" href="<?= $escapedAssetBasePath ?>/assets/css/components.css">
</head>
<body>

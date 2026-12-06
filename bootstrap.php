<?php
// Zet bovenaan ELKE pagina en elk AJAX-bestand:
//   require_once __DIR__ . '/../bootstrap.php';   (vanuit klant/, admin/, ajax/, …)
//   require_once __DIR__ . '/bootstrap.php';      (vanuit de root)
//
// Dit start de sessie, laadt de config en laadt klassen automatisch:
// `new User()` zoekt vanzelf classes/User.php.

session_start();

$configFile = __DIR__ . '/includes/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

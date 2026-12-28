<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Uitloggen (issue #12): de sessie helemaal leegmaken en vernietigen.

$_SESSION = [];   // 1. alle gegevens uit de sessie wissen

// 2. het sessiekoekje in de browser laten vervallen
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();   // 3. de sessie op de server vernietigen

header('Location: login.php');
exit;

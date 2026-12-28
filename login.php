<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Inloggen voor alle rollen (issue #50, vervangt #11).
// Design: Figma L1 (klant), L2 (werknemer), L3/L4 (desktop) en L5 (account niet actief).
// Deze pagina bevat GEEN SQL: het opzoeken en controleren gebeurt in classes/User.php.

// De knoppen "Klant | Werknemer" veranderen enkel de teksten op het scherm.
// Waar je na het inloggen terechtkomt, hangt af van de rol in de database.
$isEmployeeTab = ($_GET['rol'] ?? '') === 'werknemer';

$email = '';
$error = null;
$notActive = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $isEmployeeTab = ($_POST['rol'] ?? '') === 'werknemer';

    if ($email === '' || $password === '') {
        $error = 'Vul je e-mailadres en wachtwoord in.';
    } else {
        try {
            $user = User::findByEmail($email);

            if ($user === null || !$user->canLogin($password)) {
                // Zelfde melding voor een onbekend e-mailadres en een fout wachtwoord,
                // zo kan niemand uitzoeken welke e-mailadressen bestaan.
                $error = 'Het e-mailadres of wachtwoord klopt niet.';
            } elseif (!$user->isActive()) {
                $notActive = true;
            } else {
                // Welke map hoort bij welke rol? Dat weet de User-klasse.
                $startPage = $user->getStartPage();

                if ($startPage === null) {
                    $error = 'Je account heeft nog geen rol. Neem contact op met PechPilot.';
                } else {
                    // Nieuwe sessie-id na het inloggen: beschermt tegen het overnemen van een oude sessie.
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user->getId();
                    $_SESSION['role'] = $user->getRole();
                    $_SESSION['first_name'] = $user->getFirstName();

                    if ($user->getRole() === 'employee') {
                        $employeeId = Employee::findIdByUserId($user->getId());
                        if ($employeeId !== null) {
                            $_SESSION['employee_id'] = $employeeId;
                        }
                    }

                    header('Location: ' . $startPage);
                    exit;
                }
            }
        } catch (Exception $e) {
            // Bv. geen verbinding met de database: toon een gewone melding, geen technische fout.
            $error = 'Er ging iets mis. Probeer het later opnieuw.';
        }
    }
}

$pageTitle = 'PechPilot – Inloggen';
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="<?= $escapedAssetBasePath ?>/assets/css/login.css">

<svg class="login__icons" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-wrench" viewBox="0 0 24 24">
        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-7 7a2.1 2.1 0 0 1-3-3l7-7a6 6 0 0 1 7.9-7.9z" />
    </symbol>
    <symbol id="icon-warning" viewBox="0 0 24 24">
        <path d="M10.3 4.7 3 18a1.5 1.5 0 0 0 1.3 2.2h15.4A1.5 1.5 0 0 0 21 18L13.7 4.7a2 2 0 0 0-3.4 0Z" />
        <path d="M12 9v4m0 3h.01" />
    </symbol>
</svg>

<div class="login">
    <!-- Linkerkant op desktop (L3/L4). Op een gsm is dit paneel verborgen. -->
    <aside class="login__brand">
        <span class="login__logo login__logo--dark">
            <span class="login__logo-icon"><svg><use href="#icon-wrench" /></svg></span>
            PechPilot
        </span>
        <div class="login__pitch">
            <p class="login__pitch-title">Pech onderweg? Wij komen eraan.</p>
            <p class="login__pitch-text">Jaarabonnement voor pechverhulp in heel België. 24/7 hulp, 3 pechoproepen per jaar inbegrepen.</p>
        </div>
    </aside>

    <main class="login__panel">
        <span class="login__logo login__logo--mobile">
            <span class="login__logo-icon"><svg><use href="#icon-wrench" /></svg></span>
            PechPilot
        </span>

        <form class="login__form" method="post" action="login.php" novalidate>
            <div class="login__intro">
                <h1>Welkom terug</h1>
                <p class="login__subtitle">
                    <?= $isEmployeeTab ? 'Log in met je werknemersaccount.' : 'Log in met je klantaccount om hulp te vragen.' ?>
                </p>
            </div>

            <nav class="login__tabs" aria-label="Rolkeuze">
                <a class="login__tab <?= $isEmployeeTab ? '' : 'login__tab--active' ?>" href="login.php"<?= $isEmployeeTab ? '' : ' aria-current="page"' ?>>Klant</a>
                <a class="login__tab <?= $isEmployeeTab ? 'login__tab--active' : '' ?>" href="login.php?rol=werknemer"<?= $isEmployeeTab ? ' aria-current="page"' : '' ?>>Werknemer</a>
            </nav>
            <input type="hidden" name="rol" value="<?= $isEmployeeTab ? 'werknemer' : 'klant' ?>">

            <?php if ($notActive): ?>
                <p class="login__alert" role="alert">
                    <svg class="login__alert-icon" aria-hidden="true"><use href="#icon-warning" /></svg>
                    Je account is nog niet geactiveerd. Een medewerker activeert je abonnement na je inschrijving.
                </p>
            <?php elseif ($error !== null): ?>
                <p class="login__alert" role="alert">
                    <svg class="login__alert-icon" aria-hidden="true"><use href="#icon-warning" /></svg>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <div class="field">
                <label class="field__label" for="email">E-mailadres</label>
                <input class="field__input" type="email" id="email" name="email" autocomplete="email" required
                       placeholder="<?= $isEmployeeTab ? 'naam@pechpilot.be' : 'naam@voorbeeld.be' ?>"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label class="field__label" for="password">Wachtwoord</label>
                <input class="field__input" type="password" id="password" name="password"
                       autocomplete="current-password" required placeholder="••••••••">
            </div>

            <!-- TODO: link naar de pagina "wachtwoord vergeten" zodra die bestaat (ander issue). -->
            <a class="login__link login__forgot" href="#">Wachtwoord vergeten?</a>

            <button class="btn btn--primary login__submit" type="submit">Inloggen</button>

            <?php if ($isEmployeeTab): ?>
                <div class="login__info">
                    <strong>Na het inloggen</strong>
                    <span>Pechverhelpers zien hun oproepen. Beheerders gaan naar het dashboard.</span>
                </div>
            <?php else: ?>
                <!-- TODO: link naar de registratiepagina zodra die bestaat (ander issue). -->
                <p class="login__extra">Nog geen account? <a class="login__link" href="#">Word klant</a></p>
            <?php endif; ?>
        </form>
    </main>
</div>
</body>
</html>

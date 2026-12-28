<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';

// Explicit demo only on loopback; authentic profile stays protected.
$demoMode = ($_GET['demo'] ?? '') === '1' && DemoCustomerProfile::isLocalRequest();
if (!$demoMode) {
    User::requireRole('customer');
} else {
    header('Cache-Control: no-store');
}
$profileUrl = $demoMode ? 'profiel.php?demo=1' : 'profiel.php';
$sessionScope = $demoMode ? 'demo_profile' : 'profile';
$_SESSION[$sessionScope . '_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION[$sessionScope . '_csrf'];
$notice = $_SESSION[$sessionScope . '_notice'] ?? '';
unset($_SESSION[$sessionScope . '_notice']);
$error = '';
$action = '';
$details = [];
$vehicles = [];
$subscription = null;
$usedCalls = null;
$vehicleData = ['licence_plate' => '', 'brand' => '', 'model' => '', 'year' => '', 'fuel_type' => 'none', 'vehicle_type' => 'none'];
$fuelTypes = ['gasoline' => 'Benzine', 'diesel' => 'Diesel', 'electricity' => 'Elektrisch', 'LPG' => 'LPG', 'CNG' => 'CNG', 'none' => 'Onbekend / anders'];
$vehicleTypes = ['sedan' => 'Sedan', 'hatchback' => 'Hatchback', 'SUV' => 'SUV', 'coupe' => 'Coupé', 'estate car' => 'Break', 'MPV' => 'MPV', 'motorcycle' => 'Motor', 'quad' => 'Quad', 'none' => 'Anders'];

function profileEscape(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function profilePost(string $key): string {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}
function profileDate(?DateTimeImmutable $date): string {
    if ($date === null) return '—';
    $months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    return $date->format('j') . ' ' . $months[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
}

$profile = null;
try {
    $profile = $demoMode ? new DemoCustomerProfile() : CustomerProfile::findByUserId((int) $_SESSION['user_id']);
    if ($profile === null) {
        http_response_code(404);
        $error = 'Je klantprofiel is niet beschikbaar. Neem contact op met PechPilot.';
    } else {
        $details = $profile->getDetails();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = profilePost('action');
            if (!hash_equals($csrf, profilePost('csrf'))) {
                http_response_code(403);
                $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
            } else {
                try {
                    if ($action === 'profile') {
                        foreach (array_keys($details) as $key) $details[$key] = profilePost($key);
                        $profile->saveDetails($details);
                        if (!$demoMode) $_SESSION['first_name'] = $details['first_name'];
                        $_SESSION[$sessionScope . '_notice'] = 'Je gegevens zijn opgeslagen.';
                    } elseif ($action === 'vehicle') {
                        foreach (array_keys($vehicleData) as $key) $vehicleData[$key] = profilePost($key);
                        $profile->addVehicle($vehicleData);
                        $_SESSION[$sessionScope . '_notice'] = 'Je voertuig is toegevoegd.';
                    } elseif ($action === 'remove_vehicle') {
                        $profile->removeVehicle(profilePost('vehicle_identifier'));
                        $_SESSION[$sessionScope . '_notice'] = 'Je voertuig is verwijderd.';
                    } else {
                        throw new InvalidArgumentException('Ongeldige actie.');
                    }
                    header('Location: ' . $profileUrl);
                    exit;
                } catch (InvalidArgumentException $e) {
                    $error = $e->getMessage();
                } catch (Throwable $e) {
                    $error = 'Opslaan is niet gelukt. Probeer het later opnieuw.';
                }
            }
        }
        $vehicles = $profile->getVehicles();
        $subscription = $profile->getSubscription();
        if ($subscription && $subscription->getStartDate() && $subscription->getEndDate()) {
            $usedCalls = $demoMode ? 1 : $subscription->countCallsThisYear();
        }
    }
} catch (Throwable $e) {
    $profile = null;
    http_response_code(500);
    $error = 'Je profiel kon niet worden geladen. Probeer het later opnieuw.';
}

$status = $subscription?->getStatus() ?? 'inactive';
if ($status === 'active' && !$subscription->isActive()) {
    $status = $subscription->getEndDate() && $subscription->getEndDate() < new DateTimeImmutable() ? 'expired' : 'inactive';
}
$statusLabels = ['active' => 'Actief', 'pending' => 'In afwachting', 'expired' => 'Verlopen', 'cancelled' => 'Opgezegd', 'inactive' => 'Niet actief'];
$statusBadges = ['active' => 'afgerond', 'pending' => 'nieuw', 'expired' => 'geannuleerd', 'cancelled' => 'geannuleerd', 'inactive' => 'neutraal'];
$original = $profile?->getDetails() ?? [];
$fullName = trim(($original['first_name'] ?? '') . ' ' . ($original['last_name'] ?? '')) ?: 'Mijn profiel';
$initials = mb_strtoupper(mb_substr($original['first_name'] ?? '', 0, 1) . mb_substr($original['last_name'] ?? '', 0, 1)) ?: 'PP';
$fields = [
    'first_name' => ['Voornaam', 'text', 'given-name'],
    'last_name' => ['Achternaam', 'text', 'family-name'],
    'email' => ['E-mailadres', 'email', 'email'],
    'phone' => ['Telefoonnummer (optioneel)', 'tel', 'tel'],
    'street' => ['Straat', 'text', 'address-line1'],
    'house_no' => ['Huisnummer', 'text', 'off'],
    'postal_code' => ['Postcode', 'text', 'postal-code'],
    'city' => ['Gemeente', 'text', 'address-level2'],
];
$pageTitle = 'PechPilot – Profiel';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= $escapedAssetBasePath ?>/assets/css/klant-profiel.css">
<svg xmlns="http://www.w3.org/2000/svg" hidden aria-hidden="true">
    <symbol id="profile-car" viewBox="0 0 24 24"><path d="m4 10 2-5h12l2 5M3 16v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4H3Zm2 0v3m14-3v3M7 13h1m8 0h1"/></symbol>
    <symbol id="profile-chevron" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
    <symbol id="profile-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="profile-home" viewBox="0 0 24 24"><path d="m4 10 8-7 8 7v11h-8v-7H9v7H4z"/></symbol>
    <symbol id="profile-warning" viewBox="0 0 24 24"><path d="m12 3 10 17H2L12 3Zm0 6v5m0 3h.01"/></symbol>
    <symbol id="profile-invoice" viewBox="0 0 24 24"><path d="M14 3H5v18h14V8l-5-5Zm0 0v5h5M8 12h8m-8 4h6"/></symbol>
    <symbol id="profile-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="3.5"/><path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/></symbol>
</svg>
<main class="profile-layout">
    <h1>Profiel</h1>
    <?php if ($demoMode): ?>
        <p class="profile-notice" role="note">Demoversie met nepgegevens. Wijzigingen blijven enkel in deze browsersessie.</p>
    <?php endif; ?>
    <?php if ($notice !== ''): ?>
        <p class="profile-notice" role="status"><?= profileEscape($notice) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="profile-notice profile-notice--error" role="alert"><?= profileEscape($error) ?></p>
    <?php endif; ?>
    <?php if ($profile !== null): ?>
        <details class="card profile-details"<?= $action === 'profile' ? ' open' : '' ?>>
            <summary class="profile-row" aria-label="Mijn gegevens bekijken en aanpassen">
                <span class="profile-avatar" aria-hidden="true"><?= profileEscape($initials) ?></span>
                <span class="profile-row__text">
                    <strong><?= profileEscape($fullName) ?></strong>
                    <span class="profile-muted"><?= profileEscape($original['email']) ?></span>
                </span>
                <svg class="profile-svg profile-chevron" aria-hidden="true"><use href="#profile-chevron"/></svg>
            </summary>
            <form method="post" class="profile-form">
                <h2>Mijn gegevens</h2>
                <?php if ($profile->getCustomerNo()): ?>
                    <span class="profile-muted">Klantnummer: <?= profileEscape($profile->getCustomerNo()) ?></span>
                <?php endif; ?>
                <input type="hidden" name="action" value="profile">
                <input type="hidden" name="csrf" value="<?= profileEscape($csrf) ?>">
                <div class="profile-fields">
                    <?php foreach ($fields as $key => [$label, $type, $autocomplete]): ?>
                        <div class="input-field<?= in_array($key, ['email', 'phone'], true) ? ' input-field--wide' : '' ?>">
                            <label class="input-label" for="profile-<?= profileEscape($key) ?>"><?= profileEscape($label) ?></label>
                            <input class="input" id="profile-<?= profileEscape($key) ?>" name="<?= profileEscape($key) ?>" type="<?= profileEscape($type) ?>" autocomplete="<?= profileEscape($autocomplete) ?>" value="<?= profileEscape($details[$key]) ?>" maxlength="<?= $key === 'postal_code' ? '4' : '255' ?>"<?= $key === 'postal_code' ? ' inputmode="numeric" pattern="[1-9][0-9]{3}"' : '' ?><?= $key !== 'phone' ? ' required' : '' ?>>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn--primary" type="submit">Gegevens opslaan</button>
            </form>
        </details>
        <div class="profile-columns">
            <section class="profile-section" aria-labelledby="abonnement-title">
                <h2 id="abonnement-title">Abonnement</h2>
                <div class="card">
                    <?php if ($subscription !== null): ?>
                        <dl class="profile-facts">
                            <div><dt>Status</dt><dd><span class="badge badge--<?= profileEscape($statusBadges[$status]) ?>"><?= profileEscape($statusLabels[$status]) ?></span></dd></div>
                            <div><dt>Startdatum</dt><dd><?= profileEscape(profileDate($subscription->getStartDate())) ?></dd></div>
                            <div><dt>Geldig tot</dt><dd><?= profileEscape(profileDate($subscription->getEndDate())) ?></dd></div>
                            <div><dt>Oproepen gebruikt</dt><dd><?= $usedCalls === null ? '—' : (string) $usedCalls ?> / <?= (int) ($subscription->getIncludedCalls() ?? 3) ?></dd></div>
                        </dl>
                    <?php else: ?>
                        <span class="badge badge--neutraal">Geen abonnement</span>
                        <p class="profile-muted">Er is nog geen abonnement aan je klantprofiel gekoppeld.</p>
                    <?php endif; ?>
                </div>
            </section>
            <section class="profile-section" aria-labelledby="vehicles-title">
                <div class="profile-section-heading"><h2 id="vehicles-title">Mijn voertuigen</h2></div>
                <?php if ($vehicles === []): ?>
                    <p class="profile-muted">Je hebt nog geen voertuigen toegevoegd.</p>
                <?php else: ?>
                    <ul class="profile-vehicles" role="list">
                        <?php foreach ($vehicles as $vehicle): ?>
                            <li class="card profile-row">
                                <span class="profile-icon"><svg class="profile-svg" aria-hidden="true"><use href="#profile-car"/></svg></span>
                                <span class="profile-row__text">
                                    <strong><?= profileEscape($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?></strong>
                                    <span class="profile-muted"><?= profileEscape($vehicle->getLicencePlate()) ?><?= $vehicle->getYear() ? ' · ' . (int) $vehicle->getYear() : '' ?> · <?= profileEscape($fuelTypes[$vehicle->getFuelType()] ?? 'Onbekend') ?></span>
                                </span>
                                <details class="profile-remove">
                                    <summary>
                                        <span class="profile-remove-label">Verwijder</span>
                                        <span class="profile-cancel-label">Annuleer</span>
                                        <span class="profile-sr-only"> <?= profileEscape($vehicle->getLicencePlate()) ?></span>
                                    </summary>
                                    <form method="post" class="profile-remove-form">
                                        <input type="hidden" name="action" value="remove_vehicle">
                                        <input type="hidden" name="csrf" value="<?= profileEscape($csrf) ?>">
                                        <input type="hidden" name="vehicle_identifier" value="<?= profileEscape($demoMode ? $vehicle->getLicencePlate() : (string) $vehicle->getId()) ?>">
                                        <p>Wil je <?= profileEscape($vehicle->getBrand() . ' ' . $vehicle->getModel()) ?> verwijderen uit je profiel?</p>
                                        <button class="profile-delete-button" type="submit">Ja, verwijder voertuig</button>
                                    </form>
                                </details>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <details class="card profile-details profile-add"<?= $action === 'vehicle' ? ' open' : '' ?>>
                    <summary><span class="profile-icon" aria-hidden="true"><svg class="profile-svg"><use href="#profile-plus"/></svg></span> Voertuig toevoegen <svg class="profile-svg profile-chevron" aria-hidden="true"><use href="#profile-chevron"/></svg></summary>
                    <form method="post" class="profile-form">
                        <input type="hidden" name="action" value="vehicle">
                        <input type="hidden" name="csrf" value="<?= profileEscape($csrf) ?>">
                        <div class="profile-fields">
                            <div class="input-field input-field--wide"><label class="input-label" for="licence-plate">Nummerplaat</label><input class="input" id="licence-plate" name="licence_plate" maxlength="15" placeholder="1-ABC-234" value="<?= profileEscape($vehicleData['licence_plate']) ?>" required></div>
                            <div class="input-field"><label class="input-label" for="brand">Merk</label><input class="input" id="brand" name="brand" maxlength="255" value="<?= profileEscape($vehicleData['brand']) ?>" required></div>
                            <div class="input-field"><label class="input-label" for="model">Model</label><input class="input" id="model" name="model" maxlength="255" value="<?= profileEscape($vehicleData['model']) ?>" required></div>
                            <div class="input-field input-field--wide"><label class="input-label" for="year">Bouwjaar (optioneel)</label><input class="input" id="year" name="year" type="number" min="1900" max="<?= (int) date('Y') + 1 ?>" value="<?= profileEscape($vehicleData['year']) ?>"></div>
                            <div class="input-field input-field--wide"><label class="input-label" for="fuel-type">Brandstof</label><select class="input" id="fuel-type" name="fuel_type"><?php foreach ($fuelTypes as $key => $label): ?><option value="<?= profileEscape($key) ?>"<?= $vehicleData['fuel_type'] === $key ? ' selected' : '' ?>><?= profileEscape($label) ?></option><?php endforeach; ?></select></div>
                            <div class="input-field input-field--wide"><label class="input-label" for="vehicle-type">Type voertuig</label><select class="input" id="vehicle-type" name="vehicle_type"><?php foreach ($vehicleTypes as $key => $label): ?><option value="<?= profileEscape($key) ?>"<?= $vehicleData['vehicle_type'] === $key ? ' selected' : '' ?>><?= profileEscape($label) ?></option><?php endforeach; ?></select></div>
                        </div>
                        <p class="profile-muted">Je registreert een voertuig. Dit wijzigt je abonnement of betaling niet.</p>
                        <button class="btn btn--primary" type="submit">Voertuig toevoegen</button>
                    </form>
                </details>
            </section>
        </div>
    <?php endif; ?>
    <?php if ($demoMode): ?>
        <a class="profile-logout" href="../index.php">Demo verlaten</a>
    <?php else: ?>
        <a class="profile-logout" href="../logout.php">Uitloggen</a>
    <?php endif; ?>
</main>
<nav class="profile-nav" aria-label="Hoofdnavigatie">
    <ul>
        <li><a href="../index.php"><span class="profile-nav__icon"><svg class="profile-svg" aria-hidden="true"><use href="#profile-home"/></svg></span>Home</a></li>
        <li><a href="../index.php?actie=pech"><span class="profile-nav__icon"><svg class="profile-svg" aria-hidden="true"><use href="#profile-warning"/></svg></span>Pech melden</a></li>
        <li><a href="../index.php?pagina=facturen"><span class="profile-nav__icon"><svg class="profile-svg" aria-hidden="true"><use href="#profile-invoice"/></svg></span>Facturen</a></li>
        <li><a href="<?= profileEscape($profileUrl) ?>" aria-current="page"><span class="profile-nav__icon"><svg class="profile-svg" aria-hidden="true"><use href="#profile-user"/></svg></span>Profiel</a></li>
    </ul>
</nav>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Admin: een nieuwe klant invoeren (issue #18). Design: Figma A6 · Klant toevoegen.
// Volgens de briefing word je enkel klant als een medewerker je invoert en daarna activeert (#19).
// Deze pagina bevat GEEN SQL: opslaan gebeurt in de klassen User, Customer en Vehicle.
User::requireRole('admin');

// Keuzes voor brandstof: wat de admin ziet => wat in de database komt (kolom fuel_type).
$fuelOptions = [
    'gasoline' => 'Benzine',
    'diesel' => 'Diesel',
    'electricity' => 'Elektrisch',
    'none' => 'Andere',
];

// Een voorstel voor het tijdelijke wachtwoord, bv. "a3f9c1-27". De admin mag het aanpassen.
function suggestPassword(): string
{
    return bin2hex(random_bytes(3)) . '-' . random_int(10, 99);
}

$values = [
    'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'password' => suggestPassword(),
    'street' => '', 'house_no' => '', 'postal_code' => '', 'city' => '',
    'plate' => '', 'brand' => '', 'model' => '', 'year' => '', 'fuel' => 'gasoline',
];
$errors = [];      // foutmelding per veld, bv. $errors['email'] = 'Dit e-mailadres is al in gebruik.'
$generalError = null;

// Melding na het opslaan (zie "Post/Redirect/Get" onderaan): één keer tonen, daarna weg.
$success = $_SESSION['flash_klant'] ?? null;
unset($_SESSION['flash_klant']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $values[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $user = new User();
    $customer = new Customer();
    $vehicle = new Vehicle();

    // Elke setter controleert zijn eigen waarde en gooit een Exception als die fout is.
    // check() vangt die Exception op en bewaart de melding bij het juiste veld,
    // zodat we ALLE fouten tegelijk kunnen tonen (en niet enkel de eerste).
    // fn () => ... is een korte functie die check() pas uitvoert binnen zijn try. Ze ziet $user en
    // $values vanzelf, en de setter vult dus het echte $user-object in.
    $check = function (string $field, callable $setValue) use (&$errors): void {
        try {
            $setValue();
        } catch (InvalidArgumentException $e) {
            $errors[$field] = $e->getMessage();
        }
    };

    $check('first_name', fn () => $user->setFirstName($values['first_name']));
    $check('last_name', fn () => $user->setLastName($values['last_name']));
    $check('email', fn () => $user->setEmail($values['email']));
    $check('phone', fn () => $user->setPhone($values['phone']));
    $check('password', fn () => $user->setPassword($values['password']));

    $check('street', fn () => $customer->setStreet($values['street']));
    $check('house_no', fn () => $customer->setHouseNo($values['house_no']));
    $check('postal_code', fn () => $customer->setPostalCode($values['postal_code']));
    $check('city', fn () => $customer->setCity($values['city']));

    $check('plate', fn () => $vehicle->setLicencePlate($values['plate']));
    $check('brand', fn () => $vehicle->setBrand($values['brand']));
    $check('model', fn () => $vehicle->setModel($values['model']));
    $check('fuel', fn () => $vehicle->setFuelType($values['fuel']));
    if ($values['year'] !== '' && !ctype_digit($values['year'])) {
        $errors['year'] = 'Bouwjaar moet een jaartal zijn, bv. 2021.';
    } else {
        $check('year', fn () => $vehicle->setYear($values['year'] === '' ? null : (int) $values['year']));
    }

    // Het e-mailadres mag nog niet bestaan.
    if (!isset($errors['email']) && User::emailExists($values['email'])) {
        $errors['email'] = 'Dit e-mailadres is al in gebruik.';
    }

    if ($errors === []) {
        try {
            Customer::register($user, $customer, $vehicle);

            // Post/Redirect/Get: na het opslaan doorsturen, zodat F5 de klant niet een tweede keer opslaat.
            $_SESSION['flash_klant'] = [
                'name' => $user->getFirstName() . ' ' . $user->getLastName(),
                'customer_no' => $customer->getCustomerNo(),
                'email' => $user->getEmail(),
                'password' => $values['password'],
            ];
            header('Location: klant-toevoegen.php');
            exit;
        } catch (PDOException $e) {
            // MySQL-fout 1062 = "dubbele waarde": iemand bewaarde net hetzelfde e-mailadres
            // (het e-mailadres is het enige veld dat uniek moet zijn).
            if (($e->errorInfo[1] ?? null) === 1062) {
                $errors['email'] = 'Dit e-mailadres is al in gebruik.';
            } else {
                error_log($e->getMessage());
                $generalError = 'Opslaan mislukt. Probeer het opnieuw.';
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            $generalError = 'Opslaan mislukt. Probeer het opnieuw.';
        }
    }
}

// Kleine hulpfuncties voor de HTML hieronder.
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Toont de foutmelding onder een veld (of niets).
function fieldError(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field__error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>';
}

// Extra attributen voor een veld met een fout: rode rand + schermlezers lezen de melding voor.
function errorAttributes(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"' : '';
}

$activeMenu = 'klanten';
$pageTitle = 'PechPilot – Klant toevoegen';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-klant-toevoegen.css">

<main class="admin-main add-customer">
    <header class="add-customer__header">
        <a class="add-customer__back" href="klanten.php" aria-label="Terug naar klanten">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7" /></svg>
        </a>
        <div>
            <h1>Klant toevoegen</h1>
            <p class="add-customer__subtitle">Stap 1 van 2: gegevens invoeren. Daarna activeer je het abonnement.</p>
        </div>
    </header>

    <?php if ($success !== null): ?>
        <div class="add-customer__notice add-customer__notice--success" role="status">
            <strong><?= e($success['name']) ?> is aangemaakt als klant <?= e((string) $success['customer_no']) ?>.</strong>
            <span>Status: niet actief. Geef de klant deze gegevens door: <?= e($success['email']) ?> · tijdelijk wachtwoord <code><?= e($success['password']) ?></code></span>
        </div>
    <?php endif; ?>

    <?php if ($generalError !== null || $errors !== []): ?>
        <div class="add-customer__notice add-customer__notice--error" role="alert">
            <?= e($generalError ?? 'Niet alles is correct ingevuld. Kijk de rode velden na.') ?>
        </div>
    <?php endif; ?>

    <form class="add-customer__layout" method="post" action="klant-toevoegen.php" novalidate>
        <div class="card add-customer__form">
            <section>
                <h2>Persoonsgegevens</h2>
                <div class="add-customer__row">
                    <div class="field">
                        <label class="field__label" for="first_name">Voornaam</label>
                        <input class="field__input" id="first_name" name="first_name" autocomplete="off" value="<?= e($values['first_name']) ?>"<?= errorAttributes($errors, 'first_name') ?>>
                        <?= fieldError($errors, 'first_name') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="last_name">Achternaam</label>
                        <input class="field__input" id="last_name" name="last_name" autocomplete="off" value="<?= e($values['last_name']) ?>"<?= errorAttributes($errors, 'last_name') ?>>
                        <?= fieldError($errors, 'last_name') ?>
                    </div>
                </div>
                <div class="add-customer__row">
                    <div class="field">
                        <label class="field__label" for="email">E-mailadres</label>
                        <input class="field__input" type="email" id="email" name="email" autocomplete="off" placeholder="naam@voorbeeld.be" value="<?= e($values['email']) ?>"<?= errorAttributes($errors, 'email') ?>>
                        <?= fieldError($errors, 'email') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="phone">Telefoon</label>
                        <input class="field__input" type="tel" id="phone" name="phone" autocomplete="off" placeholder="+32 471 23 45 67" value="<?= e($values['phone']) ?>"<?= errorAttributes($errors, 'phone') ?>>
                        <?= fieldError($errors, 'phone') ?>
                    </div>
                </div>
                <div class="add-customer__row">
                    <div class="field">
                        <label class="field__label" for="password">Tijdelijk wachtwoord</label>
                        <input class="field__input" id="password" name="password" autocomplete="off" value="<?= e($values['password']) ?>"<?= errorAttributes($errors, 'password') ?>>
                        <p class="field__hint">Minstens 8 tekens. Geef het door aan de klant.</p>
                        <?= fieldError($errors, 'password') ?>
                    </div>
                </div>
            </section>

            <section>
                <h2>Adres</h2>
                <div class="add-customer__row add-customer__row--street">
                    <div class="field">
                        <label class="field__label" for="street">Straat</label>
                        <input class="field__input" id="street" name="street" autocomplete="off" value="<?= e($values['street']) ?>"<?= errorAttributes($errors, 'street') ?>>
                        <?= fieldError($errors, 'street') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="house_no">Nr.</label>
                        <input class="field__input" id="house_no" name="house_no" autocomplete="off" value="<?= e($values['house_no']) ?>"<?= errorAttributes($errors, 'house_no') ?>>
                        <?= fieldError($errors, 'house_no') ?>
                    </div>
                </div>
                <div class="add-customer__row add-customer__row--city">
                    <div class="field">
                        <label class="field__label" for="postal_code">Postcode</label>
                        <input class="field__input" id="postal_code" name="postal_code" inputmode="numeric" autocomplete="off" value="<?= e($values['postal_code']) ?>"<?= errorAttributes($errors, 'postal_code') ?>>
                        <?= fieldError($errors, 'postal_code') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="city">Gemeente</label>
                        <input class="field__input" id="city" name="city" autocomplete="off" value="<?= e($values['city']) ?>"<?= errorAttributes($errors, 'city') ?>>
                        <?= fieldError($errors, 'city') ?>
                    </div>
                </div>
            </section>

            <section>
                <h2>Voertuig</h2>
                <div class="add-customer__row add-customer__row--vehicle">
                    <div class="field">
                        <label class="field__label" for="plate">Nummerplaat</label>
                        <input class="field__input" id="plate" name="plate" autocomplete="off" placeholder="1-ABC-123" value="<?= e($values['plate']) ?>"<?= errorAttributes($errors, 'plate') ?>>
                        <?= fieldError($errors, 'plate') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="brand">Merk</label>
                        <input class="field__input" id="brand" name="brand" autocomplete="off" value="<?= e($values['brand']) ?>"<?= errorAttributes($errors, 'brand') ?>>
                        <?= fieldError($errors, 'brand') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="model">Model</label>
                        <input class="field__input" id="model" name="model" autocomplete="off" value="<?= e($values['model']) ?>"<?= errorAttributes($errors, 'model') ?>>
                        <?= fieldError($errors, 'model') ?>
                    </div>
                    <div class="field">
                        <label class="field__label" for="year">Bouwjaar</label>
                        <input class="field__input" id="year" name="year" inputmode="numeric" autocomplete="off" value="<?= e($values['year']) ?>"<?= errorAttributes($errors, 'year') ?>>
                        <?= fieldError($errors, 'year') ?>
                    </div>
                </div>

                <fieldset class="chips"<?= isset($errors['fuel']) ? ' aria-describedby="fuel-error"' : '' ?>>
                    <legend class="field__label">Brandstof</legend>
                    <div class="chips__list">
                        <?php foreach ($fuelOptions as $value => $label): ?>
                            <label class="chip">
                                <input type="radio" name="fuel" value="<?= e($value) ?>"<?= $values['fuel'] === $value ? ' checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= fieldError($errors, 'fuel') ?>
                </fieldset>
            </section>
        </div>

        <aside class="card add-customer__next" aria-labelledby="next-title">
            <h2 id="next-title">Wat gebeurt er hierna?</h2>
            <ol class="steps">
                <li class="steps__item steps__item--current">
                    <span class="steps__number">1</span>
                    <span><strong>Klant wordt aangemaakt</strong><small>Status "Niet actief", kan nog niet inloggen</small></span>
                </li>
                <li class="steps__item">
                    <span class="steps__number">2</span>
                    <span><strong>Jij activeert het abonnement</strong><small>1 jaar · 3 oproepen inbegrepen · factuur €242</small></span>
                </li>
                <li class="steps__item">
                    <span class="steps__number">3</span>
                    <span><strong>Klant kan inloggen</strong><small>Met de gegevens die je hier invoert</small></span>
                </li>
            </ol>
            <div class="price">
                <span class="price__label">Jaarabonnement</span>
                <p class="price__amount"><strong>€200</strong> <span>excl. btw · €242 incl.</span></p>
            </div>
        </aside>

        <div class="add-customer__actions">
            <a class="btn btn--secondary" href="klanten.php">Annuleren</a>
            <button class="btn btn--primary" type="submit">Klant opslaan</button>
        </div>
    </form>
</main>
</body>
</html>

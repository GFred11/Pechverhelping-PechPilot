<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Admin: klantenlijst met de knop "Activeren" (issue #19). Design: Figma A2 · Klanten + A7 · Klant activeren.
// Zoeken, filters, KPI's en paginering horen bij issue #36 (A2 · Klantenoverzicht + zoeken).
User::requireRole('admin');

$customers = Customer::findAllForAdmin();

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Een datum in het Nederlands, bv. "28 dec 2026".
function shortDate(DateTimeInterface $date): string
{
    $months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    return $date->format('j') . ' ' . $months[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
}

// Een bedrag in euro, bv. "€242,00".
function euro(float $amount): string
{
    return '€' . number_format($amount, 2, ',', '.');
}

// Het abonnement start vandaag als je nu activeert, en loopt 1 jaar.
$today = new DateTimeImmutable('today');
$period = shortDate($today) . ' – ' . shortDate($today->modify('+1 year'));

$activeMenu = 'klanten';
$pageTitle = 'PechPilot – Klanten';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav-admin.php';
?>
<link rel="stylesheet" href="../assets/css/admin-klanten.css">

<main class="admin-main customers">
    <header class="customers__header">
        <div>
            <h1>Klanten</h1>
            <p class="customers__subtitle">Alle leden met een jaarabonnement</p>
        </div>
        <a class="btn btn--primary btn--m" href="klant-toevoegen.php">+ Klant toevoegen</a>
    </header>

    <!-- Hier verschijnt de melding na het activeren (role="status": schermlezers lezen ze voor). -->
    <p class="customers__message" id="activate-message" role="status" tabindex="-1" hidden></p>

    <div class="customers__card">
        <table class="customers__table">
            <thead>
                <tr>
                    <th scope="col">Klant</th>
                    <th scope="col">Klantnr.</th>
                    <th scope="col">Voertuig</th>
                    <th scope="col">Abonnement</th>
                    <th scope="col">Geldig tot</th>
                    <th scope="col"><span class="visually-hidden">Actie</span></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers === []): ?>
                    <tr><td colspan="6" class="customers__empty">Nog geen klanten. <a href="klant-toevoegen.php">Voeg de eerste toe.</a></td></tr>
                <?php endif; ?>

                <?php foreach ($customers as $row): ?>
                    <?php
                    $id = (int) $row['id'];
                    $active = (int) $row['is_active'] === 1;
                    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    $initials = mb_strtoupper(mb_substr((string) $row['first_name'], 0, 1) . mb_substr((string) $row['last_name'], 0, 1));
                    $vehicleCount = (int) $row['vehicles'];

                    // De factuur die bij activeren gemaakt wordt: €200 per voertuig + 21% btw (berekend in PHP).
                    $exclVat = Subscription::priceForVehicles($vehicleCount);
                    $vat = Invoice::calculateVat($exclVat, Subscription::VAT_RATE);
                    ?>
                    <tr class="customers__row<?= $active ? '' : ' customers__row--inactive' ?>" id="customer-<?= $id ?>">
                        <td>
                            <span class="customers__person">
                                <span class="customers__avatar" aria-hidden="true"><?= e($initials) ?></span>
                                <span>
                                    <strong><?= e($name) ?></strong>
                                    <small><?= e((string) $row['email']) ?></small>
                                </span>
                            </span>
                        </td>
                        <td class="customers__muted"><?= e((string) $row['customer_no']) ?></td>
                        <td><?= e((string) ($row['first_vehicle'] ?? '—')) ?><?= $vehicleCount > 1 ? ' <small>+' . ($vehicleCount - 1) . '</small>' : '' ?></td>
                        <td>
                            <span class="badge <?= $active ? 'badge--afgerond' : 'badge--neutraal' ?>" data-status><?= $active ? 'Actief' : 'Niet actief' ?></span>
                        </td>
                        <td data-valid-until><?= $row['subscription_end'] !== null ? e(shortDate(new DateTimeImmutable($row['subscription_end']))) : '—' ?></td>
                        <td class="customers__action" data-action>
                            <?php if (!$active && $vehicleCount > 0): ?>
                                <button class="btn btn--primary btn--m" type="button"
                                    data-activate="<?= $id ?>"
                                    data-name="<?= e($name) ?>"
                                    data-first-name="<?= e((string) $row['first_name']) ?>"
                                    data-excl="<?= e(euro($exclVat)) ?>"
                                    data-vat="<?= e(euro($vat)) ?>"
                                    data-total="<?= e(euro($exclVat + $vat)) ?>">Activeren</button>
                            <?php elseif (!$active): ?>
                                <span class="customers__muted">Eerst een voertuig toevoegen</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- A7 · Klant activeren: een venster (dialog) boven de lijst. JavaScript vult de naam en bedragen in. -->
<dialog class="activate" id="activate-dialog" aria-labelledby="activate-title">
    <form class="activate__form" id="activate-form" method="dialog">
        <span class="activate__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></svg>
        </span>
        <div>
            <h2 id="activate-title"><span data-field="name"></span> activeren?</h2>
            <p class="activate__intro">Daarna is <span data-field="first-name"></span> klant: kan inloggen en pech melden.</p>
        </div>

        <dl class="activate__summary">
            <div><dt>Abonnement</dt><dd><?= e($period) ?></dd></div>
            <div><dt>Inbegrepen oproepen</dt><dd><?= Subscription::INCLUDED_CALLS ?> per jaar (daarna €80)</dd></div>
            <div><dt>Abonnement excl. btw</dt><dd data-field="excl"></dd></div>
            <div><dt>Btw <?= (int) Subscription::VAT_RATE ?>%</dt><dd data-field="vat"></dd></div>
            <div class="activate__total"><dt>Factuur totaal</dt><dd data-field="total"></dd></div>
        </dl>

        <label class="activate__check">
            <input type="checkbox" id="payment-received">
            Betaling ontvangen (Bancontact / overschrijving)
        </label>

        <p class="activate__error" id="activate-error" role="alert" hidden></p>

        <div class="activate__buttons">
            <button class="btn btn--secondary" type="button" id="activate-cancel">Annuleren</button>
            <button class="btn btn--primary activate__confirm" type="submit" id="activate-confirm" disabled>Activeren</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/klant-activeren.js"></script>
</body>
</html>

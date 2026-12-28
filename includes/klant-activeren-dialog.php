<?php
// Venster "Klant activeren" (issue #19, Figma A7). Wordt onder de klantenlijst gezet via $afterList in admin/klanten.php.
// JavaScript (assets/js/klant-activeren.js) vult de naam en bedragen in en stuurt het verzoek naar de server.

// Het abonnement start vandaag als je nu activeert, en loopt 1 jaar.
$activateToday = new DateTimeImmutable('today');
$activatePeriod = $activateToday->format('d/m/Y') . ' – ' . $activateToday->modify('+1 year')->format('d/m/Y');
?>
<link rel="stylesheet" href="../assets/css/admin-activeren.css">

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
            <div><dt>Abonnement</dt><dd><?= e($activatePeriod) ?></dd></div>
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

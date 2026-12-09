<?php
require_once __DIR__ . '/bootstrap.php';

$showInvoices = ($_GET['pagina'] ?? '') === 'facturen';
$invoiceExamples = [
    [
        'number' => 'PP-2026-0038',
        'description' => 'Extra pechoproep',
        'date' => '2026-11-18',
        'dateLabel' => '18 nov 2026',
        'amount' => '€ 80,00',
        'paid' => false,
    ],
    [
        'number' => 'PP-2026-0014',
        'description' => 'Jaarlidmaatschap',
        'date' => '2026-01-14',
        'dateLabel' => '14 jan 2026',
        'amount' => '€ 120,00',
        'paid' => true,
    ],
];
?>
<!doctype html>
<html lang="nl-BE">
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1, viewport-fit=cover"
    />
    <title>PechPilot – <?= $showInvoices ? 'Facturen' : 'Home' ?></title>
    <link rel="stylesheet" href="assets/css/variables.css" />
    <link rel="stylesheet" href="styling/home.css" />
  </head>
  <body>
    <svg xmlns="http://www.w3.org/2000/svg" hidden aria-hidden="true">
      <symbol id="icon-bell" viewBox="0 0 24 24">
        <path
          d="M18 8a6 6 0 0 0-12 0c0 6-3 6-3 9h18c0-3-3-3-3-9m-8 12a2 2 0 0 0 4 0"
        />
      </symbol>
      <symbol id="icon-arrow" viewBox="0 0 24 24">
        <path d="M5 12h14m-7-7 7 7-7 7" />
      </symbol>
      <symbol id="icon-calendar" viewBox="0 0 24 24">
        <rect x="3" y="5" width="18" height="16" rx="2" />
        <path d="M16 3v4M8 3v4M3 10h18" />
      </symbol>
      <symbol id="icon-wrench" viewBox="0 0 24 24">
        <path
          d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-7 7a2.1 2.1 0 0 1-3-3l7-7a6 6 0 0 1 7.9-7.9z"
        />
      </symbol>
      <symbol id="icon-home" viewBox="0 0 24 24">
        <path d="m4 10 8-7 8 7v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z" />
        <path d="M9 21v-9h6v9" />
      </symbol>
      <symbol id="icon-warning" viewBox="0 0 24 24">
        <path
          d="M10.3 4.7 3 18a1.5 1.5 0 0 0 1.3 2.2h15.4A1.5 1.5 0 0 0 21 18L13.7 4.7a2 2 0 0 0-3.4 0Z"
        />
        <path d="M12 9v4m0 3h.01" />
      </symbol>
      <symbol id="icon-invoice" viewBox="0 0 24 24">
        <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
        <path d="M14 3v5h5m-10 4h6m-6 4h6" />
      </symbol>
      <symbol id="icon-profile" viewBox="0 0 24 24">
        <circle cx="12" cy="7.5" r="3.5" />
        <path d="M5.5 20v-1.5a4 4 0 0 1 4-4h5a4 4 0 0 1 4 4V20" />
      </symbol>
    </svg>

    <?php if ($showInvoices): ?>
      <main class="dashboard invoices-page">
        <header class="invoice-heading">
          <h1>Facturen</h1>
          <p>Voorbeeldfacturen van je lidmaatschap en pechoproepen.</p>
        </header>

        <section class="membership invoice-overview" aria-labelledby="outstanding-title">
          <header class="membership-header">
            <h2 id="outstanding-title">Openstaand</h2>
            <svg class="icon" aria-hidden="true"><use href="#icon-invoice"></use></svg>
          </header>
          <p class="invoice-total">€ 80,00</p>
          <p class="vehicle-details">1 openstaande factuur</p>
        </section>

        <section class="calls" aria-labelledby="invoice-list-title">
          <h2 id="invoice-list-title">Alle facturen</h2>
          <ul class="calls-list">
            <?php foreach ($invoiceExamples as $invoice): ?>
              <li>
                <details class="invoice-card">
                  <summary class="invoice-summary">
                    <span class="round-icon invoice-icon">
                      <svg class="icon" aria-hidden="true"><use href="#icon-invoice"></use></svg>
                    </span>
                    <span class="invoice-description">
                      <strong><?= htmlspecialchars($invoice['description']) ?></strong>
                      <time datetime="<?= htmlspecialchars($invoice['date']) ?>"><?= htmlspecialchars($invoice['dateLabel']) ?></time>
                    </span>
                    <span class="invoice-payment">
                      <strong><?= htmlspecialchars($invoice['amount']) ?></strong>
                      <span class="status<?= $invoice['paid'] ? '' : ' status-open' ?>">
                        <?= $invoice['paid'] ? 'Betaald' : 'Openstaand' ?>
                      </span>
                    </span>
                    <svg class="icon invoice-chevron" aria-hidden="true" viewBox="0 0 24 24">
                      <path d="m6 9 6 6 6-6" />
                    </svg>
                  </summary>
                  <dl class="invoice-detail">
                    <dt>Factuurnummer</dt>
                    <dd><?= htmlspecialchars($invoice['number']) ?></dd>
                  </dl>
                </details>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      </main>
    <?php else: ?>
    <main class="dashboard">
      <header class="welcome">
        <div>
          <p>Goeiemiddag</p>
          <h1>Lotte Janssens</h1>
        </div>
        <button
          class="round-icon notification"
          type="button"
          aria-label="Meldingen"
          popovertarget="notifications"
        >
          <svg class="icon" aria-hidden="true">
            <use href="#icon-bell"></use>
          </svg>
        </button>
      </header>

      <button class="help-card" type="button" commandfor="report" command="show-modal">
        <span>
          <span class="help-title">Pech? Vraag nu hulp</span>
          <span class="help-description"
            >We sturen de dichtstbijzijnde pechverhelper.</span
          >
        </span>
        <span class="round-icon help-arrow"
          ><svg class="icon" aria-hidden="true">
            <use href="#icon-arrow"></use></svg
        ></span>
      </button>

      <section class="membership" aria-labelledby="membership-title">
        <header class="membership-header">
          <h2 id="membership-title">Lidkaart</h2>
          <span class="status">Actief</span>
        </header>
        <p class="vehicle">Volkswagen Golf</p>
        <p class="vehicle-details">1-ABC-234 · Klantnr. PP-0142</p>
        <p class="membership-expiry">
          <svg class="icon" aria-hidden="true">
            <use href="#icon-calendar"></use>
          </svg>
          <span
            >Geldig tot <time datetime="2027-01-14">14 januari 2027</time></span
          >
        </p>
      </section>

      <section class="usage" aria-labelledby="usage-title">
        <header class="usage-header">
          <h2 id="usage-title">Oproepen dit jaar</h2>
          <strong aria-hidden="true">1 / 3</strong>
        </header>
        <div class="usage-bar" role="meter" aria-labelledby="usage-title"
             aria-valuemin="0" aria-valuemax="3" aria-valuenow="1">
          <span class="used"></span>
          <span></span>
          <span></span>
        </div>
        <p>Nog 2 gratis oproepen. Daarna €80 per oproep.</p>
      </section>

      <section class="calls" aria-labelledby="calls-title">
        <h2 id="calls-title">Alle oproepen</h2>
        <ul class="calls-list">
          <li class="call-card">
            <span class="round-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-wrench"></use></svg
            ></span>
            <div class="call-details">
              <h3>Lekke band</h3>
              <p>
                <time datetime="2026-10-12">12 okt 2026</time> · E17 Kortrijk
              </p>
            </div>
            <span class="status">Afgerond</span>
          </li>
          <li class="call-card">
            <span class="round-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-wrench"></use></svg
            ></span>
            <div class="call-details">
              <h3>Brandstof op</h3>
            </div>
            <span class="status">Afgerond</span>
          </li>
        </ul>
      </section>
    </main>
    <?php endif; ?>

    <nav class="bottom-nav" aria-label="Hoofdnavigatie">
      <ul class="nav-list">
        <li>
          <a class="nav-item" href="index.php"<?= $showInvoices ? '' : ' aria-current="page"' ?>>
            <span class="nav-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-home"></use></svg
            ></span>
            Home
          </a>
        </li>
        <li>
          <button class="nav-item" type="button" commandfor="report" command="show-modal">
            <span class="nav-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-warning"></use></svg
            ></span>
            Pech melden
          </button>
        </li>
        <li>
          <a class="nav-item" href="index.php?pagina=facturen"<?= $showInvoices ? ' aria-current="page"' : '' ?>>
            <span class="nav-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-invoice"></use></svg
            ></span>
            Facturen
          </a>
        </li>
        <li>
          <button class="nav-item" type="button" popovertarget="profile">
            <span class="nav-icon"
              ><svg class="icon" aria-hidden="true">
                <use href="#icon-profile"></use></svg
            ></span>
            Profiel
          </button>
        </li>
      </ul>
    </nav>

    <section
      class="panel"
      id="notifications"
      popover
      aria-labelledby="notifications-title"
    >
      <h2 id="notifications-title">Meldingen</h2>
      <p>Je hebt geen nieuwe meldingen.</p>
      <button
        class="close-panel"
        type="button"
        popovertarget="notifications"
        popovertargetaction="hide"
      >
        Sluiten
      </button>
    </section>

    <dialog class="panel report-panel" id="report" aria-labelledby="report-title">
      <header class="report-header">
        <span class="round-icon report-icon" aria-hidden="true">
          <svg class="icon"><use href="#icon-warning"></use></svg>
        </span>
        <button class="round-icon report-close" type="button"
                commandfor="report" command="close" aria-label="Formulier sluiten">
          <svg class="icon" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
      </header>

      <h2 id="report-title">Pech melden</h2>
      <p>Vertel ons wat er aan de hand is en waar je staat.</p>

      <form class="report-form" method="dialog" aria-describedby="report-demo">
        <div class="report-vehicle">
          <span>Voertuig</span>
          <strong>Volkswagen Golf</strong>
          <span>1-ABC-234</span>
        </div>

        <label for="report-type">Wat is er aan de hand?</label>
        <select id="report-type" required>
          <option value="" selected disabled>Kies het soort pech</option>
          <option>Lekke band</option>
          <option>Accu leeg</option>
          <option>Brandstof op</option>
          <option>Motorprobleem</option>
          <option>Andere pech</option>
        </select>

        <label for="report-location">Waar sta je?</label>
        <input id="report-location" type="text" placeholder="Bijv. E17, afrit Kortrijk" required>

        <label for="report-notes">Extra info <span>(optioneel)</span></label>
        <textarea id="report-notes" rows="3" placeholder="Bijv. Ik sta op de pechstrook."></textarea>

        <p id="report-demo">Dit is een demo. Er wordt geen pechmelding verstuurd.</p>
        <button class="report-submit" type="submit">
          Vraag hulp
          <svg class="icon" aria-hidden="true"><use href="#icon-arrow"></use></svg>
        </button>
      </form>
    </dialog>

    <section class="panel" id="profile" popover aria-labelledby="profile-title">
      <h2 id="profile-title">Profiel</h2>
      <p>Je bent aangemeld als Lotte Janssens in deze demo.</p>
      <button
        class="close-panel"
        type="button"
        popovertarget="profile"
        popovertargetaction="hide"
      >
        Sluiten
      </button>
    </section>
  </body>
</html>

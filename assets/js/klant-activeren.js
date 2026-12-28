// Klant activeren zonder de pagina te herladen (issue #19).
// 1. Klik op "Activeren" in de lijst → het venster (dialog) opent met de naam en de bedragen van die klant.
// 2. Vink "Betaling ontvangen" aan → de knop "Activeren" wordt klikbaar.
// 3. Klik op "Activeren" → fetch stuurt een POST naar ajax/klant-activeren.php.
// 4. Pas als de server "OK" antwoordt, verandert de badge in de lijst naar "Actief".

const dialog = document.querySelector('#activate-dialog');
const form = document.querySelector('#activate-form');
const paymentBox = document.querySelector('#payment-received');
const confirmButton = document.querySelector('#activate-confirm');
const cancelButton = document.querySelector('#activate-cancel');
const errorText = document.querySelector('#activate-error');
// Melding na het activeren: bovenaan de tabel invoegen (role="status": schermlezers lezen ze voor).
const message = document.createElement('p');
message.className = 'activate-message';
message.setAttribute('role', 'status');
message.tabIndex = -1;
message.hidden = true;
document.querySelector('.live')?.before(message);

let currentButton = null; // de knop "Activeren" in de rij waarop geklikt werd

// Vult een stukje tekst in het venster in, bv. setField('name', 'Sem Van Damme').
function setField(name, value) {
    form.querySelectorAll(`[data-field="${name}"]`).forEach((element) => {
        element.textContent = value; // textContent: nooit HTML, dus veilig
    });
}

function showError(text) {
    errorText.textContent = text;
    errorText.hidden = false;
}

// Stap 1: het venster openen.
document.querySelectorAll('[data-activate]').forEach((button) => {
    button.addEventListener('click', () => {
        currentButton = button;
        setField('name', button.dataset.name);
        setField('first-name', button.dataset.firstName);
        setField('excl', button.dataset.excl);
        setField('vat', button.dataset.vat);
        setField('total', button.dataset.total);

        paymentBox.checked = false;
        confirmButton.disabled = true;
        confirmButton.textContent = 'Activeren';
        errorText.hidden = true;
        dialog.showModal();
    });
});

// Stap 2: pas activeren als de betaling aangevinkt is.
paymentBox.addEventListener('change', () => {
    confirmButton.disabled = !paymentBox.checked;
});

cancelButton.addEventListener('click', () => dialog.close());

// Stap 3: naar de server sturen.
form.addEventListener('submit', async (event) => {
    event.preventDefault(); // het venster niet meteen sluiten
    // Onthoud nu welke rij bedoeld is: sluit de admin het venster en opent hij een andere klant
    // terwijl de server nog bezig is, dan passen we toch de juiste rij aan.
    const button = currentButton;
    if (!button || !paymentBox.checked || confirmButton.textContent === 'Bezig…') return;

    confirmButton.disabled = true;
    confirmButton.textContent = 'Bezig…';
    errorText.hidden = true;

    const data = new FormData();
    data.append('customer_id', button.dataset.activate);
    data.append('payment_received', '1');

    try {
        const response = await fetch('../ajax/klant-activeren.php', { method: 'POST', body: data });

        // Niet (meer) ingelogd als admin: terug naar het loginscherm.
        if (response.status === 401 || response.status === 403) {
            window.location.href = '../login.php';
            return;
        }

        // Geen JSON (bv. een PHP-fout)? Dan een gewone foutmelding.
        const isJson = (response.headers.get('Content-Type') || '').includes('application/json');
        const result = isJson ? await response.json() : { error: 'Er ging iets mis op de server.' };
        if (!response.ok || !isJson) {
            showError(result.error || 'Activeren mislukt.');
            confirmButton.disabled = false;
            confirmButton.textContent = 'Activeren';
            return;
        }

        // Stap 4: de server zei OK → de rij aanpassen.
        const row = button.closest('tr');
        const badge = row.querySelector('[data-cell="status"] .status');
        badge.textContent = result.status;
        badge.className = 'status status--ok';
        row.querySelector('[data-cell="end"]').textContent = result.validUntil;
        row.querySelector('[data-cell="open"]').textContent = '€0'; // de factuur is meteen betaald
        row.classList.remove('row--inactive');
        row.querySelector('[data-cell="action"]').textContent = '';

        message.textContent = `${button.dataset.name} is actief. Factuur ${result.invoice.number} van €${result.invoice.total.toFixed(2).replace('.', ',')} is aangemaakt.`;
        message.hidden = false;

        if (currentButton === button) {
            currentButton = null;
            dialog.close();
        }
        message.focus(); // de knop is weg: zet de focus op de melding, zodat toetsenbordgebruikers niet verdwalen
    } catch (error) {
        console.error(error);
        showError('Geen verbinding met de server. Probeer het opnieuw.');
        confirmButton.disabled = false;
        confirmButton.textContent = 'Activeren';
    }
});

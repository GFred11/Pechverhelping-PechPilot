// Haalt elke 5 seconden de open oproepen op en toont ze zonder de pagina te herladen.

const REFRESH_MS = 5000;

const list = document.querySelector('#call-list');
const counter = document.querySelector('#call-count');
const errorMessage = document.querySelector('#call-error');

let knownIds = null; // null = nog niets geladen
const newIds = new Set();

// textContent in plaats van innerHTML: tekst van klanten wordt nooit als HTML uitgevoerd (XSS).
function createElement(tag, className, text) {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

function formatWaiting(minutes) {
    if (minutes === null) return 'Wachttijd onbekend';
    if (minutes < 60) return `Wacht ${minutes} min`;
    if (minutes < 1440) return `Wacht ${Math.floor(minutes / 60)} u ${minutes % 60} min`;
    return `Wacht ${Math.floor(minutes / 1440)} d`;
}

function createCard(call) {
    const card = createElement('li', 'call', '');
    const badges = createElement('div', 'call__badges', '');

    if (newIds.has(call.id)) {
        card.classList.add('call--new');
        badges.append(createElement('span', 'call__badge call__badge--new', 'Nieuw'));
    }

    // Vanaf de 4e oproep in een jaar betaalt de klant €80.
    if (call.extraFeeInclVat > 0 || call.callNoInYear >= 4) {
        badges.append(createElement('span', 'call__badge call__badge--fee', '€80 extra'));
    }

    const vehicle = [call.vehicle, call.licencePlate].filter(Boolean).join(' · ');
    const customer = [call.customerName, call.phone].filter(Boolean).join(' · ');

    card.append(
        badges,
        createElement('h2', 'call__customer', customer || 'Onbekende klant'),
        createElement('p', 'call__vehicle', vehicle || 'Onbekend voertuig'),
        createElement('p', 'call__address', call.address || 'Geen locatie'),
        createElement('p', 'call__problem', call.problem || 'Geen omschrijving'),
        createElement('p', 'call__waiting', formatWaiting(call.waitingMinutes)),
    );

    return card;
}

function render(calls) {
    // Bij de eerste keer laden is niets "nieuw".
    if (knownIds !== null) {
        calls.filter((call) => !knownIds.has(call.id)).forEach((call) => newIds.add(call.id));
    }
    knownIds = new Set(calls.map((call) => call.id));

    list.replaceChildren(...calls.map(createCard));

    const text = calls.length === 1 ? '1 open oproep' : `${calls.length} open oproepen`;
    // Alleen aanpassen bij een wijziging, anders leest een schermlezer het elke keer voor.
    if (counter.textContent !== text) counter.textContent = text;
}

async function loadCalls() {
    try {
        const response = await fetch('../ajax/open-oproepen.php');
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        render(data.calls);
        errorMessage.hidden = true;
    } catch (error) {
        console.error(error);
        errorMessage.textContent = 'Verversen mislukt. Er wordt opnieuw geprobeerd.';
        errorMessage.hidden = false;
    } finally {
        // Pas de volgende keer plannen als deze klaar is, zo stapelen aanvragen niet op.
        setTimeout(loadCalls, REFRESH_MS);
    }
}

loadCalls();

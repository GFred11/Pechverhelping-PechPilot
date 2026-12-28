// Haalt elke 5 seconden de actieve oproepen op en toont ze zonder de pagina te herladen.

const REFRESH_MS = 5000;
const PAYOUT = '€100,00'; // vaste uitbetaling per oproep (bedrijfsregel)

// Statussen zoals de server ze teruggeeft (oude namen zijn daar al omgezet).
const STATUSES = {
    requested: ['Wacht', 'waiting'],
    assigned: ['Toegewezen', 'busy'],
    en_route: ['Onderweg', 'busy'],
    on_site: ['Ter plaatse', 'busy'],
};

const list = document.querySelector('#call-list');
const counter = document.querySelector('#call-count');
const errorMessage = document.querySelector('#call-error');

let knownIds = null; // null = nog niets geladen
const newIds = new Set();

// textContent in plaats van innerHTML: tekst van klanten wordt nooit als HTML uitgevoerd (XSS).
function createElement(tag, className, ...children) {
    const element = document.createElement(tag);
    element.className = className;
    element.append(...children); // append voegt strings als gewone tekst toe
    return element;
}

// MySQL geeft "2026-12-22 14:21:00".
function parseDate(value) {
    return value ? new Date(value.replace(' ', 'T')) : null;
}

function formatRequested(date) {
    if (!date) return '—';

    const time = date.toLocaleTimeString('nl-BE', { hour: '2-digit', minute: '2-digit' });
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === new Date().toDateString()) return time;
    if (date.toDateString() === yesterday.toDateString()) return `Gisteren ${time}`;
    return `${date.toLocaleDateString('nl-BE', { day: '2-digit', month: '2-digit' })} ${time}`;
}

function formatWaiting(minutes) {
    if (minutes === null) return 'Wachttijd onbekend';
    if (minutes < 60) return `Wacht ${minutes} min`;
    if (minutes < 1440) return `Wacht ${Math.floor(minutes / 60)} u ${minutes % 60} min`;
    return `Wacht ${Math.floor(minutes / 1440)} d`;
}

function initials(name) {
    const parts = name.split(' ').filter(Boolean);
    if (parts.length === 0) return '?';
    const last = parts.length > 1 ? parts[parts.length - 1][0] : '';
    return (parts[0][0] + last).toUpperCase();
}

function createRow(call) {
    const requested = parseDate(call.requestedAt);
    const year = (requested || new Date()).getFullYear();
    const vehicle = [call.vehicle, call.licencePlate].filter(Boolean).join(' · ');

    const details = createElement('div', 'customer__text',
        createElement('strong', 'customer__name', call.customerName || 'Onbekende klant'),
        createElement('span', 'customer__meta', call.problem || 'Geen omschrijving'),
        createElement('span', 'customer__meta', [vehicle, call.phone].filter(Boolean).join(' · ')),
    );

    const [label, tone] = STATUSES[call.status];
    const status = createElement('td', 'calls__status',
        createElement('span', `badge badge--${tone}`, label),
    );

    const isNew = newIds.has(call.id);
    if (isNew) status.append(createElement('span', 'badge badge--new', 'Nieuw'));

    // Vanaf de 4e oproep in een jaar betaalt de klant €80.
    if (call.extraFeeInclVat > 0 || call.callNoInYear >= 4) {
        status.append(createElement('span', 'badge badge--fee', '€80 extra'));
    }

    return createElement('tr', isNew ? 'calls__row calls__row--new' : 'calls__row',
        createElement('td', 'calls__customer',
            createElement('div', 'customer',
                createElement('span', 'customer__avatar', initials(call.customerName)),
                details,
            ),
        ),
        createElement('td', 'calls__number', `#${year}-${String(call.id).padStart(4, '0')}`),
        createElement('td', 'calls__location', call.address || 'Geen locatie'),
        status,
        createElement('td', 'calls__requested',
            createElement('span', '', formatRequested(requested)),
            createElement('span', 'customer__meta', formatWaiting(call.waitingMinutes)),
        ),
        createElement('td', 'calls__helper', call.helperName || '—'),
        createElement('td', 'calls__payout', PAYOUT),
    );
}

// Alleen aanpassen bij een wijziging, anders leest een schermlezer het elke keer voor.
function setText(element, text) {
    if (element.textContent !== text) element.textContent = text;
}

function render(calls, stats) {
    // Bij de eerste keer laden is niets "nieuw".
    if (knownIds !== null) {
        calls.filter((call) => !knownIds.has(call.id)).forEach((call) => newIds.add(call.id));
    }
    knownIds = new Set(calls.map((call) => call.id));

    list.replaceChildren(...calls.map(createRow));

    setText(document.querySelector('#stat-active'), String(stats.active));
    setText(document.querySelector('#stat-today'), String(stats.today));
    setText(document.querySelector('#stat-completed'), `waarvan ${stats.completedToday} afgerond`);
    setText(document.querySelector('#stat-waiting'), String(calls.filter((call) => call.status === 'requested').length));
    setText(counter, calls.length === 1 ? '1 actieve oproep' : `${calls.length} actieve oproepen`);
}

async function loadCalls() {
    try {
        const response = await fetch('../ajax/open-oproepen.php');
        // Niet (meer) ingelogd of geen admin (issue #12): terug naar het loginscherm.
        if (response.status === 401 || response.status === 403) {
            window.location.href = '../login.php';
            return;
        }
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        render(data.calls, data.stats);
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

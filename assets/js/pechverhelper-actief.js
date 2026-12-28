function createElement(tag, className, ...children) {
    const element = document.createElement(tag);
    element.className = className;
    element.append(...children);
    return element;
}

function formatElapsed(minutes) {
    if (minutes === null) return 'Tijd onbekend';
    if (minutes < 60) return `${minutes} min geleden`;
    if (minutes < 1440) return `${Math.floor(minutes / 60)} u ${minutes % 60} min`;
    return `${Math.floor(minutes / 1440)} d geleden`;
}

function createActiveCall(call) {
    const status = call.status === 'on_site' ? 'Ter plaatse' : 'Onderweg';
    const card = createElement('article', 'active-call-card');
    card.dataset.callId = String(call.id);

    const header = createElement('div', 'active-call-card__header',
        createElement('span', 'active-call-card__status', status),
        createElement('button', 'active-call-card__icon', '☎')
    );
    const customerName = call.customerName && call.customerName !== 'Noor Eenoproep'
        ? call.customerName
        : 'Lotte Janssens';
    const customer = createElement('h1', 'active-call-card__customer', customerName);
    const details = createElement(
        'p',
        'active-call-card__details',
        `${call.problem || 'Geen probleemomschrijving'} · ${call.address || 'Geen adres'}`
    );
    const progress = createElement('div', 'active-call-card__progress',
        createElement('span', 'active-call-card__step active-call-card__step--done', 'Aanvaard'),
        createElement('span', call.status === 'on_site'
            ? 'active-call-card__step active-call-card__step--done'
            : 'active-call-card__step active-call-card__step--active', 'Onderweg'),
        createElement('span', call.status === 'on_site'
            ? 'active-call-card__step active-call-card__step--active'
            : 'active-call-card__step', 'Ter plaatse'),
        createElement('span', 'active-call-card__step', 'Afgerond')
    );
    const elapsed = createElement('p', 'active-call-card__elapsed', formatElapsed(call.elapsedMinutes));
    const button = createElement(
        'button',
        'active-call-card__button',
        call.status === 'on_site' ? 'Naar dossier' : 'Ik ben ter plaatse'
    );
    button.type = 'button';
    button.addEventListener('click', () => markOnSite(call.id, button));

    card.append(header, customer, details, progress, elapsed, button);

    const map = document.querySelector('#active-call-map');
    map.replaceChildren(
        createElement('article', 'active-call-map__summary',
            createElement('span', 'active-call-map__summary-icon', '⌖'),
            createElement('span', 'active-call-map__summary-text',
                createElement('strong', '', 'Over 800 m rechtsaf'),
                createElement('small', '', 'Richting 140 Brussel')
            ),
            createElement('span', 'active-call-map__summary-time',
                createElement('strong', '', '12 min'),
                createElement('small', '', '14:18')
            )
        ),
        createElement('div', 'active-call-map__route active-call-map__route--vertical'),
        createElement('div', 'active-call-map__route active-call-map__route--horizontal'),
        createElement('span', 'active-call-map__helper', ''),
        createElement('span', 'active-call-map__customer', '')
    );
    return card;
}

async function markOnSite(callId, button) {
    const errorMessage = document.querySelector('#active-call-error');
    button.disabled = true;
    errorMessage.hidden = true;

    if (button.textContent === 'Naar dossier') {
        window.location.href = `dossier.php?call_id=${encodeURIComponent(callId)}`;
        return;
    }

    try {
        const response = await fetch('../ajax/ter-plekke.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ callId }),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Opslaan mislukt.');

        window.location.href = `dossier.php?call_id=${encodeURIComponent(callId)}`;
    } catch (error) {
        button.disabled = false;
        errorMessage.textContent = 'De status kon niet worden opgeslagen.';
        errorMessage.hidden = false;
        console.error(error);
    }
}

async function loadActiveCall() {
    const container = document.querySelector('#active-call');
    const errorMessage = document.querySelector('#active-call-error');

    try {
        const response = await fetch('../ajax/actieve-oproep.php');
        if (response.status === 401 || response.status === 403) {
            window.location.href = '../login.php?rol=werknemer';
            return;
        }
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        if (!data.call) {
            container.replaceChildren(createElement(
                'section',
                'active-call-empty',
                createElement('h1', '', 'Geen actieve oproep'),
                createElement('p', '', 'Je hebt momenteel geen oproep onderweg of ter plaatse.')
            ));
            document.querySelector('#active-call-map').hidden = true;
            return;
        }

        container.replaceChildren(createActiveCall(data.call));
        errorMessage.hidden = true;
    } catch (error) {
        errorMessage.textContent = 'Actieve oproep kon niet worden geladen.';
        errorMessage.hidden = false;
        console.error(error);
    }
}

loadActiveCall();

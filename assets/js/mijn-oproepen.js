function createElement(tag, className, ...children) {
    const element = document.createElement(tag);
    element.className = className;
    element.append(...children);
    return element;
}

function formatElapsed(minutes) {
    if (minutes === null) return 'Tijd onbekend';
    if (minutes < 60) return `${minutes} min geleden`;
    if (minutes < 1440) return `${Math.floor(minutes / 60)} u geleden`;
    return `${Math.floor(minutes / 1440)} d geleden`;
}

function createCallCard(call) {
    const card = createElement('article', 'assigned-call-card');
    const problem = createElement('h2', 'assigned-call-card__problem', call.problem || 'Geen probleemomschrijving');
    const address = createElement(
        'p',
        'assigned-call-card__address',
        call.address || 'Geen adres'
    );
    const elapsed = createElement(
        'p',
        'assigned-call-card__elapsed',
        formatElapsed(call.waitingMinutes)
    );
    const button = createElement('a', 'assigned-call-card__button', 'Bekijk');
    button.href = `actief.php?id=${encodeURIComponent(call.id)}`;

    card.append(
        problem,
        address,
        createElement('div', 'assigned-call-card__footer',
            elapsed,
            button
        )
    );
    return card;
}

async function loadAssignedCalls() {
    const list = document.querySelector('#call-list');
    const errorMessage = document.querySelector('#call-error');

    try {
        const response = await fetch('../ajax/mijn-oproepen.php');
        if (response.status === 401) {
            window.location.href = '../login.php?rol=werknemer';
            return;
        }
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        if (data.calls.length === 0) {
            list.replaceChildren(createElement(
                'section',
                'assigned-calls-empty',
                createElement('h2', '', 'Geen toegewezen oproepen'),
                createElement('p', '', 'Je hebt momenteel geen oproepen waar je naartoe moet.')
            ));
            return;
        }

        list.replaceChildren(...data.calls.map(createCallCard));
        errorMessage.hidden = true;
    } catch (error) {
        console.error(error);
        errorMessage.textContent = 'Oproepen konden niet worden geladen.';
        errorMessage.hidden = false;
    }
}

function setAvailabilityUi(available) {
    const toggle = document.querySelector('#availability-toggle');
    const label = document.querySelector('#availability-label');
    const description = document.querySelector('#availability-description');

    toggle.dataset.available = String(available);
    toggle.setAttribute('aria-checked', String(available));
    toggle.classList.toggle('assigned-calls-notice__toggle--active', available);
    label.textContent = available ? 'Je bent beschikbaar' : 'Je bent niet beschikbaar';
    description.textContent = available
        ? 'Je ontvangt nieuwe oproepen in je buurt'
        : 'Je ontvangt momenteel geen nieuwe oproepen';
}

async function changeAvailability() {
    const toggle = document.querySelector('#availability-toggle');
    const errorMessage = document.querySelector('#availability-error');
    const previous = toggle.dataset.available === 'true';
    const next = !previous;

    setAvailabilityUi(next);
    toggle.disabled = true;
    errorMessage.hidden = true;

    try {
        const response = await fetch('../ajax/beschikbaarheid.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ available: next }),
        });

        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Opslaan mislukt.');

        setAvailabilityUi(data.available);
    } catch (error) {
        setAvailabilityUi(previous);
        errorMessage.textContent = 'Beschikbaarheid kon niet worden opgeslagen.';
        errorMessage.hidden = false;
        console.error(error);
    } finally {
        toggle.disabled = false;
    }
}

document.querySelector('#availability-toggle')?.addEventListener('click', changeAvailability);
// De profielpagina gebruikt dit script ook, maar heeft geen lijst met oproepen.
if (document.querySelector('#call-list')) loadAssignedCalls();

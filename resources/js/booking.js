const form = document.querySelector('#booking-form');
const headers = { Accept: 'application/json' };
if (form) {
    const date = form.elements.date;
    const group = form.querySelector('#times');
    const initial = group.cloneNode(true);
    let controller;
    function filter() {
        group.replaceChildren(...initial.cloneNode(true).childNodes);
        for (const option of group.querySelectorAll('label')) {
            option.hidden = option.dataset.date !== date.value;
            if (option.hidden) option.querySelector('input').checked = false;
        }
        if (!date.value) group.textContent = 'Choose a date to see available times.';
    }
    filter();
    date.onchange = async () => {
        controller?.abort();
        if (!date.value) return filter();
        controller = new AbortController();
        group.textContent = 'Checking availability…';
        const url = new URL(form.dataset.url);
        url.searchParams.set('date', date.value);
        try {
            const r = await fetch(url, { headers, signal: controller.signal });
            if (!r.ok) throw Error();
            group.innerHTML = (await r.json()).html;
        } catch (e) {
            if (e.name === 'AbortError') return;
            filter();
            group.append(' Live update unavailable. Times will be checked again at review.');
        }
    };
}
const submit = document.querySelector('[data-submit]');
if (submit) {
    const button = submit.querySelector('button');
    const status = submit.querySelector('[role=status]');
    submit.onsubmit = async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        status.textContent = 'Sending your request…';
        try {
            const response = await fetch(submit.action, {
                method: 'POST',
                headers,
                body: new FormData(submit),
            });
            if (!response.ok) {
                status.textContent =
                    response.status === 409
                        ? 'This time or package changed. Choose Edit to review the available times.'
                        : 'Request unavailable. Reload and try again.';
                button.disabled = false;
                return;
            }
            const result = await response.json();
            status.textContent = 'Request sent · ' + result.reference;
            location.assign(result.redirect);
        } catch {
            status.textContent = 'Connection interrupted. Retry or check My bookings.';
            button.disabled = false;
        }
    };
}

for (const form of document.querySelectorAll('[data-walk]')) {
    const article = form.closest('article');
    const status = article.querySelector('[role=status]');
    const button = form.querySelector('button');
    form.onsubmit = async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        status.hidden = false;
        status.textContent = 'Updating registration…';
        try {
            const response = await fetch(form.action, { method: 'POST', headers, body: new FormData(form) });
            const data = await response.json();
            if (!response.ok) {
                status.textContent = response.status === 409
                    ? 'Registration changed or closed. Reload to check availability.'
                    : 'Could not update. Sign in and retry.';
                return;
            }
            status.textContent = data.message;
            const link = document.createElement('a');
            link.href = data.url;
            link.textContent = form.dataset.walk === 'join' ? 'View registration' : 'Explore walks';
            article.querySelector('[data-remaining], .badge')?.remove();
            form.replaceWith(link);
        } catch {
            status.textContent = 'Connection interrupted. Check My bookings before retrying.';
        } finally {
            button.disabled = false;
        }
    };
}

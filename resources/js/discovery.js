const form = document.querySelector('[data-search]');
const headers = { Accept: 'application/json' };
if (form) {
    const explore = form.id === 'explore';
    const query = form.elements.q;
    const suggestions = form.querySelector('.suggestions');
    const progress = document.querySelector('#progress');
    const results = document.querySelector('#results');
    const panel = form.querySelector('details');
    const layout = document.querySelector('#layout');
    let timer, controller;
    function describeFilters() {
        const parts = [];
        for (const name of ['category', 'location']) {
            const field = form.elements[name];
            if (field.value) parts.push(field.selectedOptions[0].text);
        }
        if (form.elements.budget.value) parts.push('Up to NPR ' + form.elements.budget.value);
        if (form.elements.date.value) parts.push(form.elements.date.value);
        document.querySelector('#filter-summary').textContent = parts.join(' · ');
    }
    function buildUrl() {
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) if (value) url.searchParams.set(key, value);
        return url;
    }
    function clear() {
        clearTimeout(timer);
        controller?.abort();
        suggestions.hidden = true;
        if (progress) progress.textContent = '';
    }
    async function load(url, push = true, suggest = false, append = false) {
        clear();
        controller = new AbortController();
        const { signal } = controller;
        if (progress) progress.textContent = append ? 'Loading more shoots…' : 'Searching…';
        try {
            const response = await fetch(url, { headers, signal });
            const data = await response.json();
            if (signal.aborted) return;
            if (!response.ok) throw Error(data.message);
            if (explore) {
                if (append) {
                    const page = document.createElement('template');
                    page.innerHTML = data.html;
                    const cards = results.querySelector('.cards');
                    const next = [...page.content.querySelectorAll('.card')];
                    const more = page.content.querySelector('[data-more]');
                    cards.append(...next);
                    const pager = results.querySelector('.pager');
                    pager.querySelector('[data-range]').textContent =
                        'Showing ' + cards.childElementCount + ' of ' + data.total;
                    const current = pager.querySelector('[data-more]');
                    if (more) current.href = more.href;
                    else current.remove();
                    next[0]?.querySelector('a')?.focus({ preventScroll: true });
                    next[0]?.scrollIntoView({ block: 'nearest' });
                } else {
                    results.innerHTML = data.html;
                }
                describeFilters();
                progress.textContent = '';
                if (!append) document.querySelector('.browse').hidden = !!url.search;
                if (push && url.href !== location.href) history.pushState({}, '', url);
                panel.querySelector('button').textContent = 'Show ' + data.total + ' shoots';
            }
            if (suggest && query === document.activeElement && query.value.trim()) {
                suggestions.replaceChildren();
                for (const text of data.suggestions) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.textContent = text;
                    item.onclick = () => {
                        query.value = text;
                        form.requestSubmit();
                    };
                    suggestions.append(item);
                }
                suggestions.hidden = !data.suggestions.length;
            }
        } catch (e) {
            if (e.name === 'AbortError') return;
            const target = progress || suggestions;
            target.hidden = false;
            target.textContent = 'Search failed. Check filters and retry. ';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Retry';
            retry.onclick = () => load(url, push, suggest, append);
            target.append(retry);
        }
    }
    query.addEventListener('input', () => {
        clear();
        if (explore || query.value.trim())
            timer = setTimeout(() => load(buildUrl(), true, true), 260);
    });
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search')) suggestions.hidden = true;
    });
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            suggestions.hidden = true;
            if (panel) panel.open = false;
            query.focus();
        }
    });
    if (explore) {
        describeFilters();
        form.onsubmit = (e) => {
            e.preventDefault();
            panel.open = false;
            load(buildUrl());
        };
        form.onchange = (e) => {
            if (e.target !== query) load(buildUrl());
        };
        results.onclick = (e) => {
            const link = e.target.closest('nav a');
            if (!link || e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            if (link.hasAttribute('data-more')) {
                load(new URL(link.href), false, false, true);
                return;
            }
            load(new URL(link.href));
            results.scrollIntoView({ block: 'start' });
        };
        window.addEventListener('popstate', () => {
            const url = new URL(location.href);
            for (const field of form.querySelectorAll('[name]'))
                field.value = url.searchParams.get(field.name) || '';
            load(url, false);
        });
        layout.hidden = false;
        function display(grid) {
            results.classList.toggle('grid-view', grid);
            layout.textContent = grid ? 'List view' : 'Grid view';
        }
        try {
            display(localStorage.getItem('framewalk.layout') !== 'list');
        } catch {
            display(true);
        }
        layout.onclick = () => {
            display(!results.classList.contains('grid-view'));
            try {
                localStorage.setItem(
                    'framewalk.layout',
                    results.classList.contains('grid-view') ? 'grid' : 'list',
                );
            } catch {}
        };
    }
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-save]');
    if (!form) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    const previous = button.getAttribute('aria-pressed');
    button.disabled = true;
    button.setAttribute('aria-pressed', String(previous !== 'true'));
    const toast = document.querySelector('#feedback') || document.createElement('p');
    toast.id = 'feedback';
    toast.setAttribute('role', 'status');
    document.body.append(toast);
    toast.textContent = 'Saving…';
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers,
            body: new FormData(form),
        });
        if (!response.ok) throw Error();
        const data = await response.json();
        button.setAttribute('aria-pressed', String(data.saved));
        const place = form.dataset.save === 'place';
        if (place && !button.classList.contains('heart')) button.textContent = data.saved ? 'Remove from saved' : 'Save meeting point';
        toast.textContent = data.saved ? (place ? 'Meeting point saved' : 'Shoot saved') : 'Removed from saved';
        const collection = form.closest('[data-saved-page]');
        if (!data.saved && collection) {
            const group = form.closest('section');
            const count = collection.querySelector(place ? '[data-count=places]' : '[data-count=shoots]');
            count.textContent = String(Math.max(0, Number(count.textContent) - 1));
            form.closest('article').remove();
            if (!group.querySelector('.saved-items article')) {
                group.querySelector('.empty-panel').hidden = false;
            }
            group.querySelector('a')?.focus({ preventScroll: true });
            if (!place && group.querySelector('.saved-pages nav')) {
                location.assign(location.pathname);
            }
        }
    } catch {
        button.setAttribute('aria-pressed', previous);
        toast.textContent = 'Could not save. Sign in and retry.';
    } finally {
        button.disabled = false;
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => toast.remove(), 3000);
    }
});

const morePlaces = document.querySelector('.more-places');
if (morePlaces) {
    const extra = [...document.querySelectorAll('#home-places > article')].slice(4);
    function expand(open) {
        for (const card of extra) card.hidden = !open;
        morePlaces.setAttribute('aria-expanded', String(open));
        morePlaces.textContent = open ? 'Show fewer locations ↑' : 'Show ' + extra.length + ' more locations ↓';
    }
    morePlaces.hidden = false;
    expand(false);
    morePlaces.onclick = () => {
        const open = morePlaces.getAttribute('aria-expanded') !== 'true';
        expand(open);
        if (open) {
            const first = extra[0].querySelector('a');
            first.focus({ preventScroll: true });
            first.scrollIntoView({ block: 'nearest' });
        } else {
            morePlaces.scrollIntoView({ block: 'nearest' });
        }
    };
}

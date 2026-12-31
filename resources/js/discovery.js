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
    async function load(url, push = true, suggest = false) {
        clear();
        controller = new AbortController();
        if (progress) progress.textContent = 'Searching…';
        try {
            const response = await fetch(url, { headers, signal: controller.signal });
            const data = await response.json();
            if (!response.ok) throw Error(data.message);
            if (explore) {
                results.innerHTML = data.html;
                describeFilters();
                progress.textContent = '';
                document.querySelector('.browse').hidden = !!url.search;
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
            retry.onclick = () => load(url, push, suggest);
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
            display(localStorage.getItem('framewalk.layout') === 'grid');
        } catch {
            display(false);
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
        toast.textContent = data.saved ? 'Shoot saved' : 'Removed from saved';
        if (!data.saved && form.closest('[data-saved-page]')) form.closest('article').remove();
    } catch {
        button.setAttribute('aria-pressed', previous);
        toast.textContent = 'Could not save. Sign in and retry.';
    } finally {
        button.disabled = false;
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => toast.remove(), 3000);
    }
});

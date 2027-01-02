import mapWorker from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
import { distanceKm, mapPoint } from './coordinates';

const lookup = document.querySelector('#lookup');
if (lookup) {
    const status = lookup.querySelector('[role=status]');
    const suggestions = lookup.querySelector('#suggestions');
    const query = lookup.querySelector('input');
    const button = lookup.querySelector('button');
    const fields = button.form.elements;
    let timer, controller;

    function clear() {
        clearTimeout(timer);
        controller?.abort();
        suggestions.replaceChildren();
        status.textContent = '';
        button.textContent = 'Search Nepal';
    }

    function select(item) {
        clear();
        fields.namedItem('name').value = item.name || item.formatted.split(',')[0];
        fields.city.value = item.city || item.district || item.state || '';
        fields.address.value = item.formatted;
        fields.place_id.value = item.place_id || '';
        fields.latitude.value = item.lat;
        fields.longitude.value = item.lon;
        fields.longitude.dispatchEvent(new Event('input'));
        status.textContent = 'Check the pin and add your meeting instructions before saving.';
        fields.namedItem('name').focus();
    }

    async function search() {
        clear();
        const text = query.value.trim();
        if (text.length < 3) {
            status.textContent = 'Enter at least three characters.';
            return;
        }
        controller = new AbortController();
        const { signal } = controller;
        const url = new URL(lookup.dataset.url);
        url.searchParams.set('q', text);
        status.textContent = 'Looking up places…';
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) throw Error(String(response.status));
            const { items } = await response.json();
            if (signal.aborted) return;
            status.textContent = items.length
                ? 'Select a result to fill the form.'
                : 'No matches in Nepal. Try another name or enter details manually.';
            for (const item of items) {
                const choice = document.createElement('button');
                choice.type = 'button';
                choice.className = 'pill';
                choice.textContent = item.formatted + ' · ' + item.lat + ', ' + item.lon;
                choice.onclick = () => select(item);
                suggestions.append(choice);
            }
        } catch (error) {
            if (signal.aborted) return;
            status.textContent = error.message === '429'
                ? 'Too many searches. Wait a minute or enter coordinates manually.'
                : 'Lookup unavailable. Retry or enter coordinates manually.';
            button.textContent = 'Retry';
        }
    }
    query.oninput = () => {
        clear();
        if (query.value.trim().length >= 3) timer = setTimeout(search, 450);
    };
    query.onkeydown = (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            search();
        }
        if (event.key === 'ArrowDown' && suggestions.firstChild) {
            event.preventDefault();
            suggestions.firstChild.focus();
        }
    };
    lookup.onkeydown = (event) => {
        if (event.key === 'Escape') {
            clear();
            query.focus();
        }
    };
    button.onclick = search;
}
const nearby = document.querySelector('#nearby');
if (nearby) {
    const list = document.querySelector('#places');
    const status = document.querySelector('#distance-status');
    nearby.hidden = false;
    nearby.onclick = () => {
        const fallback = (message) => {
            nearby.disabled = false;
            status.textContent = message + ' Search by city or meeting point instead.';
        };
        if (!window.isSecureContext) return fallback('Location needs HTTPS.');
        if (!navigator.geolocation) return fallback('This browser does not support location.');
        nearby.disabled = true;
        status.textContent = 'Finding nearby places…';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                nearby.disabled = false;
                const rows = [...list.querySelectorAll('[data-lat]')];
                for (const row of rows) {
                    row.distance = distanceKm(coords, Number(row.dataset.lat), Number(row.dataset.lng));
                    row.querySelector('small').textContent = row.distance.toFixed(1) + ' km';
                }
                rows.sort((a, b) => a.distance - b.distance).forEach((row) => list.append(row.closest('[data-place-row]') || row));
                status.textContent = 'Closest first · straight-line distance';
            },
            ({ code }) => fallback(code === 1 ? 'Permission denied.' : code === 3 ? 'Location timed out.' : 'Location unavailable.'),
            { timeout: 8000 },
        );
    };
}
const mapElement = document.querySelector('#map');
if (mapElement) {
    const message = document.querySelector('#map-status');
    const fields = mapElement.hasAttribute('data-editable') ? mapElement.closest('form').elements : null;
    const fail = () => {
        message.textContent = fields
            ? 'Map unavailable. You can still enter and save coordinates.'
            : 'Map unavailable. Use the written meeting instructions.';
    };
    import('maplibre-gl')
        .then(({ Map, NavigationControl, Marker, Popup, setWorkerUrl }) => {
            setWorkerUrl(mapWorker);
            let map, marker, popup, failed = false;

            function initialize(center) {
                map = new Map({
                    container: mapElement,
                    style: 'https://tiles.openfreemap.org/styles/liberty',
                    center,
                    zoom: 15,
                    scrollZoom: false,
                });
                map.on('error', () => {
                    failed = true;
                    fail();
                });
                map.on('load', () => {
                    if (!failed && marker.getElement().isConnected) message.textContent = '';
                });
                map.addControl(new NavigationControl({ showCompass: false }));
                popup = new Popup({ offset: 32, maxWidth: '220px', focusAfterOpen: false });
                marker = new Marker({ color: '#125641', draggable: !!fields }).setPopup(popup);
                if (fields) {
                    marker.on('dragend', () => {
                        const point = marker.getLngLat().wrap();
                        fields.latitude.value = point.lat.toFixed(7);
                        fields.longitude.value = point.lng.toFixed(7);
                        update();
                    });
                }
                for (const row of document.querySelectorAll('#places [data-lat]')) {
                    const link = document.createElement('a');
                    link.href = row.href;
                    link.setAttribute('aria-label', row.textContent);
                    link.className = 'near-pin';
                    new Marker({ element: link })
                        .setLngLat(mapPoint(Number(row.dataset.lat), Number(row.dataset.lng)))
                        .addTo(map);
                }
            }

            function update() {
                const lat = fields ? fields.latitude.valueAsNumber : Number(mapElement.dataset.lat);
                const lng = fields ? fields.longitude.valueAsNumber : Number(mapElement.dataset.lng);
                const center = mapPoint(lat, lng);
                if (!center) {
                    marker?.remove();
                    message.textContent = 'Enter valid latitude and longitude to preview the pin.';
                    return;
                }
                try {
                    if (!map) initialize(center);
                    const name = fields ? fields.namedItem('name').value : mapElement.dataset.name;
                    const address = fields ? fields.address.value : mapElement.dataset.address;
                    const label = [name || 'Meeting point', address].filter(Boolean).join(' · ');
                    popup.setText(label);
                    marker.setLngLat(center);
                    if (!marker.getElement().isConnected) marker.addTo(map);
                    marker.getElement().setAttribute('aria-label', label);
                    map.setCenter(center);
                    if (!failed) message.textContent = '';
                } catch {
                    fail();
                }
            }
            if (fields) {
                for (const name of ['name', 'address', 'latitude', 'longitude'])
                    fields.namedItem(name).addEventListener('input', update);
            }
            update();
        })
        .catch(fail);
}

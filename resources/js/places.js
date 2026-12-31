import mapWorker from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
const lookup = document.querySelector('#lookup');
if (lookup) {
    const status = lookup.querySelector('[role=status]');
    const button = lookup.querySelector('button');
    button.onclick = async () => {
        const url = new URL(lookup.dataset.url);
        url.searchParams.set('q', lookup.querySelector('input').value);
        status.textContent = 'Looking up places…';
        button.disabled = true;
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw Error(data.message);
            status.textContent = data.items.length
                ? 'Select a result to fill the form.'
                : 'No matches. Try a different name.';
            for (const item of data.items) {
                const choice = document.createElement('button');
                choice.type = 'button';
                choice.className = 'pill';
                choice.textContent = item.formatted + ' · ' + item.lat + ', ' + item.lon;
                choice.onclick = () => {
                    const fields = {
                        latitude: item.lat,
                        longitude: item.lon,
                        address: item.formatted,
                        place_id: item.place_id,
                        city: item.city,
                        name: item.name || item.formatted.split(',')[0],
                    };
                    for (const [key, value] of Object.entries(fields))
                        button.form.elements[key].value = value ?? '';
                    status.textContent = 'Check the meeting point before saving.';
                };
                status.append(choice);
            }
        } catch {
            status.textContent =
                'Lookup unavailable. Use a longer name or enter the coordinates manually.';
        } finally {
            button.disabled = false;
        }
    };
}
const nearby = document.querySelector('#nearby');
if (nearby) {
    const list = document.querySelector('#places');
    const status = document.querySelector('#distance-status');
    nearby.hidden = false;
    nearby.onclick = () => {
        const fallback = () =>
            (status.textContent = 'Location unavailable. Search by name instead.');
        if (!window.isSecureContext || !navigator.geolocation) return fallback();
        status.textContent = 'Finding nearby places…';
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                const rad = (n) => (n * Math.PI) / 180;
                const rows = [...list.querySelectorAll('[data-lat]')];
                for (const row of rows) {
                    const latitude = Number(row.dataset.lat);
                    const a =
                        Math.sin(rad(latitude - coords.latitude) / 2) ** 2 +
                        Math.cos(rad(coords.latitude)) *
                            Math.cos(rad(latitude)) *
                            Math.sin(rad(row.dataset.lng - coords.longitude) / 2) ** 2;
                    row.distance = 12742 * Math.asin(Math.min(1, Math.sqrt(a)));
                    row.querySelector('small').textContent = row.distance.toFixed(1) + ' km';
                }
                rows.sort((a, b) => a.distance - b.distance).forEach((row) => list.append(row));
                status.textContent = 'Closest first · straight-line distance';
            },
            fallback,
            { timeout: 8000 },
        );
    };
}
const mapElement = document.querySelector('#map');
if (mapElement) {
    const message = document.querySelector('#map-status');
    const fail = () =>
        (message.textContent = 'Map unavailable. Use the written meeting instructions.');
    import('maplibre-gl')
        .then(({ Map, NavigationControl, Marker, setWorkerUrl }) => {
            setWorkerUrl(mapWorker);
            const center = [Number(mapElement.dataset.lng), Number(mapElement.dataset.lat)];
            const map = new Map({
                container: mapElement,
                style: 'https://tiles.openfreemap.org/styles/liberty',
                center,
                zoom: 15,
            });
            map.on('error', fail);
            map.on('load', () => (message.textContent = ''));
            map.addControl(new NavigationControl());
            new Marker({ color: '#125641' }).setLngLat(center).addTo(map);
            for (const row of document.querySelectorAll('#places [data-lat]')) {
                const link = document.createElement('a');
                link.href = row.href;
                link.setAttribute('aria-label', row.textContent);
                link.className = 'near-pin';
                new Marker({ element: link })
                    .setLngLat([Number(row.dataset.lng), Number(row.dataset.lat)])
                    .addTo(map);
            }
        })
        .catch(fail);
}
const weather = document.querySelector('#weather');
if (weather) {
    const output = weather.querySelector('[role=status]');
    let controller;
    weather.onsubmit = async (event) => {
        event?.preventDefault();
        controller?.abort();
        controller = new AbortController();
        const url = new URL(weather.action);
        url.searchParams.set('date', weather.elements.date.value);
        output.textContent = 'Checking the forecast…';
        try {
            const r = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!r.ok) throw Error();
            const data = await r.json();
            const current = data.current,
                day = data.forecast;
            output.textContent = '';
            const line = (text) => {
                const p = document.createElement('p');
                p.textContent = text;
                output.append(p);
            };
            const code = Number(current.weather_code);
            const conditions =
                code === 0
                    ? 'Clear'
                    : code < 4
                      ? 'Cloudy'
                      : code < 50
                        ? 'Fog'
                        : code < 60
                          ? 'Drizzle'
                          : code < 70
                            ? 'Rain'
                            : code < 80
                              ? 'Snow'
                              : code < 90
                                ? 'Showers'
                                : 'Storm';
            line(
                'Current · ' +
                    current.time.replace('T', ' ') +
                    ' NPT' +
                    (data.cached ? ' · cached' : ''),
            );
            line(
                current.temperature_2m +
                    ' °C · ' +
                    conditions +
                    ' · Humidity ' +
                    current.relative_humidity_2m +
                    '%',
            );
            line('Cloud ' + current.cloud_cover + '% · Wind ' + current.wind_speed_10m + ' km/h');
            if (!day)
                return line(
                    'Forecast available through ' +
                        data.through +
                        '. Check again within a week of the shoot.',
                );
            line(
                'Forecast for ' +
                    data.date +
                    ' · ' +
                    day.temperature_2m_min +
                    '–' +
                    day.temperature_2m_max +
                    ' °C',
            );
            line(
                'Sunrise ' +
                    day.sunrise +
                    ' · Sunset ' +
                    day.sunset +
                    ' · Rain ' +
                    day.precipitation_probability_max +
                    '%',
            );
        } catch (e) {
            if (e.name !== 'AbortError')
                output.textContent = 'Forecast unavailable. Check again closer to your shoot.';
        }
    };
    weather.onsubmit();
}

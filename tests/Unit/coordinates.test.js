import assert from 'node:assert/strict';
import test from 'node:test';
import { distanceKm, mapPoint } from '../../resources/js/coordinates.js';

test('MapLibre receives longitude then latitude including zero and boundary values', () => {
    assert.deepEqual(mapPoint(27.7041, 85.3076), [85.3076, 27.7041]);
    assert.deepEqual(mapPoint(0, 0), [0, 0]);
    assert.deepEqual(mapPoint(-90, 180), [180, -90]);
});

test('An incomplete or out-of-range edit must never move a pin to a false position', () => {
    for (const args of [[NaN, 85], [27, null], [91, 85], [27, -181], [27, Infinity]]) {
        assert.equal(mapPoint(...args), null);
    }
});

test('Nearby distances are in kilometres and closest first', () => {
    const origin = { latitude: 27.7041, longitude: 85.3076 };
    assert.equal(distanceKm(origin, 27.7041, 85.3076), 0);
    const nearby = distanceKm(origin, 27.7082, 85.3127);
    assert.ok(nearby > 0.6 && nearby < 0.8);
    assert.ok(nearby < distanceKm(origin, 28.2436, 83.9486));
});

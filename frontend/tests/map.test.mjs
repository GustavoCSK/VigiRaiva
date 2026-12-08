import test from 'node:test';
import assert from 'node:assert/strict';
import { makeMap } from '../assets/js/map.mjs';

function createMap(options) {
  const calls = [];
  const listeners = new Map();
  const invalidBounds = { isValid: () => false };
  const map = {
    attributionControl: { setPrefix() {} },
    on(event, listener) { listeners.set(event, listener); },
    fitBounds(...args) { calls.push(['fitBounds', ...args]); },
    setView(...args) { calls.push(['setView', ...args]); },
  };
  const group = () => ({
    addTo: () => group(),
    clearLayers() {},
    getBounds: () => invalidBounds,
  });
  const addLayer = (name) => (...args) => ({
    addTo() { calls.push([name, ...args]); },
  });
  const L = {
    map: () => map,
    control: { zoom: addLayer('zoom') },
    tileLayer: addLayer('tiles'),
    featureGroup: group,
    layerGroup: group,
    geoJSON: addLayer('geoJSON'),
    marker: addLayer('marker'),
    divIcon: (value) => value,
    latLngBounds: (points) => ({ points, isValid: () => true }),
  };
  return { controller: makeMap({}, options, L), calls, listeners };
}

test('loads OSM tiles by default with attribution and a valid referrer policy', () => {
  const { calls } = createMap();
  const [, url, options] = calls.find(([name]) => name === 'tiles');
  assert.equal(url, 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
  assert.equal(options.referrerPolicy, 'strict-origin-when-cross-origin');
  assert.match(options.attribution, /openstreetmap.org\/copyright/);
});

test('uses CigaGEO geometry for both the municipality and neighborhoods', () => {
  const { controller, calls } = createMap();
  const geometry = { type: 'Polygon', coordinates: [] };
  controller.setTerritory({ limite: { geometry }, bairros: [{ geometry }] });
  assert.deepEqual(
    calls.filter(([name]) => name === 'geoJSON').map(([, shape, options]) => [shape, options.style.className]),
    [[geometry, 'municipal-boundary'], [geometry, 'neighborhood-boundary']],
  );
});

test('fits heat points while keeping an interactively picked point from resetting the view', () => {
  const points = [{ latitude: -26.1, longitude: -50.5, heat: true }, { latitude: -26.4, longitude: -50.2, heat: true }];
  const { controller, calls, listeners } = createMap({
    onPick: (point) => controller.setPoints([point], { keepView: true }),
  });
  controller.setPoints(points);
  assert.deepEqual(calls.find(([name]) => name === 'fitBounds')[1].points, [[-26.1, -50.5], [-26.4, -50.2]]);
  assert.equal(calls.find(([name]) => name === 'marker')[2].icon.className, 'heat-point');
  controller.setView(points[0]);
  assert.deepEqual(calls.at(-1), ['setView', [-26.1, -50.5], 16, { animate: false }]);
  listeners.get('click')({ latlng: { wrap: () => ({ lat: -26.2, lng: -50.4 }) } });
  assert.deepEqual(calls.at(-1).slice(0, 2), ['marker', [-26.2, -50.4]]);
});

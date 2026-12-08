import test from 'node:test';
import assert from 'node:assert/strict';
import { makeMap } from '../assets/js/map.mjs';

function mapElement(width = 400, height = 300) {
  const nodes = [];
  globalThis.document = {
    createElement(tagName) {
      return {
        tagName,
        style: {},
        children: [],
        append(node) { this.children.push(node); },
        setAttribute(name, value) { this[name] = value; },
        set src(value) {
          this.source = value;
          this.referrerPolicyAtRequest = this.referrerPolicy;
        },
        get src() { return this.source; },
      };
    },
    createElementNS(_namespace, tagName) { return this.createElement(tagName); },
  };
  return {
    clientWidth: width,
    clientHeight: height,
    nodes,
    replaceChildren() { nodes.length = 0; },
    append(node) { nodes.push(node); },
    getBoundingClientRect() { return { left: 0, top: 0 }; },
  };
}

test('map recenters a selected point outside its initial view', () => {
  const element = mapElement();
  const map = makeMap(element);
  map.setPoints([{ latitude: -26.4, longitude: -50.1 }]);
  const marker = element.nodes.find((node) => node.tagName === 'span');
  assert.ok(marker);
  assert.ok(Math.abs(parseFloat(marker.style.left) - 200) < 1);
  assert.ok(Math.abs(parseFloat(marker.style.top) - 150) < 1);
});

test('map draws CigaGEO municipal and neighborhood geometry', () => {
  const element = mapElement();
  const map = makeMap(element);
  const polygon = { type: 'Polygon', coordinates: [[[-50.6, -26.5], [-50.1, -26.5], [-50.1, -26], [-50.6, -26], [-50.6, -26.5]]] };
  map.setTerritory({ limite: { geometry: polygon }, bairros: [{ geometry: polygon }] });
  const overlay = element.nodes.find((node) => node.tagName === 'svg');
  assert.ok(overlay);
  assert.equal(overlay.children.length, 2);
  assert.ok(overlay.children.every((path) => path.d.startsWith('M')));
  assert.ok(overlay.children.every((path) => !path.d.includes('NaN')));
});

test('map fits distant heat points inside the visible area', () => {
  const element = mapElement();
  const map = makeMap(element);
  map.setPoints([
    { latitude: -26.0, longitude: -50.6, heat: true },
    { latitude: -26.5, longitude: -50.0, heat: true },
  ]);
  const markers = element.nodes.filter((node) => node.tagName === 'span');
  assert.equal(markers.length, 2);
  for (const marker of markers) {
    assert.ok(parseFloat(marker.style.left) >= 24 && parseFloat(marker.style.left) <= 376);
    assert.ok(parseFloat(marker.style.top) >= 24 && parseFloat(marker.style.top) <= 276);
  }
});

test('external tiles require explicit activation, including after recentering', () => {
  const element = mapElement();
  const map = makeMap(element);
  const polygon = { type: 'Polygon', coordinates: [[[-50.6, -26.5], [-50.1, -26.5], [-50.1, -26], [-50.6, -26.5]]] };
  map.setTerritory({ limite: { geometry: polygon }, bairros: [] });
  map.setPoints([{ latitude: -26.4, longitude: -50.1 }]);
  assert.equal(element.nodes.filter((node) => node.tagName === 'img').length, 0);
  map.enableBaseMap();
  const tiles = element.nodes.filter((node) => node.tagName === 'img');
  assert.ok(tiles.length > 0);
  assert.ok(tiles.every((tile) => tile.src.startsWith('https://tile.openstreetmap.org/')));
  assert.ok(tiles.every((tile) => tile.referrerPolicyAtRequest === 'strict-origin-when-cross-origin'));
});

const leaflet = typeof window === 'undefined'
  ? null
  : await import('../vendor/leaflet/leaflet.js').then(() => window.L.noConflict());

const center = [-26.177, -50.394];
const defaultZoom = 13;
const tiles = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

function coordinates({ latitude, longitude }) {
  return [Number(latitude), Number(longitude)];
}

/** Keep controls, markers and boundaries on the same interactive map. */
export function makeMap(element, { onPick, points = [] } = {}, L = leaflet) {
  const reduceMotion = globalThis.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  const map = L.map(element, {
    center,
    zoom: defaultZoom,
    minZoom: 5,
    maxZoom: 19,
    zoomControl: false,
    zoomAnimation: !reduceMotion,
    inertia: !reduceMotion,
    worldCopyJump: true,
    // A double click on the report map must not select a point twice and zoom.
    doubleClickZoom: !onPick,
  });
  L.control.zoom({ zoomInTitle: 'Aproximar mapa', zoomOutTitle: 'Afastar mapa' }).addTo(map);
  map.attributionControl.setPrefix(false);
  L.tileLayer(tiles, {
    attribution: credit,
    referrerPolicy: 'strict-origin-when-cross-origin',
    keepBuffer: 1,
  }).addTo(map);

  const territoryLayer = L.featureGroup().addTo(map);
  const pointsLayer = L.layerGroup().addTo(map);
  let navigated = false;
  map.on('dragstart zoomstart', () => { navigated = true; });
  if (onPick) {
    map.on('click', ({ latlng }) => {
      const { lat, lng } = latlng.wrap();
      onPick({ latitude: lat, longitude: lng });
    });
  }

  function setPoints(next, { keepView = false } = {}) {
    points = next.filter((point) =>
      point.latitude != null && point.latitude !== '' &&
      point.longitude != null && point.longitude !== '' &&
      coordinates(point).every(Number.isFinite)
    );
    pointsLayer.clearLayers();
    for (const point of points) {
      const size = point.heat ? 68 : 22;
      const icon = L.divIcon({
        className: point.heat ? 'heat-point' : 'map-pin',
        iconSize: [size, size],
      });
      L.marker(coordinates(point), {
        icon, keyboard: false, interactive: false, title: point.title || 'Ponto no mapa',
      }).addTo(pointsLayer);
    }
    if (keepView) return;
    const bounds = points.length ? L.latLngBounds(points.map(coordinates)) : territoryLayer.getBounds();
    if (bounds.isValid()) map.fitBounds(bounds, { padding: [28, 28], maxZoom: onPick ? 16 : defaultZoom, animate: false });
  }

  function setTerritory(territory) {
    territoryLayer.clearLayers();
    if (territory?.limite?.geometry) {
      L.geoJSON(territory.limite.geometry, {
        interactive: false,
        style: { className: 'municipal-boundary' },
      }).addTo(territoryLayer);
    }
    for (const bairro of territory?.bairros || []) {
      if (!bairro.geometry) continue;
      L.geoJSON(bairro.geometry, {
        interactive: false,
        style: { className: 'neighborhood-boundary' },
      }).addTo(territoryLayer);
    }
    if (!navigated && !onPick && !points.length && territoryLayer.getBounds().isValid()) {
      map.fitBounds(territoryLayer.getBounds(), { padding: [20, 20], maxZoom: defaultZoom, animate: false });
    }
  }

  setPoints(points);
  return {
    setPoints,
    setTerritory,
    setView(point, zoom = 16) {
      navigated = true;
      map.setView(coordinates(point), zoom, { animate: false });
    },
    refresh() { map.invalidateSize(); },
  };
}

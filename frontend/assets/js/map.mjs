const center = { latitude: -26.177, longitude: -50.394 };
const defaultZoom = 12;
const maxZoom = 19;
const minZoom = 5;
const tileSize = 256;
function project(latitude, longitude, zoom) {
  const n = 2 ** zoom;
  const sin = Math.sin((latitude * Math.PI) / 180);
  return {
    x: ((longitude + 180) / 360) * n * tileSize,
    y: (0.5 - Math.log((1 + sin) / (1 - sin)) / (4 * Math.PI)) * n * tileSize,
  };
}
function unproject(x, y, zoom) {
  const n = 2 ** zoom;
  return {
    latitude:
      (Math.atan(Math.sinh(Math.PI * (1 - (2 * y) / (n * tileSize)))) * 180) /
      Math.PI,
    longitude: (x / (n * tileSize)) * 360 - 180,
  };
}
function viewFor(points, width, height, padding = 48) {
  const valid = points.filter((point) =>
    Number.isFinite(Number(point.latitude)) &&
    Number.isFinite(Number(point.longitude)) &&
    point.latitude !== '' && point.longitude !== ''
  );
  if (!valid.length) return { ...center, zoom: defaultZoom };
  for (let zoom = defaultZoom; zoom >= minZoom; zoom--) {
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    for (const point of valid) {
      const p = project(Number(point.latitude), Number(point.longitude), zoom);
      minX = Math.min(minX, p.x);
      maxX = Math.max(maxX, p.x);
      minY = Math.min(minY, p.y);
      maxY = Math.max(maxY, p.y);
    }
    if ((maxX - minX <= width - padding * 2 && maxY - minY <= height - padding * 2) || zoom === minZoom) {
      return { ...unproject((minX + maxX) / 2, (minY + maxY) / 2, zoom), zoom };
    }
  }
}
function boundsFor(feature) {
  const bounds = { minLat: Infinity, maxLat: -Infinity, minLon: Infinity, maxLon: -Infinity };
  const visit = (coordinates) => {
    if (!Array.isArray(coordinates)) return;
    if (typeof coordinates[0] === 'number') {
      const [lon, lat] = coordinates;
      bounds.minLat = Math.min(bounds.minLat, lat);
      bounds.maxLat = Math.max(bounds.maxLat, lat);
      bounds.minLon = Math.min(bounds.minLon, lon);
      bounds.maxLon = Math.max(bounds.maxLon, lon);
    } else for (const part of coordinates) visit(part);
  };
  visit(feature?.geometry?.coordinates);
  if (!Number.isFinite(bounds.minLat)) return [];
  return [
    { latitude: bounds.minLat, longitude: bounds.minLon },
    { latitude: bounds.maxLat, longitude: bounds.maxLon },
  ];
}
function pathFor(feature, zoom, left, top) {
  const geometry = feature?.geometry;
  if (!geometry || !['Polygon', 'MultiPolygon'].includes(geometry.type)) return '';
  const polygons = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates;
  return polygons.flatMap((polygon) => polygon.map((ring) => {
    const points = ring.map(([lon, lat]) => {
      const p = project(lat, lon, zoom);
      return `${Math.round((p.x - left) * 10) / 10} ${Math.round((p.y - top) * 10) / 10}`;
    });
    return points.length ? `M${points.join('L')}Z` : '';
  })).join('');
}
/** Draw the base map, municipal geometry and points in the same projection. */
export function makeMap(element, { onPick, points = [] } = {}) {
  let territory;
  let manualView;
  let currentView;
  const layer = document.createElement('div');
  const controls = document.createElement('div');
  controls.className = 'map-zoom';
  controls.onclick = (event) => event.stopPropagation();
  const zoomButtons = [[1, '+', 'Aproximar mapa'], [-1, '−', 'Afastar mapa']].map(([step, symbol, label]) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = symbol;
    button.setAttribute('aria-label', label);
    button.onclick = () => {
      const zoom = currentView.zoom + step;
      if (zoom >= minZoom && zoom <= maxZoom) {
        manualView = { ...currentView, zoom };
        paint();
      }
    };
    controls.append(button);
    return button;
  });
  const credit = document.createElement('a');
  credit.className = 'map-osm-credit';
  credit.href = 'https://www.openstreetmap.org/copyright';
  credit.textContent = '© OpenStreetMap';
  credit.onclick = (event) => event.stopPropagation();
  element.replaceChildren(layer, controls, credit);

  const paint = () => {
    const width = element.clientWidth,
      height = element.clientHeight;
    if (!width || !height) return;
    const view = manualView ?? viewFor(points.length ? points : boundsFor(territory?.limite), width, height, points.length ? 48 : 20);
    currentView = view;
    const zoom = view.zoom;
    zoomButtons[0].setAttribute('aria-disabled', String(zoom === maxZoom));
    zoomButtons[1].setAttribute('aria-disabled', String(zoom === minZoom));
    const origin = project(view.latitude, view.longitude, zoom);
    const left = origin.x - width / 2,
      top = origin.y - height / 2;
    const features = [];
    const firstX = Math.floor(left / tileSize), firstY = Math.floor(top / tileSize);
    const tileCount = 2 ** zoom;
    for (let x = firstX; x * tileSize < left + width; x++) {
      for (let y = firstY; y * tileSize < top + height; y++) {
        if (y < 0 || y >= tileCount) continue;
        const tileX = ((x % tileCount) + tileCount) % tileCount;
        const img = document.createElement('img');
        img.alt = '';
        img.loading = 'lazy';
        // OSM requires the site origin. The browser honours the tile cache headers.
        img.referrerPolicy = 'strict-origin-when-cross-origin';
        img.style.left = `${x * tileSize - left}px`;
        img.style.top = `${y * tileSize - top}px`;
        img.src = `https://tile.openstreetmap.org/${zoom}/${tileX}/${y}.png`;
        features.push(img);
      }
    }
    if (territory) {
      const overlay = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      overlay.setAttribute('class', 'map-overlay');
      overlay.setAttribute('viewBox', `0 0 ${width} ${height}`);
      overlay.setAttribute('aria-hidden', 'true');
      for (const [feature, className] of [
        [territory.limite, 'municipal-boundary'],
        ...(territory.bairros || []).map((bairro) => [bairro, 'neighborhood-boundary']),
      ]) {
        const path = pathFor(feature, zoom, left, top);
        if (!path) continue;
        const shape = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        shape.setAttribute('d', path);
        shape.setAttribute('class', className);
        shape.setAttribute('fill-rule', 'evenodd');
        overlay.append(shape);
      }
      features.push(overlay);
    }
    for (const point of points) {
      const p = project(Number(point.latitude), Number(point.longitude), zoom);
      const marker = document.createElement("span");
      marker.className = point.heat ? "heat-point" : "map-pin";
      marker.style.left = `${p.x - left}px`;
      marker.style.top = `${p.y - top}px`;
      marker.title = point.title || "Ponto no mapa";
      features.push(marker);
    }
    layer.replaceChildren(...features);
    if (onPick)
      element.onclick = (event) => {
        const rect = element.getBoundingClientRect();
        onPick(
          unproject(
            left + event.clientX - rect.left - element.clientLeft,
            top + event.clientY - rect.top - element.clientTop,
            zoom,
          ),
        );
      };
  };
  paint();
  return {
    setPoints(next, { keepView = false } = {}) {
      manualView = keepView ? currentView : undefined;
      points = next;
      paint();
    },
    setTerritory(next) {
      territory = next;
      paint();
    },
    setView(point, zoom = 16) {
      manualView = { ...point, zoom: Math.max(minZoom, Math.min(maxZoom, zoom)) };
      paint();
    },
    refresh: paint,
  };
}

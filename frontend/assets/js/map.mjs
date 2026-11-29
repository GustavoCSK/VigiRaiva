const center = { latitude: -26.177, longitude: -50.394 };
const maxZoom = 12;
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
function viewFor(points, width, height) {
  const valid = points.filter((point) =>
    Number.isFinite(Number(point.latitude)) &&
    Number.isFinite(Number(point.longitude)) &&
    point.latitude !== '' && point.longitude !== ''
  );
  if (!valid.length) return { ...center, zoom: maxZoom };
  for (let zoom = maxZoom; zoom >= minZoom; zoom--) {
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    for (const point of valid) {
      const p = project(Number(point.latitude), Number(point.longitude), zoom);
      minX = Math.min(minX, p.x);
      maxX = Math.max(maxX, p.x);
      minY = Math.min(minY, p.y);
      maxY = Math.max(maxY, p.y);
    }
    if ((maxX - minX <= width - 96 && maxY - minY <= height - 96) || zoom === minZoom) {
      return { ...unproject((minX + maxX) / 2, (minY + maxY) / 2, zoom), zoom };
    }
  }
}
/** Map tiles are presentational. Coordinate inputs remain the keyboard fallback. */
export function makeMap(element, { onPick, points = [] } = {}) {
  const paint = () => {
    element.replaceChildren();
    const width = element.clientWidth,
      height = element.clientHeight;
    const view = viewFor(points, width, height);
    const zoom = view.zoom;
    const origin = project(view.latitude, view.longitude, zoom);
    const left = origin.x - width / 2,
      top = origin.y - height / 2;
    const firstX = Math.floor(left / tileSize),
      firstY = Math.floor(top / tileSize);
    for (let x = firstX; x * tileSize < left + width; x++)
      for (let y = firstY; y * tileSize < top + height; y++) {
        const img = document.createElement("img");
        img.src = `https://tile.openstreetmap.org/${zoom}/${x}/${y}.png`;
        img.alt = "";
        img.loading = "lazy";
        img.style.left = `${x * tileSize - left}px`;
        img.style.top = `${y * tileSize - top}px`;
        element.append(img);
      }
    for (const point of points) {
      const p = project(Number(point.latitude), Number(point.longitude), zoom);
      const marker = document.createElement("span");
      marker.className = point.heat ? "heat-point" : "map-pin";
      marker.style.left = `${p.x - left}px`;
      marker.style.top = `${p.y - top}px`;
      marker.title = point.title || "Ponto no mapa";
      element.append(marker);
    }
    if (onPick)
      element.onclick = (event) => {
        const rect = element.getBoundingClientRect();
        onPick(
          unproject(
            left + event.clientX - rect.left,
            top + event.clientY - rect.top,
            zoom,
          ),
        );
      };
  };
  paint();
  return {
    setPoints(next) {
      points = next;
      paint();
    },
    refresh: paint,
  };
}

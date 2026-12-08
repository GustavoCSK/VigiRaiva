const bounds = [-50.703, -26.610, -50.293, -26.001];
// CigaGEO municipal extent, rounded outward. The backend validates the exact boundary.
export async function searchAddresses(query) {
  const url = new URL("https://photon.komoot.io/api/");
  url.search = new URLSearchParams({
    q: `${query}, Canoinhas`,
    bbox: bounds.join(","),
    limit: "5",
  });
  const response = await fetch(url, {
    credentials: "omit",
    referrerPolicy: "no-referrer",
    signal: AbortSignal.timeout(7000),
  });
  if (!response.ok) throw new Error("Busca indisponível");
  const { features } = await response.json();
  return features.flatMap(({ geometry, properties }) => {
    if (geometry?.type !== "Point" || !properties) return [];
    const [longitude, latitude] = geometry.coordinates;
    const [west, south, east, north] = bounds;
    if (!Number.isFinite(longitude) || !Number.isFinite(latitude) ||
        longitude < west || longitude > east || latitude < south || latitude > north) return [];
    const { name, street, housenumber, district, city, county } = properties;
    if (city !== "Canoinhas" && county !== "Canoinhas") return [];
    const label = [name, street, housenumber, district, "Canoinhas"]
      .filter((value) => typeof value === "string" && value).filter(
        (value, index, all) => all.indexOf(value) === index,
      ).join(", ");
    return [{ latitude, longitude, label }];
  });
}

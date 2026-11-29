"""Fetch and verify the public Canoinhas CigaGEO WMS vector layers.

Requires shapely. Run from the repository root with Python 3.
"""
import datetime as dt
import gzip
import json
import pathlib
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET

from shapely.geometry import Polygon, mapping, shape
from shapely.validation import explain_validity
from shapely import make_valid

ROOT = pathlib.Path(__file__).resolve().parents[1] / "database" / "boundaries"
PORTAL = "https://canoinhas.geo.ciga.sc.gov.br/api/publicos/externo"
WMS = "https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms"
BBOX = (-50.704, -26.610, -50.291, -26.000)
BASE = {"SERVICE": "WMS", "VERSION": "1.3.0", "CRS": "CRS:84", "BBOX": ",".join(map(str, BBOX)), "WIDTH": "1000", "HEIGHT": "1000", "STYLES": ""}
NS = {"k": "http://www.opengis.net/kml/2.2"}


def get(url):
    with urllib.request.urlopen(url, timeout=30) as response:
        raw = response.read()
    return gzip.decompress(raw) if raw.startswith(b"\x1f\x8b") else raw


def request(params):
    url = WMS + "?" + urllib.parse.urlencode(params)
    return get(url), url


def placemarks(layer):
    payload, url = request(BASE | {"REQUEST": "GetMap", "LAYERS": layer, "FORMAT": "application/vnd.google-earth.kml+xml"})
    root = ET.fromstring(payload)
    found = {}
    for element in root.findall(".//k:Placemark", NS):
        feature_id = element.get("id")
        name = element.findtext("k:name", default="", namespaces=NS)
        polygons = []
        for polygon in element.findall(".//k:Polygon", NS):
            def ring(path):
                coordinates = polygon.findtext(path, default="", namespaces=NS)
                return [(float(part.split(",")[0]), float(part.split(",")[1])) for part in coordinates.split()]
            outer = ring("k:outerBoundaryIs/k:LinearRing/k:coordinates")
            holes = [ring("k:innerBoundaryIs/k:LinearRing/k:coordinates")]
            polygons.append(Polygon(outer, [hole for hole in holes if hole]))
        if not feature_id or not polygons:
            raise RuntimeError("KML feature missing ID or geometry")
        found[feature_id] = (name, polygons[0])
    return found, url


def feature_info(layer, point):
    x = round((point.x - BBOX[0]) / (BBOX[2] - BBOX[0]) * 1000)
    y = round((BBOX[3] - point.y) / (BBOX[3] - BBOX[1]) * 1000)
    raw, url = request(BASE | {"REQUEST": "GetFeatureInfo", "LAYERS": layer, "QUERY_LAYERS": layer, "INFO_FORMAT": "application/json", "I": str(x), "J": str(y), "FEATURE_COUNT": "20", "FORMAT": "image/png"})
    return json.loads(raw)["features"], url


def main():
    portal = json.loads(get(PORTAL))
    config = json.dumps(portal, ensure_ascii=False)
    if WMS not in config or "canoinhas:limite_municipal" not in config or "canoinhas:bairro" not in config:
        raise RuntimeError("Public portal no longer advertises the expected WMS and layers")
    capabilities, capabilities_url = request({"SERVICE": "WMS", "REQUEST": "GetCapabilities"})
    xml = ET.fromstring(capabilities)
    if xml.get("version") != "1.3.0" or "CRS:84" not in capabilities.decode(errors="replace"):
        raise RuntimeError("WMS CRS:84 unavailable")
    timestamp = dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds")
    sources = {}
    outputs = {}
    for layer, target in (("canoinhas:limite_municipal", "canoinhas-ciga.geojson"), ("canoinhas:bairro", "bairros-ciga.geojson")):
        kml, kml_url = placemarks(layer)
        if len(kml) != (1 if layer.endswith("limite_municipal") else 15):
            raise RuntimeError(f"Unexpected {layer} feature count: {len(kml)}")
        features = []
        info_urls = []
        repair = []
        for feature_id, (name, kml_geometry) in sorted(kml.items(), key=lambda item: int(item[0].split(".")[-1])):
            candidates, info_url = feature_info(layer, kml_geometry.representative_point())
            matches = [feature for feature in candidates if feature["id"] == feature_id]
            if len(matches) != 1:
                raise RuntimeError(f"Missing exact WMS feature {feature_id}")
            source = matches[0]
            geometry = shape(source["geometry"])
            if not geometry.is_valid:
                reason = explain_validity(geometry)
                fixed = make_valid(geometry)
                if fixed.geom_type not in ("Polygon", "MultiPolygon") or not fixed.is_valid or abs(fixed.area - geometry.area) > 1e-8:
                    raise RuntimeError(f"Unsafe repair for {feature_id}: {reason}")
                repair.append({"id": feature_id, "reason": reason, "area_difference_degrees2": fixed.area - geometry.area})
                geometry = fixed
            if geometry.is_empty or not (-51 < geometry.bounds[0] < -50 and -27 < geometry.bounds[1] < -25):
                raise RuntimeError(f"Unexpected geometry for {feature_id}")
            features.append({"type": "Feature", "properties": {"id": feature_id, "nome": name, "source_layer": layer, "geocodigo": str(source["properties"].get("geocodigo", "")), "source_properties": source["properties"]}, "geometry": mapping(geometry)})
            info_urls.append(info_url)
        outputs[target] = features[0] if layer.endswith("limite_municipal") else {"type": "FeatureCollection", "features": features}
        sources[layer] = {"getmap_kml_url": kml_url, "getfeatureinfo_json_urls": info_urls, "feature_count": len(features), "repair": repair}
    ROOT.mkdir(parents=True, exist_ok=True)
    for target, content in outputs.items():
        (ROOT / target).write_text(json.dumps(content, ensure_ascii=False, separators=(",", ":")) + "\n", encoding="utf-8")
    metadata = {"portal_configuration_url": PORTAL, "wms_capabilities_url": capabilities_url, "wms_endpoint": WMS, "extracted_at_utc": timestamp, "crs": "CRS:84", "axis_order": "longitude,latitude", "bbox": BBOX, "layers": sources, "classification_policy": "Municipal boundary first; exactly one bairro polygon required for automatic ID. Multiple matches are ambiguous, zero matches have no coverage. Source geometries remain unchanged.", "note": "WFS disabled; geometries queried through public WMS GetFeatureInfo JSON; KML enumerated feature IDs and correct UTF-8 names. Municipal self-intersection repaired with shapely.make_valid."}
    (ROOT / "ciga-metadata.json").write_text(json.dumps(metadata, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"CigaGEO: 1 municipal feature, 15 neighborhoods, CRS:84, {timestamp}")


if __name__ == "__main__":
    main()

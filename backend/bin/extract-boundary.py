"""Extract Canoinhas from the official IBGE SC municipal shapefile (requires pyshp)."""
import json
import pathlib
import sys
import shapefile

source = pathlib.Path(sys.argv[1])
destination = pathlib.Path(__file__).resolve().parents[1] / "database/boundaries/canoinhas-ibge-2024.geojson"
reader = shapefile.Reader(str(source))
for item in reader.iterShapeRecords():
    if item.record["CD_MUN"] == "4203808":
        feature = {
            "type": "Feature",
            "properties": {
                "CD_MUN": "4203808",
                "NM_MUN": "Canoinhas",
                "source": "IBGE Malha Municipal 2024, SC_Municipios_2024.zip",
                "source_url": "https://geoftp.ibge.gov.br/organizacao_do_territorio/malhas_territoriais/malhas_municipais/municipio_2024/UFs/SC/SC_Municipios_2024.zip",
            },
            "geometry": item.shape.__geo_interface__,
        }
        destination.write_text(json.dumps(feature, ensure_ascii=False, separators=(",", ":")), encoding="utf-8")
        print(destination)
        break
else:
    raise SystemExit("Canoinhas (4203808) not found")

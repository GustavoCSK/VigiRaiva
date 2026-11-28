# Limite municipal de Canoinhas

`canoinhas-ibge-2024.geojson` foi extraído sem simplificação da [Malha Municipal 2024 do IBGE para Santa Catarina](https://geoftp.ibge.gov.br/organizacao_do_territorio/malhas_territoriais/malhas_municipais/municipio_2024/UFs/SC/SC_Municipios_2024.zip), feição `CD_MUN=4203808` (Canoinhas). O arquivo original é Shapefile em coordenadas geográficas SIRGAS 2000. A conversão preserva as coordenadas e os anéis da geometria; os pontos sobre a borda são aceitos pela API.

Extração reproduzível: instalar `pyshp`, abrir `SC_Municipios_2024.shp`, selecionar o registro com `CD_MUN` igual a `4203808` e gravar `shape.__geo_interface__` como a geometria da Feature. O script de execução usado está em `backend/bin/extract-boundary.py`. A base municipal deve validar a edição da malha antes de uso operacional; não há base oficial de bairros incluída.

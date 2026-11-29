ALTER TABLE ocorrencias
ADD COLUMN bairro_id TEXT;
CREATE INDEX idx_ocorrencias_bairro ON ocorrencias(bairro_id);
CREATE TABLE fontes_territoriais (
    camada TEXT PRIMARY KEY,
    origem TEXT NOT NULL,
    url TEXT NOT NULL,
    crs TEXT NOT NULL,
    extraida_em TEXT NOT NULL
);
INSERT INTO fontes_territoriais
VALUES (
        'canoinhas:limite_municipal',
        'CigaGEO Canoinhas',
        'https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms',
        'CRS:84',
        '2026-11-29T08:00:43Z'
    ),
    (
        'canoinhas:bairro',
        'CigaGEO Canoinhas',
        'https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms',
        'CRS:84',
        '2026-11-29T08:00:43Z'
    );
ALTER TABLE ocorrencias
ADD COLUMN bairro_estado TEXT NOT NULL DEFAULT 'sem_cobertura' CHECK(
        bairro_estado IN ('determinado', 'ambiguo', 'sem_cobertura', 'manual')
    );
CREATE INDEX idx_ocorrencias_bairro_estado ON ocorrencias(bairro_estado);
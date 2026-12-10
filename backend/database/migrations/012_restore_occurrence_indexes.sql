-- Repair indexes dropped by the original 011, including installations that already recorded it.
CREATE INDEX IF NOT EXISTS idx_ocorrencias_data ON ocorrencias(enviada_em);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_categoria ON ocorrencias(categoria, enviada_em);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_andamento ON ocorrencias(andamento, enviada_em);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_animal ON ocorrencias(animal_id);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_leitura ON ocorrencias(primeira_leitura_em);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_bairro ON ocorrencias(bairro_id);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_bairro_estado ON ocorrencias(bairro_estado);
CREATE INDEX IF NOT EXISTS idx_ocorrencias_status ON ocorrencias(status_id);

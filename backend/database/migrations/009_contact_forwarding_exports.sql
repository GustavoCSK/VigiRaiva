CREATE TABLE repasses_contato (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    protocolo TEXT NOT NULL,
    contato_referencia TEXT NOT NULL,
    instituicao TEXT NOT NULL,
    finalidade TEXT NOT NULL,
    autor_id INTEGER NOT NULL REFERENCES usuarios(id),
    data TEXT NOT NULL
);
CREATE INDEX idx_repasses_ocorrencia ON repasses_contato(ocorrencia_id, data, id);
CREATE TABLE exportacoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    autor_id INTEGER NOT NULL REFERENCES usuarios(id),
    data TEXT NOT NULL,
    incluir_dados_pessoais INTEGER NOT NULL CHECK(incluir_dados_pessoais IN (0, 1)),
    total_ocorrencias INTEGER NOT NULL CHECK(total_ocorrencias >= 0),
    filtros_sha256 TEXT NOT NULL
);
CREATE INDEX idx_exportacoes_autor ON exportacoes(autor_id, data, id);

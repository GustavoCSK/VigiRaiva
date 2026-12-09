CREATE TABLE matilhas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL COLLATE NOCASE UNIQUE,
    situacao TEXT NOT NULL DEFAULT 'ativa' CHECK(situacao IN ('ativa', 'inativa')),
    criado_em TEXT NOT NULL,
    atualizado_em TEXT NOT NULL
);
CREATE TABLE matilha_membros (
    matilha_id INTEGER NOT NULL REFERENCES matilhas(id) ON DELETE CASCADE,
    animal_id INTEGER NOT NULL REFERENCES animais(id) ON DELETE CASCADE,
    data_entrada TEXT NOT NULL,
    data_saida TEXT,
    PRIMARY KEY(matilha_id, animal_id)
);
CREATE INDEX idx_matilha_membros_animal ON matilha_membros(animal_id, data_saida);
CREATE INDEX idx_matilha_membros_matilha ON matilha_membros(matilha_id, data_saida);

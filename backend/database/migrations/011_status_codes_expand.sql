-- Rebuild only the status catalog; occurrence rows, indexes and triggers stay intact.
-- Migrator disables FK enforcement before the transaction and validates it before commit.
CREATE TABLE status_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL COLLATE NOCASE UNIQUE,
    categoria TEXT NOT NULL CHECK(categoria IN ('aberto', 'fechado')),
    codigo TEXT UNIQUE CHECK(codigo IN ('pendente', 'em_atendimento', 'aguardando_amostra', 'concluido', 'cancelado') OR codigo IS NULL),
    ativo INTEGER NOT NULL DEFAULT 1 CHECK(ativo IN (0, 1)),
    criado_em TEXT NOT NULL,
    atualizado_em TEXT NOT NULL
);
INSERT INTO status_new (id, nome, categoria, codigo, ativo, criado_em, atualizado_em)
SELECT id, nome, categoria, codigo, ativo, criado_em, atualizado_em FROM status;

-- Preserve AUTOINCREMENT even when the highest allocated ID has been deleted.
INSERT INTO sqlite_sequence (name, seq)
SELECT 'status_new', seq FROM sqlite_sequence
WHERE name='status' AND NOT EXISTS (SELECT 1 FROM sqlite_sequence WHERE name='status_new');
UPDATE sqlite_sequence SET seq=MAX(seq, (SELECT seq FROM sqlite_sequence WHERE name='status'))
WHERE name='status_new';

DROP TABLE status;
ALTER TABLE status_new RENAME TO status;

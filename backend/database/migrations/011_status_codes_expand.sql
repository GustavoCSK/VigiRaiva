-- Expandir códigos de status permitidos
-- SQLite não suporta ALTER TABLE para CHECK constraints, precisa recrear tabelas com FK

PRAGMA foreign_keys = OFF;

-- 1. Backup status
CREATE TEMP TABLE status_backup AS SELECT * FROM status;

-- 2. Backup ocorrencias (remove FK temporariamente)
CREATE TEMP TABLE ocorrencias_backup AS SELECT * FROM ocorrencias;

-- 3. Dropar tabelas
DROP TABLE ocorrencias;
DROP TABLE status;

-- 4. Recriar status com CHECK expandido
CREATE TABLE status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL COLLATE NOCASE UNIQUE,
    categoria TEXT NOT NULL CHECK(categoria IN ('aberto', 'fechado')),
    codigo TEXT UNIQUE CHECK(codigo IN ('pendente', 'em_atendimento', 'aguardando_amostra', 'concluido', 'cancelado') OR codigo IS NULL),
    ativo INTEGER NOT NULL DEFAULT 1 CHECK(ativo IN (0, 1)),
    criado_em TEXT NOT NULL,
    atualizado_em TEXT NOT NULL
);

-- 5. Restaurar status
INSERT INTO status (id, nome, categoria, codigo, ativo, criado_em, atualizado_em)
SELECT id, nome, categoria, codigo, ativo, criado_em, atualizado_em FROM status_backup;

-- 6. Recriar ocorrencias (schema original + FK)
CREATE TABLE ocorrencias (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    protocolo TEXT UNIQUE,
    animal_id INTEGER NOT NULL REFERENCES animais(id),
    tipo TEXT NOT NULL CHECK(tipo IN ('mordedura','avistamento')),
    categoria TEXT NOT NULL CHECK(categoria IN ('ataque','avistamento')),
    contato TEXT CHECK(contato IN ('mordedura','arranhao','lambedura') OR contato IS NULL),
    enviada_em TEXT NOT NULL,
    latitude REAL NOT NULL,
    longitude REAL NOT NULL,
    origem_localizacao TEXT NOT NULL,
    precisao_m REAL,
    porte TEXT NOT NULL,
    agressivo INTEGER NOT NULL,
    saude TEXT NOT NULL,
    em_grupo INTEGER NOT NULL,
    quantidade_grupo INTEGER,
    nome TEXT,
    telefone TEXT,
    cpf TEXT,
    andamento TEXT NOT NULL DEFAULT 'pendente',
    descricao_andamento TEXT,
    primeira_leitura_em TEXT,
    primeira_leitura_por INTEGER REFERENCES usuarios(id),
    versao INTEGER NOT NULL DEFAULT 1,
    bairro_id TEXT,
    bairro_estado TEXT NOT NULL DEFAULT 'sem_cobertura'
        CHECK(bairro_estado IN ('determinado','ambiguo','sem_cobertura','manual')),
    status_id INTEGER REFERENCES status(id)
);

-- 7. Restaurar ocorrencias
INSERT INTO ocorrencias SELECT * FROM ocorrencias_backup;

-- 8. Limpar
DROP TABLE status_backup;
DROP TABLE ocorrencias_backup;

PRAGMA foreign_keys = ON;
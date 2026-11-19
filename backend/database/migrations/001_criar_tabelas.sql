-- 001_criar_tabelas.sql
-- Cria todas as tabelas do Vigiraiva (spec, seção 5.3).
-- Convenções: nomes em português, snake_case; datas TEXT "YYYY-MM-DD HH:MM:SS"
-- no fuso America/Sao_Paulo; booleanos INTEGER 0/1; enums com CHECK.

CREATE TABLE usuario (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT    NOT NULL,
    email           TEXT    NOT NULL UNIQUE,
    senha_hash      TEXT    NOT NULL,
    perfil          TEXT    NOT NULL CHECK (perfil IN ('agente','saude','gestor','admin')),
    ativo           INTEGER NOT NULL DEFAULT 1 CHECK (ativo IN (0,1)),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

-- Status gerenciáveis (RN01). chave_sistema identifica os três status
-- obrigatórios, que não podem ser excluídos.
CREATE TABLE status (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    nome                    TEXT    NOT NULL UNIQUE,
    descricao               TEXT,
    cor                     TEXT    NOT NULL DEFAULT '#6B7280',
    contabiliza_estatistica INTEGER NOT NULL DEFAULT 0 CHECK (contabiliza_estatistica IN (0,1)),
    chave_sistema           TEXT    UNIQUE CHECK (chave_sistema IN ('pendente','validado','rejeitado')),
    ordem                   INTEGER NOT NULL DEFAULT 0,
    ativo                   INTEGER NOT NULL DEFAULT 1 CHECK (ativo IN (0,1)),
    criado_em               TEXT    NOT NULL,
    atualizado_em           TEXT    NOT NULL
);

-- Bairros com geometria GeoJSON e caixa limite para pré-filtro (RN09).
CREATE TABLE bairro (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nome        TEXT NOT NULL UNIQUE,
    geojson     TEXT NOT NULL,
    min_lat     REAL NOT NULL,
    max_lat     REAL NOT NULL,
    min_lng     REAL NOT NULL,
    max_lng     REAL NOT NULL
);

-- Matilhas: agrupam cães que andam juntos (RN08).
CREATE TABLE matilha (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT    NOT NULL,
    observacoes     TEXT,
    criado_por_id   INTEGER NOT NULL REFERENCES usuario(id),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

-- Animal: situação ATUAL de vacinação, castração e recolhimento (RN10).
CREATE TABLE animal (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    apelido         TEXT,
    porte           TEXT    NOT NULL CHECK (porte IN ('pequeno','medio','grande')),
    condicao        TEXT    NOT NULL CHECK (condicao IN ('saudavel','emagrecido','machucado')),
    agressivo       INTEGER NOT NULL CHECK (agressivo IN (0,1)),
    vacinado        TEXT    NOT NULL DEFAULT 'nao' CHECK (vacinado  IN ('sim','nao','em_andamento')),
    castrado        TEXT    NOT NULL DEFAULT 'nao' CHECK (castrado  IN ('sim','nao','em_andamento')),
    recolhido       TEXT    NOT NULL DEFAULT 'nao' CHECK (recolhido IN ('sim','nao','em_andamento')),
    matilha_id      INTEGER REFERENCES matilha(id) ON DELETE SET NULL,
    observacoes     TEXT,
    criado_por_id   INTEGER NOT NULL REFERENCES usuario(id),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

-- Registro de avistamento ou agressão. criado_por_id é NULL na origem pública (RN04).
CREATE TABLE registro (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    protocolo               TEXT    NOT NULL UNIQUE,
    tipo                    TEXT    NOT NULL CHECK (tipo IN ('avistamento','agressao')),
    origem                  TEXT    NOT NULL CHECK (origem IN ('publico','interno')),
    latitude                REAL    NOT NULL,
    longitude               REAL    NOT NULL,
    bairro_id               INTEGER REFERENCES bairro(id) ON DELETE SET NULL,
    data_hora_ocorrencia    TEXT    NOT NULL,
    porte                   TEXT    NOT NULL CHECK (porte IN ('pequeno','medio','grande')),
    agressivo               INTEGER NOT NULL CHECK (agressivo IN (0,1)),
    condicao                TEXT    NOT NULL CHECK (condicao IN ('saudavel','emagrecido','machucado')),
    em_grupo                INTEGER NOT NULL CHECK (em_grupo IN (0,1)),
    quantidade_caes         INTEGER CHECK (quantidade_caes IS NULL OR quantidade_caes BETWEEN 1 AND 50),
    referencia              TEXT    CHECK (referencia IS NULL OR length(referencia) <= 280),
    status_id               INTEGER NOT NULL REFERENCES status(id),
    animal_id               INTEGER REFERENCES animal(id) ON DELETE SET NULL,
    criado_por_id           INTEGER REFERENCES usuario(id),
    validado_em             TEXT,      -- primeira vez em status que contabiliza (RN01)
    ultima_foto_numero      INTEGER NOT NULL DEFAULT 0,  -- contador: números de fotos excluídas não voltam (spec 6.2)
    criado_em               TEXT    NOT NULL,
    atualizado_em           TEXT    NOT NULL
);

CREATE INDEX idx_registro_ocorrencia ON registro(data_hora_ocorrencia);
CREATE INDEX idx_registro_bairro     ON registro(bairro_id);
CREATE INDEX idx_registro_status     ON registro(status_id);
CREATE INDEX idx_registro_tipo       ON registro(tipo);
CREATE INDEX idx_registro_animal     ON registro(animal_id);

-- Fotos: arquivo {protocolo}-{NN}.jpg; caminho relativo a backend/ (spec 6.2).
CREATE TABLE registro_foto (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id     INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    numero          INTEGER NOT NULL CHECK (numero BETWEEN 1 AND 99),
    caminho         TEXT    NOT NULL UNIQUE,
    tamanho_bytes   INTEGER NOT NULL,
    largura         INTEGER NOT NULL,
    altura          INTEGER NOT NULL,
    criado_em       TEXT    NOT NULL,
    UNIQUE (registro_id, numero)
);

-- Aba Saúde: dados técnicos de uma agressão (RN02).
CREATE TABLE avaliacao_saude (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id         INTEGER NOT NULL UNIQUE REFERENCES registro(id) ON DELETE CASCADE,
    ja_houve_ataque     INTEGER NOT NULL CHECK (ja_houve_ataque IN (0,1)),
    vacinado            TEXT    NOT NULL CHECK (vacinado IN ('sim','nao','em_andamento')),
    castrado            TEXT    NOT NULL CHECK (castrado IN ('sim','nao','em_andamento')),
    observacoes         TEXT,
    profissional_id     INTEGER NOT NULL REFERENCES usuario(id),
    criado_em           TEXT    NOT NULL,
    atualizado_em       TEXT    NOT NULL
);

CREATE TABLE avaliacao_lesao (
    avaliacao_id    INTEGER NOT NULL REFERENCES avaliacao_saude(id) ON DELETE CASCADE,
    lesao           TEXT    NOT NULL CHECK (lesao IN ('profundo','corte','lacerado','arranhao','lambedura','perfurante')),
    PRIMARY KEY (avaliacao_id, lesao)
);

-- Auditoria das mudanças de status (RN01).
CREATE TABLE historico_status (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id         INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    status_anterior_id  INTEGER REFERENCES status(id),
    status_novo_id      INTEGER NOT NULL REFERENCES status(id),
    usuario_id          INTEGER REFERENCES usuario(id),
    observacao          TEXT,
    criado_em           TEXT    NOT NULL
);

CREATE INDEX idx_historico_registro ON historico_status(registro_id);

-- Alertas de mordedura (RN03). Lido/não lido é por usuário em alerta_leitura:
-- um alerta é "não lido" para quem não tem linha em alerta_leitura.
CREATE TABLE alerta (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id     INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    mensagem        TEXT    NOT NULL,
    criado_em       TEXT    NOT NULL
);

CREATE TABLE alerta_leitura (
    alerta_id       INTEGER NOT NULL REFERENCES alerta(id) ON DELETE CASCADE,
    usuario_id      INTEGER NOT NULL REFERENCES usuario(id) ON DELETE CASCADE,
    lido_em         TEXT    NOT NULL,
    PRIMARY KEY (alerta_id, usuario_id)
);

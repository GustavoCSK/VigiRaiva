CREATE TABLE usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario TEXT NOT NULL UNIQUE,
    senha_hash TEXT NOT NULL,
    ativo INTEGER NOT NULL DEFAULT 1,
    permissoes TEXT NOT NULL DEFAULT '["atendimento","unificacao","exportacao","dados_pessoais"]'
);
CREATE TABLE animais (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    codigo TEXT UNIQUE,
    situacao TEXT NOT NULL DEFAULT 'provisorio',
    houve_ataque INTEGER,
    vacinado INTEGER,
    castrado TEXT CHECK(
        castrado IN ('sim', 'nao', 'em_andamento')
        OR castrado IS NULL
    ),
    mesclado_em INTEGER REFERENCES animais(id),
    versao INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE ocorrencias (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    protocolo TEXT UNIQUE,
    animal_id INTEGER NOT NULL REFERENCES animais(id),
    tipo TEXT NOT NULL CHECK(tipo IN ('mordedura', 'avistamento')),
    categoria TEXT NOT NULL CHECK(categoria IN ('ataque', 'avistamento')),
    contato TEXT CHECK(
        contato IN ('mordedura', 'arranhao', 'lambedura')
        OR contato IS NULL
    ),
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
    versao INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE fotos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    sequencia INTEGER NOT NULL,
    caminho TEXT NOT NULL UNIQUE,
    UNIQUE(ocorrencia_id, sequencia)
);
CREATE TABLE lesoes (
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    lesao TEXT NOT NULL,
    PRIMARY KEY(ocorrencia_id, lesao)
);
CREATE TABLE andamentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    autor_id INTEGER NOT NULL REFERENCES usuarios(id),
    data TEXT NOT NULL,
    anterior TEXT NOT NULL,
    novo TEXT NOT NULL,
    descricao TEXT
);
CREATE TABLE auditoria (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    autor_id INTEGER REFERENCES usuarios(id),
    acao TEXT NOT NULL,
    entidade TEXT NOT NULL,
    entidade_id INTEGER NOT NULL,
    data TEXT NOT NULL,
    detalhes TEXT NOT NULL
);
CREATE TABLE unificacoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    manter_id INTEGER NOT NULL REFERENCES animais(id),
    autor_id INTEGER NOT NULL REFERENCES usuarios(id),
    data TEXT NOT NULL,
    detalhes TEXT NOT NULL
);
CREATE TABLE idempotencia (
    chave TEXT PRIMARY KEY,
    digest TEXT NOT NULL,
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    resultado TEXT NOT NULL
);
CREATE INDEX idx_ocorrencias_data ON ocorrencias(enviada_em);
CREATE INDEX idx_ocorrencias_categoria ON ocorrencias(categoria, enviada_em);
CREATE INDEX idx_ocorrencias_andamento ON ocorrencias(andamento, enviada_em);
CREATE INDEX idx_ocorrencias_animal ON ocorrencias(animal_id);
CREATE INDEX idx_ocorrencias_leitura ON ocorrencias(primeira_leitura_em);
CREATE TABLE status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL COLLATE NOCASE UNIQUE,
    categoria TEXT NOT NULL CHECK(categoria IN ('aberto', 'fechado')),
    codigo TEXT UNIQUE CHECK(codigo IN ('pendente', 'em_atendimento', 'aguardando_amostra', 'concluido', 'cancelado') OR codigo IS NULL),
    ativo INTEGER NOT NULL DEFAULT 1 CHECK(ativo IN (0, 1)),
    criado_em TEXT NOT NULL,
    atualizado_em TEXT NOT NULL
);
INSERT INTO status (nome,categoria,codigo,ativo,criado_em,atualizado_em) VALUES
    ('Pendente','aberto','pendente',1,strftime('%Y-%m-%dT%H:%M:%SZ','now'),strftime('%Y-%m-%dT%H:%M:%SZ','now')),
    ('Concluído','fechado','concluido',1,strftime('%Y-%m-%dT%H:%M:%SZ','now'),strftime('%Y-%m-%dT%H:%M:%SZ','now'));
ALTER TABLE ocorrencias ADD COLUMN status_id INTEGER REFERENCES status(id);
UPDATE ocorrencias SET status_id=(SELECT id FROM status WHERE codigo=CASE andamento WHEN 'concluido' THEN 'concluido' ELSE 'pendente' END);
CREATE TABLE status_eventos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ocorrencia_id INTEGER NOT NULL REFERENCES ocorrencias(id),
    andamento_id INTEGER UNIQUE REFERENCES andamentos(id),
    autor_id INTEGER REFERENCES usuarios(id),
    data TEXT NOT NULL,
    status_anterior_id INTEGER REFERENCES status(id),
    status_novo_id INTEGER NOT NULL REFERENCES status(id),
    status_anterior_nome TEXT,
    status_novo_nome TEXT NOT NULL,
    categoria_anterior TEXT CHECK(categoria_anterior IN ('aberto', 'fechado') OR categoria_anterior IS NULL),
    categoria_nova TEXT NOT NULL CHECK(categoria_nova IN ('aberto', 'fechado')),
    descricao TEXT
);
INSERT INTO status_eventos (
    ocorrencia_id,andamento_id,autor_id,data,status_anterior_id,status_novo_id,
    status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao
)
SELECT o.id,NULL,NULL,o.enviada_em,NULL,s.id,NULL,s.nome,NULL,s.categoria,NULL
FROM ocorrencias o JOIN status s ON s.codigo='pendente';
INSERT INTO status_eventos (
    ocorrencia_id,andamento_id,autor_id,data,status_anterior_id,status_novo_id,
    status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao
)
SELECT a.ocorrencia_id,a.id,a.autor_id,a.data,sa.id,sn.id,sa.nome,sn.nome,sa.categoria,sn.categoria,a.descricao
FROM andamentos a
JOIN status sa ON sa.codigo=CASE a.anterior WHEN 'concluido' THEN 'concluido' ELSE 'pendente' END
JOIN status sn ON sn.codigo=CASE a.novo WHEN 'concluido' THEN 'concluido' ELSE 'pendente' END;
CREATE INDEX idx_ocorrencias_status ON ocorrencias(status_id);
CREATE INDEX idx_status_eventos_ocorrencia ON status_eventos(ocorrencia_id, data, id);
CREATE INDEX idx_status_eventos_fechamento ON status_eventos(categoria_nova, data);

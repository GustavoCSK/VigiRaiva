CREATE TABLE alertas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ocorrencia_id INTEGER NOT NULL UNIQUE REFERENCES ocorrencias(id),
    criado_em TEXT NOT NULL
);
CREATE TABLE alerta_destinatarios (
    alerta_id INTEGER NOT NULL REFERENCES alertas(id) ON DELETE CASCADE,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    lido_em TEXT,
    PRIMARY KEY(alerta_id, usuario_id)
);
CREATE INDEX idx_alerta_destinatarios_usuario ON alerta_destinatarios(usuario_id, lido_em, alerta_id);

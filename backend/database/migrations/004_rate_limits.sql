CREATE TABLE rate_limits (
    chave TEXT PRIMARY KEY,
    janela_inicio INTEGER NOT NULL,
    contagem INTEGER NOT NULL,
    expira_em INTEGER NOT NULL
);
CREATE INDEX idx_rate_limits_expira ON rate_limits(expira_em);

-- Tentativas de login que falharam, para bloquear força bruta.
-- A chave é o SHA-256 do e-mail digitado: o banco não guarda e-mails de quem errou.
CREATE TABLE IF NOT EXISTS tentativa_login (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    chave     TEXT    NOT NULL,
    criado_em INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_tentativa_login_chave ON tentativa_login (chave, criado_em);

-- 002_status_padrao.sql
-- Cria os três status de sistema exigidos pela RN01.

INSERT INTO status (nome, descricao, cor, contabiliza_estatistica, chave_sistema, ordem, criado_em, atualizado_em) VALUES
('Pendente',  'Aguardando validação por agente ou profissional de saúde', '#B45309', 0, 'pendente',  1, datetime('now','localtime'), datetime('now','localtime')),
('Validado',  'Registro conferido; compõe estatísticas e relatórios',      '#047857', 1, 'validado',  2, datetime('now','localtime'), datetime('now','localtime')),
('Rejeitado', 'Registro inválido, duplicado ou fora do escopo',             '#B91C1C', 0, 'rejeitado', 3, datetime('now','localtime'), datetime('now','localtime'));

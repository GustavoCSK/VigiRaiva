INSERT INTO usuarios (usuario, senha_hash, permissoes) VALUES
    ('legacy-full', 'synthetic-not-a-password-hash', '["atendimento","unificacao","exportacao","dados_pessoais"]'),
    ('legacy-attendance', 'synthetic-not-a-password-hash', '["atendimento"]'),
    ('legacy-contact-only', 'synthetic-not-a-password-hash', '["atendimento","dados_pessoais"]'),
    ('legacy-export-only', 'synthetic-not-a-password-hash', '["atendimento","exportacao"]'),
    ('legacy-unknown', 'synthetic-not-a-password-hash', '["atendimento","future_admin"]'),
    ('legacy-malformed', 'synthetic-not-a-password-hash', 'not-json'),
    ('legacy-scalar', 'synthetic-not-a-password-hash', '"administrador"'),
    ('legacy-object', 'synthetic-not-a-password-hash', '{"administrador":true}');

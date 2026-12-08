ALTER TABLE usuarios ADD COLUMN perfil TEXT CHECK (perfil IS NULL OR perfil IN ('agente', 'gestor', 'administrador'));

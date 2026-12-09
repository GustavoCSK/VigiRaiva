ALTER TABLE usuarios ADD COLUMN credencial_versao INTEGER NOT NULL DEFAULT 1 CHECK (credencial_versao >= 1);

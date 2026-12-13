-- Keep legacy UTC text unchanged. SQLite datetime() normalizes UTC and GMT-3
-- instants; this expression index keeps period filters efficient on mixed rows.
CREATE INDEX IF NOT EXISTS idx_ocorrencias_instant ON ocorrencias(datetime(enviada_em));

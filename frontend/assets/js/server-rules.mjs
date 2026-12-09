const filterKeys = [
  "tipo",
  "categoria",
  "contato",
  "inicio",
  "fim",
  "protocolo",
  "andamento",
  "lida",
  "foto",
  "porte",
  "agressivo",
  "saude",
  "em_grupo",
  "animal",
  "vacinado",
  "castrado",
  "houve_ataque",
  "lesao",
  "bairro",
  "bairro_estado",
];
/** Returns only defined API filters. Empty selects never narrow results. */
export function filtersFromForm(values, page = 1) {
  const filters = { pagina: String(page), limite: "20" };
  for (const key of filterKeys)
    if (values[key] !== "" && values[key] != null)
      filters[key] = String(values[key]);
  return filters;
}
export function reportRequest(filters, campos, options) {
  const filtered = {};
  for (const key of filterKeys)
    if (filters[key] !== "" && filters[key] != null)
      filtered[key] = filters[key];
  return {
    filtros: filtered,
    campos,
    incluir_fotos: !!options.incluir_fotos,
    incluir_mapa: !!options.incluir_mapa,
    incluir_dados_pessoais: !!options.incluir_dados_pessoais,
  };
}

/** Mirrors the server's eligibility check; the API remains the authority. */
export function canForwardContact(occurrence) {
  return occurrence?.categoria === "ataque" &&
    [occurrence.nome, occurrence.telefone, occurrence.cpf].some(
      (value) => typeof value === "string" && value.trim() !== "",
    );
}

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

const healthOptions = [
  ["", "Não informado"],
  ["1", "Sim"],
  ["0", "Não"],
];
const castradoOptions = [
  ["", "Não informado"],
  ["sim", "Sim"],
  ["nao", "Não"],
  ["em_andamento", "Em andamento"],
  ["nao_informado", "Não informado"],
];

export const animalFilterOptions = {
  situacao: [
    ["", "Todas"],
    ["provisorio", "Provisório"],
    ["consolidado", "Consolidado"],
    ["mesclado", "Mesclado"],
  ],
  houve_ataque: healthOptions,
  vacinado: healthOptions,
  castrado: castradoOptions,
};

/** Verifica se um animal corresponde aos filtros informados. Vazio não filtra. */
export function animalMatchesFilters(animal, filters) {
  if (
    filters.codigo &&
    !String(animal.codigo || "")
      .toLowerCase()
      .includes(String(filters.codigo).toLowerCase())
  )
    return false;
  if (filters.situacao && animal.situacao !== filters.situacao) return false;

  const checkHealth = (field, value) => {
    if (value === undefined || value === null || value === "") return true;
    const v = animal[field];
    const isSet = v === 0 || v === 1 || v === "0" || v === "1";
    if (value === "1" && v !== 1 && v !== "1") return false;
    if (value === "0" && v !== 0 && v !== "0") return false;
    if (value === "nao_informado" && isSet) return false;
    return true;
  };

  if (!checkHealth("houve_ataque", filters.houve_ataque)) return false;
  if (!checkHealth("vacinado", filters.vacinado)) return false;

  if (filters.castrado !== undefined && filters.castrado !== null && filters.castrado !== "") {
    if (filters.castrado === "nao_informado") {
      if (animal.castrado !== null && animal.castrado !== undefined) return false;
    } else if (animal.castrado !== filters.castrado) {
      return false;
    }
  }

  return true;
}

/** Aplica filtros de animal sobre uma lista (filtragem no cliente). */
export function applyAnimalFilters(animals, filters) {
  return animals.filter((a) => animalMatchesFilters(a, filters));
}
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

import addresses from '../data/addresses.mjs';
const normalize = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
/** Searches the local OSM extract; street positions are explicitly approximate. */
export async function searchAddresses(query, signal) {
  if (signal?.aborted) return [];
  const terms = normalize(query).split(' ').filter(Boolean);
  if (!terms.length) return [];
  const matches = (row, tokens) => tokens.every(term => normalize(row.label).includes(term));
  let results = addresses.filter(row => matches(row, terms));
  // A number absent from OSM must never be presented as an exact house location.
  if (!results.length && terms.some(term => /^\d+$/.test(term))) {
    const streetTerms = terms.filter(term => !/^\d+$/.test(term));
    if (streetTerms.length) results = addresses.filter(row => row.approximate && matches(row, streetTerms));
  }
  return results.sort((a,b) => Number(a.approximate)-Number(b.approximate) || a.label.localeCompare(b.label,'pt-BR')).slice(0,8);
}

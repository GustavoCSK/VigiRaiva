/** Public submission rules mirror the API contract; the server remains authoritative. */
export function validateOccurrence(data, photos) {
  const errors = {};
  for (const key of ['tipo','porte','agressivo','saude','em_grupo']) {
    if (!String(data[key] ?? '').trim()) errors[key] = 'Escolha uma opção.';
  }
  for (const key of ['latitude','longitude']) {
    if (data[key] === '' || data[key] == null || !Number.isFinite(Number(data[key]))) errors[key] = 'Informe a localização.';
  }
  if (photos.length > 5) errors.fotos = 'Selecione no máximo cinco fotos.';
  if (data.em_grupo === '1' && data.quantidade_grupo && (!Number.isInteger(Number(data.quantidade_grupo)) || Number(data.quantidade_grupo) < 1)) errors.quantidade_grupo = 'Informe um número inteiro positivo.';
  if (data.cpf && !/^\d{11}$/.test(data.cpf.replace(/\D/g,''))) errors.cpf = 'Informe 11 dígitos ou deixe vazio.';
  if (data.telefone && data.telefone.replace(/\D/g,'').length < 10) errors.telefone = 'Informe um telefone válido ou deixe vazio.';
  return errors;
}

/** Constructs one multipart attempt; hidden conditional fields never leak into it. */
export function buildOccurrence(data, photos) {
  const form = new FormData();
  for (const key of ['tipo','latitude','longitude','origem_localizacao','precisao_m','porte','agressivo','saude','em_grupo']) {
    if (data[key] !== '' && data[key] != null) form.append(key, data[key]);
  }
  if (data.em_grupo === '1' && data.quantidade_grupo) form.append('quantidade_grupo', data.quantidade_grupo);
  if (data.tipo === 'mordedura') {
    for (const key of ['nome','telefone','cpf']) if (data[key]) form.append(key, data[key]);
  }
  for (const photo of photos) form.append('fotos[]', photo);
  return form;
}

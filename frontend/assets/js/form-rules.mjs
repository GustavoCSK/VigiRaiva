/** Public submission rules mirror the API contract; the server remains authoritative. */
export function validateOccurrence(data, photos) {
  const errors = {};
  for (const key of ["tipo", "porte", "agressivo", "saude", "em_grupo"]) {
    if (!String(data[key] ?? "").trim()) errors[key] = "Escolha uma opção.";
  }
  for (const [key, max] of [
    ["latitude", 90],
    ["longitude", 180],
  ]) {
    if (
      data[key] === "" ||
      data[key] == null ||
      !Number.isFinite(Number(data[key])) ||
      Math.abs(Number(data[key])) > max
    )
      errors[key] = "Informe uma coordenada válida.";
  }
  if (photos.length > 5) errors.fotos = "Selecione no máximo cinco fotos.";
  if (
    data.em_grupo === "1" &&
    data.quantidade_grupo &&
    (!Number.isInteger(Number(data.quantidade_grupo)) ||
      Number(data.quantidade_grupo) < 1)
  )
    errors.quantidade_grupo = "Informe um número inteiro positivo.";
  if (data.cpf && !validCpf(data.cpf))
    errors.cpf = "Informe um CPF válido ou deixe vazio.";
  if (data.telefone && data.telefone.replace(/\D/g, "").length < 10)
    errors.telefone = "Informe um telefone válido ou deixe vazio.";
  return errors;
}

/** Keep focus aligned with the visible public form rather than object insertion order. */
export function firstInvalidField(errors) {
  const visualOrder = [
    "latitude",
    "longitude",
    "porte",
    "agressivo",
    "saude",
    "em_grupo",
    "quantidade_grupo",
    "fotos",
    "nome",
    "telefone",
    "cpf",
  ];
  return (
    visualOrder.find((field) => errors[field]) ||
    (errors.localizacao ? "latitude" : Object.keys(errors)[0])
  );
}

function validCpf(value) {
  const digits = value.replace(/\D/g, "");
  if (!/^\d{11}$/.test(digits) || /^(\d)\1{10}$/.test(digits)) return false;
  for (let length = 9; length < 11; length++) {
    const sum = [...digits.slice(0, length)].reduce(
      (n, d, i) => n + Number(d) * (length + 1 - i),
      0,
    );
    if (Number(digits[length]) !== ((sum * 10) % 11) % 10) return false;
  }
  return true;
}

/** Constructs one multipart attempt; hidden conditional fields never leak into it. */
export function buildOccurrence(data, photos) {
  const form = new FormData();
  for (const key of [
    "tipo",
    "latitude",
    "longitude",
    "origem_localizacao",
    "precisao_m",
    "porte",
    "agressivo",
    "saude",
    "em_grupo",
  ]) {
    if (data[key] !== "" && data[key] != null) form.append(key, data[key]);
  }
  if (data.em_grupo === "1" && data.quantidade_grupo)
    form.append("quantidade_grupo", data.quantidade_grupo);
  if (data.tipo === "mordedura") {
    for (const key of ["nome", "telefone", "cpf"])
      if (data[key]) form.append(key, data[key]);
  }
  for (const photo of photos) form.append("fotos[]", photo);
  return form;
}

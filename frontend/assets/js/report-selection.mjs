export function syncBasicFieldsParent(parent, children) {
  const selected = children.filter((input) => input.checked).length;
  parent.checked = selected > 0;
  parent.indeterminate = selected > 0 && selected < children.length;
}

export function setBasicFields(children, checked) {
  for (const input of children) input.checked = checked;
}

export function selectAllReportItems(inputs) {
  for (const input of inputs) {
    if (input.name === "selecao" && input.value === "dados_pessoais") continue;
    input.checked = true;
  }
}

export function clearReportItems(inputs) {
  for (const input of inputs) input.checked = false;
}

export function clearPersonalSelection(inputs) {
  const personal = inputs.find(
    (input) => input.name === "selecao" && input.value === "dados_pessoais",
  );
  if (personal) personal.checked = false;
}

export function readSavedReportSelection(storage, key, allowedValues) {
  try {
    const saved = JSON.parse(storage.getItem(key) || "[]");
    if (!Array.isArray(saved)) return [];
    const allowed = new Set(allowedValues);
    return saved.filter(
      (value) => typeof value === "string" && value !== "dados_pessoais" && allowed.has(value),
    );
  } catch {
    return [];
  }
}

export function saveReportSelection(storage, key, inputs) {
  const checked = inputs
    .filter((input) => input.checked && input.value !== "dados_pessoais")
    .map((input) => input.value);
  storage.setItem(key, JSON.stringify(checked));
}

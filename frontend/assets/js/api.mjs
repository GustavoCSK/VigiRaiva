let csrfToken = "";
export function setCsrfToken(value) {
  csrfToken = value || "";
}
export class ApiError extends Error {
  constructor(message, status, fields = {}, code = "") {
    super(message);
    this.status = status;
    this.fields = fields;
    this.code = code;
  }
}
/** Same-origin session cookies and CSRF are applied to every protected mutation. */
export async function request(
  path,
  { method = "GET", body, headers = {}, signal } = {},
) {
  const isForm = body instanceof FormData;
  const allHeaders = { ...headers };
  if (body && !isForm) allHeaders["Content-Type"] = "application/json";
  if (method !== "GET" && csrfToken && !path.endsWith("/sessao"))
    allHeaders["X-CSRF-Token"] = csrfToken;
  if (method === "DELETE" && csrfToken) allHeaders["X-CSRF-Token"] = csrfToken;
  let response;
  try {
    response = await fetch(path, {
      method,
      body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
      headers: allHeaders,
      credentials: "same-origin",
      signal,
    });
  } catch (error) {
    if (signal?.aborted) throw error;
    throw new ApiError(
      "Não foi possível conectar. Tente novamente sem perder os dados preenchidos.",
      0,
    );
  }
  if (!response.ok) {
    const result = await response.json().catch(() => ({}));
    throw new ApiError(
      result.error?.message || `Falha na solicitação (${response.status}).`,
      response.status,
      result.error?.fields || {},
      result.error?.code || "",
    );
  }
  return response.headers.get("content-type")?.includes("application/pdf")
    ? response.blob()
    : response.json();
}
export async function session() {
  const result = await request("/api/sessao");
  setCsrfToken(result.csrf_token);
  return result;
}
export async function login(usuario, senha) {
  const result = await request("/api/sessao", {
    method: "POST",
    body: { usuario, senha },
  });
  setCsrfToken(result.csrf_token);
  return result;
}
export async function logout() {
  await request("/api/sessao", { method: "DELETE" });
  setCsrfToken("");
}

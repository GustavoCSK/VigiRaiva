/** Internal views are initialized here; public pages load the module without side effects. */
export async function initServer(app, header, footer) {
  app.innerHTML=`${header(true)}<main id="main" class="shell"><h1>Área dos servidores</h1><p>Carregando…</p></main>${footer}`;
}

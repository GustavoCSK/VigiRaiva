# PROGRESSO - Projeto Vigiraiva

> **Para quem continuar (pessoa ou IA):** leia nesta ordem: `prd.md`, `spec.md`, este arquivo e `INSTALACAO.md`.
> Este arquivo registra **onde o desenvolvimento parou**, **o que já foi testado** e **as decisões tomadas durante a implementação que não estão no spec**.
> Última atualização: 18/11/2026.

---

## 1. Resumo do estado

| Parte | Situação |
| --- | --- |
| Backend (API PHP + SQLite) | **Concluído e testado** (40 de 40 verificações automáticas passaram) |
| Banco de dados (migrations, scripts de linha de comando) | **Concluído e testado** |
| Bibliotecas do mapa (Leaflet 1.9.4 + Leaflet.heat 0.2.0) | **Baixadas** em `frontend/assets/vendor/` |
| Frontend (HTML, CSS, JS) | **Não iniciado.** Nenhum arquivo de `frontend/` foi criado além de `vendor/` |
| `README.md` e `.gitignore` | **Pendentes** |

As fases 1 a 10 da seção 12 do spec estão prontas **no lado do backend**. O que falta é todo o lado do frontend dessas fases e a fase 11 (acabamento).

---

## 2. O que já existe

### 2.1 Raiz do projeto

| Arquivo | Para que serve |
| --- | --- |
| `router.php` | Roteador do servidor embutido do PHP (só desenvolvimento): `/api/*` vai para o backend, o resto é servido de `frontend/`. Também envia os cabeçalhos de segurança e a Content-Security-Policy dos arquivos estáticos. |
| `php-dev.cmd` | Roda o PHP com as extensões necessárias ligadas, **sem alterar o `php.ini`**. Ex.: `php-dev.cmd backend\bin\migrar.php` |
| `iniciar.cmd` | Sobe o sistema em `http://localhost:8000` (aceita outra porta: `iniciar.cmd 8080`). |

> Os scripts são `.cmd` (e não `.ps1`) porque a política do Windows bloqueia scripts PowerShell não assinados.

### 2.2 Backend (`backend/`)

Estrutura igual à seção 3 do spec. Arquivos criados:

- `bootstrap.php`, `public/index.php`, `config/config.php`, `routes/api.php`, `.htaccess` (em `backend/` e `backend/public/`)
- `app/Core/`: `Autoloader`, `Config`, `Container` (injeção de dependências por autowiring), `Database`, `DataHora`, `Log`, `Paginacao`, `Request`, `Response`, `Router`, `Session`, `Validator`, `Aplicacao` e `Exceptions/` (`HttpException`, `ValidacaoException`, `NaoAutorizadoException`, `ProibidoException`, `NaoEncontradoException`, `ConflitoException`)
- `app/Middleware/`: `AutenticacaoMiddleware`, `CsrfMiddleware`, `PerfilMiddleware`
- `app/Enums/`: todos os do spec + o trait `EnumComRotulo`
- `app/Models/`: todos os do spec + `Modelo` (classe base que converte linha do banco em objeto) e `FiltroRegistro` (filtros RN11)
- `app/Repositories/`: todos os do spec + `FiltroRegistroSql`, `EstatisticaRepository`, `RelatorioRepository`
- `app/Services/`: todos os do spec + `UsuarioService`
- `app/Controllers/`: todos os 14 do spec
- `database/migrations/001_criar_tabelas.sql` e `002_status_padrao.sql`
- `database/bairros.exemplo.geojson`: **2 bairros fictícios** (retângulos no centro de Canoinhas), só para teste
- `bin/migrar.php`, `bin/criar-admin.php`, `bin/importar-bairros.php`

Todas as rotas da seção 7 do spec estão implementadas em `backend/routes/api.php`, com a matriz de permissões da seção 9.

### 2.3 Frontend (`frontend/`)

Só existe `frontend/assets/vendor/`:

```
frontend/assets/vendor/leaflet/leaflet.js, leaflet.css, images/*.png
frontend/assets/vendor/leaflet-heat/leaflet-heat.js
```

---

## 3. Decisões tomadas na implementação (diferenças em relação ao spec)

Atualize o `spec.md` com estes pontos se quiser manter o spec como fonte única.

1. **Nova coluna `registro.ultima_foto_numero`** (contador). Garante que números de fotos excluídas não sejam reaproveitados (spec 6.2). `MAX(numero)` não bastaria: se a última foto for excluída, o número voltaria.
2. **A tabela `migracao`** é criada pelo `bin/migrar.php`, não pela migration 001.
3. **Repositórios e serviços extras:** `EstatisticaRepository` e `RelatorioRepository` (para manter todo SQL em Repositories), `FiltroRegistroSql` (filtros RN11 compartilhados), `UsuarioService`, `Core/Paginacao`, `Core/Container`.
4. **Salvar a aba Saúde valida o registro:** se o registro estiver `Pendente`, ele passa a `Validado` automaticamente, com histórico "Validado ao salvar a avaliação de saúde" (Persona C do PRD: "Salva; o registro passa a compor as estatísticas oficiais").
5. **A aba Saúde exige ao menos uma lesão marcada.**
6. **Variáveis de ambiente para testes:** `VIGIRAIVA_BANCO` e `VIGIRAIVA_FOTOS` trocam o arquivo do banco e a pasta de fotos (padrões: `backend/database/vigiraiva.sqlite` e `backend/storage/fotos`). `VIGIRAIVA_AMBIENTE=producao` esconde detalhes de erro.
7. **O caminho da foto no banco** continua relativo (`storage/fotos/0001-01.jpg`), mas o arquivo é sempre procurado na pasta de fotos configurada (pelo nome do arquivo).
8. **Cores dos status padrão** foram escurecidas para melhor contraste: Pendente `#B45309`, Validado `#047857`, Rejeitado `#B91C1C`.
9. **Status de sistema** não podem ser desativados (além de não poderem ser excluídos nem renomeados).
10. **O admin não pode remover o próprio perfil de admin** nem se desativar.
11. **Bairro "não identificado" no filtro:** use `bairro_id=0`.
12. **Envio rápido demais ou honeypot preenchido** devolvem `201` com protocolo fictício e não gravam nada (campos `site` e `preenchido_em_ms` do formulário público).
13. **PHP 8.5:** `imagedestroy()` está obsoleta e o projeto transforma avisos em exceções, então ela **não deve ser usada** (o GD libera a memória sozinho desde o PHP 8).
14. **Formato de algumas respostas da API**, útil para o frontend:
    - Booleanos vêm do banco como `0`/`1` (ex.: `agressivo`, `status_contabiliza`).
    - Em `/relatorios`, `cabecalho.filtros` vem como `[]` quando não há filtros e como objeto `{ "Período": "..." }` quando há.
    - `/registros/{id}` traz `fotos` (lista de `{id, numero, nome_arquivo}`), `avaliacao` (ou `null`) e `historico`.
    - A imagem de cada foto é `GET /api/fotos/{id}` (exige login; funciona direto em `<img src>` porque usa o cookie da sessão).

---

## 4. Testes realizados

Testado em Windows 11 com PHP 8.5.12, servidor embutido e um banco de teste temporário (fora do projeto). **Todos os 40 itens passaram**, entre eles:

- Registro público de agressão com 2 fotos: protocolo gerado, fotos gravadas como `0002-01.jpg` e `0002-02.jpg`, **nenhum cookie** na resposta.
- Foto falsa, data no futuro, campos faltando e local fora do município: recusados com `422` e mensagens por campo.
- Honeypot e envio rápido demais: `201` fictício, nada gravado.
- Bairro identificado pelo polígono; ponto fora dos polígonos fica sem bairro.
- Login (senha errada `401`), sessão, logout, CSRF obrigatório (`403` sem token).
- Alerta criado em toda agressão; lido/não lido **por usuário** (lido para o admin e ainda não lido para o agente).
- Aba Saúde com várias lesões; registro passou de Pendente para Validado; agente recebe `403` ao tentar salvar.
- Animal criado a partir do registro (vinculado automaticamente), matilha com dois animais.
- Foto: download com login, `401` sem login, inclusão de nova foto, exclusão; a numeração continuou em `03` e `04` sem reaproveitar `01`.
- Status de sistema não pode ser excluído (`409`); criação de status novo.
- Estatísticas, relatório em JSON e em CSV (BOM + `;`), campo fora da lista branca recusado.

O script de teste usado (`testar-api.sh`, com `curl`) ficou na pasta temporária da sessão e **não** está no projeto. Se quiser testes automatizados versionados, crie uma pasta `tests/`.

> **Nenhum banco foi criado dentro do projeto.** Na nova máquina, siga o `INSTALACAO.md` para criar o banco e o primeiro administrador.

---

## 5. Próximos passos (o que falta)

### 5.1 Frontend: arquivos a criar

Siga a seção 8 do spec. Lista completa:

**CSS** (`frontend/assets/css/`): `variaveis.css`, `base.css`, `componentes.css`, `publico.css`, `painel.css` (incluir `@media print` para o relatório).

**JS core** (`frontend/assets/js/core/`): `api.js`, `sessao.js`, `dom.js`, `formatadores.js`. Sugestão: um `opcoes.js` que busca e guarda `/api/opcoes`.

**JS componentes** (`frontend/assets/js/componentes/`): `mapa.js`, `seletor-local.js`, `upload-fotos.js`, `filtros.js`, `tabela.js`, `alertas.js`, `menu-painel.js`. Sugestão: um `formulario-registro.js` compartilhado entre `registrar.html` e `painel/novo-registro.html`.

**Páginas:** `index.html`, `registrar.html` e, em `painel/`: `login`, `inicio`, `mapa`, `registros`, `registro`, `novo-registro`, `animais`, `animal`, `matilhas`, `relatorios`, `status`, `usuarios`. Um script por página em `assets/js/paginas/` com o mesmo nome.

### 5.2 Direção visual já definida (não chegou a ser gravada)

- **Tom:** serviço público de saúde, calmo e confiável; cidadão de primeira viagem no celular, equipe usando no dia a dia.
- **Cores:** fundo branco quente `#f6f4ef`, texto quase preto `#1d1b18`, **uma única cor de destaque** verde-petróleo `#0d5b4b` (hover `#0a4a3d`), perigo `#a3201b`; tema escuro via `prefers-color-scheme`. Todas as cores, espaçamentos (ritmo de 4px), raios e durações como variáveis CSS em `variaveis.css`.
- **Tipografia:** fonte do sistema (sem Google Fonts, por privacidade e pela CSP); título de destaque com 2,5rem (2,5x o corpo).
- **Página inicial:** o botão "Houve uma agressão/mordida" tem o peso visual principal (preenchido); "Avistei um cão" é secundário.
- **Formulário público:** opções (porte, agressivo, condição, em grupo) como botões grandes de rádio, não como `<select>`; "Quantos cães?" aparece só com "Em grupo = Sim"; protocolo exibido grande na tela de sucesso, com botão de copiar.
- **Regras de interface:** layout pensado primeiro para celular (`min-width` para telas maiores); sem emoji; sem travessão nos textos da interface; avisos com borda fina em todos os lados + ícone + texto (sem barra colorida só de um lado); ícones como SVG inline com `currentColor`; botão de excluir sempre na cor de perigo (inclusive no diálogo de confirmação); confirmações com `<dialog>`.

### 5.3 Cuidados técnicos no frontend

- **CSP:** o `router.php` envia `style-src 'self'` e `script-src 'self'`. Ou seja: **nada de `<style>`, `style="..."` ou `<script>` inline nas páginas**. Use arquivos `.css`/`.js`. Alterar estilo pelo JS com `elemento.style.x = ...` é permitido. Os tiles do mapa vêm de `https://tile.openstreetmap.org` (já liberado na CSP); mostre a atribuição do OpenStreetMap.
- **CSRF:** depois do login (ou de `GET /api/auth/eu`), guarde `csrf_token` e envie no cabeçalho `X-CSRF-Token` em todo POST, PUT, PATCH e DELETE do painel.
- **Formulário público:** enviar `multipart/form-data` com `fotos[]`, o campo-isca oculto `site` (vazio) e `preenchido_em_ms` (tempo desde que a página abriu). A página pública não pode criar cookie nem carregar script de terceiros.
- **Erros:** a API devolve `erro.campos` com a mensagem de cada campo; o campo de localização chama `localizacao`.
- **Segurança:** nunca usar `innerHTML` com dados vindos da API (`textContent` ou helpers de `dom.js`).
- **Padrões do mapa:** centro `-26.1766, -50.3900`, zoom 13; padrão da lista e do mapa: últimos 30 dias, todos os status exceto Rejeitado. O mapa de calor usa só agressões com status que contabiliza (`status_contabiliza = 1`).

### 5.4 Depois do frontend

1. `README.md` na raiz (o spec 11.3 diz o que ele deve conter; boa parte já está no `INSTALACAO.md`).
2. `.gitignore`: ignorar `backend/database/*.sqlite*`, `backend/storage/fotos/*`, `backend/storage/logs/*`.
3. Testar no navegador (celular e computador) os critérios de aceite da seção 13 do spec.
4. Substituir `bairros.exemplo.geojson` pelos dados oficiais de bairros **retirados do CIGA Geo de Canoinhas** (https://canoinhas.geo.ciga.sc.gov.br/externo), que é a fonte obrigatória dos dados de geolocalização (RN09 do spec). Aproveitar para conferir a caixa limite do município em `backend/config/config.php` (`limites_municipio`) contra o limite municipal do CIGA Geo.

---

## 6. Como retomar com uma IA

Envie esta mensagem junto com a pasta do projeto:

> Continue o desenvolvimento do projeto Vigiraiva. Leia `prd.md`, `spec.md`, `PROGRESSO.md` e `INSTALACAO.md`. O backend está pronto e testado; implemente o frontend conforme a seção 5 do `PROGRESSO.md` e a seção 8 do `spec.md`, depois o `README.md` e o `.gitignore`.

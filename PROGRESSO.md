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
| Frontend (HTML, CSS, JS) | **Concluído e testado no navegador** (Edge, computador e celular; ver seção 4.2) |
| `README.md` e `.gitignore` | **Concluídos** |

As fases 1 a 11 da seção 12 do spec estão prontas. Os bairros oficiais do CIGA Geo já estão no projeto (`backend/database/bairros.geojson`). O que falta para entrar em produção está na seção 5: a publicação em servidor com HTTPS.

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
- `database/bairros.geojson`: **15 bairros oficiais do CIGA Geo** (camada `canoinhas:bairro`, obtida em 18/11/2026 pelo WMS público em KML, pois o WFS do portal está desligado). A caixa `limites_municipio` do `config.php` foi recalculada pela camada `canoinhas:limite_municipal`: a anterior (`min_lat -26.55`) cortava o sul do município, que vai até -26.61.
- `database/bairros.exemplo.geojson`: **2 bairros fictícios** (retângulos no centro de Canoinhas), só para teste
- `bin/migrar.php`, `bin/criar-admin.php`, `bin/importar-bairros.php`

Todas as rotas da seção 7 do spec estão implementadas em `backend/routes/api.php`, com a matriz de permissões da seção 9.

### 2.3 Frontend (`frontend/`)

Segue a seção 8 do spec.

- **Páginas públicas:** `index.html` (estática, sem script) e `registrar.html`.
- **Painel (`painel/`):** `login`, `inicio`, `mapa`, `registros`, `registro`, `novo-registro`, `animais`, `animal`, `matilhas`, `relatorios`, `status`, `usuarios`. Cada uma tem um script com o mesmo nome em `assets/js/paginas/`.
- **CSS (`assets/css/`):** `variaveis.css` (cores, espaçamentos, tema escuro), `base.css`, `componentes.css`, `publico.css`, `painel.css` (inclui `@media print` do relatório).
- **JS core:** `api.js`, `sessao.js`, `dom.js`, `formatadores.js`, `opcoes.js`.
- **JS componentes:** `mapa.js`, `seletor-local.js`, `upload-fotos.js`, `filtros.js`, `tabela.js`, `alertas.js`, `menu-painel.js`, e os extras `campos.js`, `dialogo.js`, `formulario-registro.js`.
- `assets/img/icone.svg` (ícone do site).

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

15. **Decisões do frontend:**
    - As **estatísticas** (`/api/estatisticas`) aparecem em `relatorios.html` como "Indicadores", com os mesmos filtros do relatório; não foi criada uma página separada.
    - `animal.html` sem `?id=` é a tela de **cadastro de novo animal**.
    - Os filtros de cada página ficam guardados na aba do navegador (`sessionStorage`); os atalhos do início ("Ver fila", "Ver agressões") abrem a lista já filtrada.
    - A edição de registro envia **JSON** (o PHP só lê `multipart` em POST). No seletor de bairro, "Manter ou identificar pelo mapa" não envia `bairro_id`; "Bairro não identificado" envia vazio.
    - Na aba Saúde, "Vacinado?" mostra só Sim/Não (PRD); "Em andamento" aparece apenas se já estiver gravado.
    - A conferência dos campos obrigatórios é feita também no navegador, antes do envio, para não mandar as fotos à toa.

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

### 4.2 Testes do frontend (18/11/2026)

Feitos com o Edge em modo headless, comandado pelo protocolo DevTools, contra um banco de teste temporário (fora do projeto), com PHP 8.5.12. **Nenhum erro de JavaScript nem violação de CSP** em nenhuma página. Verificado:

- Formulário público no celular: GPS preenche o local, erros aparecem por campo e somem ao corrigir, "Quantos cães?" só com "Em grupo = Sim", miniaturas com remoção, envio com fotos, protocolo `0001` em destaque, **nenhum cookie** criado.
- Login (senha errada mostra a mensagem genérica), redirecionamento para o login sem sessão e retorno para a página pedida, logout.
- Início: cartões-resumo e alerta não lido; marcar como lido some o selo do menu só para quem marcou (o agente continuou com o alerta não lido).
- Registro: abas, foto protegida carregando, aba Saúde com várias lesões (registro passou de Pendente a Validado), histórico, troca de status com observação, edição de dados, criação de animal a partir do registro.
- Animais (cadastro manual e edição), matilha com dois animais, status novo, usuário novo (com erro de senha curta exibido no campo), cadastro interno (protocolo `0003`, já Validado).
- Mapa: marcadores, contornos dos bairros, modo calor só com agressões que contam.
- Relatórios: indicadores, relatório na tela com todos os campos, erro ao gerar sem campos.
- Agente: menu sem Status e Usuários, página de usuários bloqueada, aba Saúde só para leitura.
- Menu do celular abrindo e fechando.

**Não testado no navegador:** o download do CSV (o endpoint já tinha sido testado no backend) e o GPS de um celular real (exige HTTPS fora do `localhost`).

---

## 5. Próximos passos (o que falta)

1. Publicar em servidor com HTTPS (README e `INSTALACAO.md`, seção 7) e testar no celular de verdade os critérios de aceite da seção 13 do spec, principalmente o GPS.
2. Opcional: testes automatizados versionados (pasta `tests/`).

---

## 6. Como retomar com uma IA

Envie esta mensagem junto com a pasta do projeto:

> Continue o desenvolvimento do projeto Vigiraiva. Leia `prd.md`, `spec.md`, `PROGRESSO.md` e `INSTALACAO.md`. Backend e frontend estão prontos e testados; veja a seção 5 do `PROGRESSO.md` para o que falta.

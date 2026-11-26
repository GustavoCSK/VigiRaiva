# PROGRESSO - Projeto Vigiraiva

> Este arquivo registra **onde o desenvolvimento parou**, **o que já foi testado** e **as decisões tomadas durante a implementação**.
> Última atualização: 25/11/2026.

---

## 1. Resumo do estado

| Parte | Situação |
| --- | --- |
| Backend (API PHP + SQLite) | **Concluído e testado** (40 de 40 verificações automáticas passaram) |
| Banco de dados (migrations, scripts de linha de comando) | **Concluído e testado** |
| Bibliotecas do mapa (Leaflet 1.9.4 + Leaflet.heat 0.2.0) | **Baixadas** em `frontend/assets/vendor/` |
| Frontend (HTML, CSS, JS) | **Concluído e testado no navegador** (Edge, computador e celular; ver seção 4.2) |
| `README.md` e `.gitignore` | **Concluídos** |

As funcionalidades previstas estão prontas. Os bairros oficiais do CIGA Geo já estão no projeto (`backend/database/bairros.geojson`). O que falta para entrar em produção está na seção 5: a publicação em servidor com HTTPS.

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

Arquivos criados:

- `bootstrap.php`, `public/index.php`, `config/config.php`, `routes/api.php`, `.htaccess` (em `backend/` e `backend/public/`)
- `app/Core/`: `Autoloader`, `Config`, `Container` (injeção de dependências por autowiring), `Database`, `DataHora`, `Log`, `Paginacao`, `Request`, `Response`, `Router`, `Session`, `Validator`, `Aplicacao` e `Exceptions/` (`HttpException`, `ValidacaoException`, `NaoAutorizadoException`, `ProibidoException`, `NaoEncontradoException`, `ConflitoException`)
- `app/Middleware/`: `AutenticacaoMiddleware`, `CsrfMiddleware`, `PerfilMiddleware`
- `app/Enums/`: enums do domínio + o trait `EnumComRotulo`
- `app/Models/`: modelos das tabelas + `Modelo` (classe base que converte linha do banco em objeto) e `FiltroRegistro` (filtros RN11)
- `app/Repositories/`: um por tabela + `FiltroRegistroSql`, `EstatisticaRepository`, `RelatorioRepository`
- `app/Services/`: regras de negócio por área + `UsuarioService`
- `app/Controllers/`: 14 controladores
- `database/migrations/001_criar_tabelas.sql` e `002_status_padrao.sql`
- `database/bairros.geojson`: **15 bairros oficiais do CIGA Geo** (camada `canoinhas:bairro`, obtida em 18/11/2026 pelo WMS público em KML, pois o WFS do portal está desligado). A caixa `limites_municipio` do `config.php` foi recalculada pela camada `canoinhas:limite_municipal`: a anterior (`min_lat -26.55`) cortava o sul do município, que vai até -26.61.
- `database/bairros.exemplo.geojson`: **2 bairros fictícios** (retângulos no centro de Canoinhas), só para teste
- `bin/migrar.php`, `bin/criar-admin.php`, `bin/importar-bairros.php`

Todas as rotas estão em `backend/routes/api.php`, com a matriz de permissões por perfil.

### 2.3 Frontend (`frontend/`)

- **Páginas públicas:** `index.html` (estática, sem script) e `registrar.html`.
- **Painel (`painel/`):** `login`, `inicio`, `mapa`, `registros`, `registro`, `novo-registro`, `animais`, `animal`, `matilhas`, `relatorios`, `status`, `usuarios`. Cada uma tem um script com o mesmo nome em `assets/js/paginas/`.
- **CSS (`assets/css/`):** `variaveis.css` (cores, espaçamentos, tema escuro), `base.css`, `componentes.css`, `publico.css`, `painel.css` (inclui `@media print` do relatório).
- **JS core:** `api.js`, `sessao.js`, `dom.js`, `formatadores.js`, `opcoes.js`.
- **JS componentes:** `mapa.js`, `seletor-local.js`, `upload-fotos.js`, `filtros.js`, `tabela.js`, `alertas.js`, `menu-painel.js`, e os extras `campos.js`, `dialogo.js`, `formulario-registro.js`.
- `assets/img/icone.svg` (ícone do site).

---

## 3. Decisões tomadas na implementação

1. **Nova coluna `registro.ultima_foto_numero`** (contador). Garante que números de fotos excluídas não sejam reaproveitados. `MAX(numero)` não bastaria: se a última foto for excluída, o número voltaria.
2. **A tabela `migracao`** é criada pelo `bin/migrar.php`, não pela migration 001.
3. **Repositórios e serviços extras:** `EstatisticaRepository` e `RelatorioRepository` (para manter todo SQL em Repositories), `FiltroRegistroSql` (filtros RN11 compartilhados), `UsuarioService`, `Core/Paginacao`, `Core/Container`.
4. **Salvar a aba Saúde valida o registro:** se o registro estiver `Pendente`, ele passa a `Validado` automaticamente, com histórico "Validado ao salvar a avaliação de saúde": ao salvar, o registro passa a compor as estatísticas oficiais.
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
    - Na aba Saúde, "Vacinado?" mostra só Sim/Não; "Em andamento" aparece apenas se já estiver gravado.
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

### 4.3 Compatibilidade com o PHP 8.6 (19/11/2026)

O computador de desenvolvimento passou do PHP 8.5.12 para o **PHP 8.6.0** (lançado em 19/11/2026). Com ele, usando um banco de teste temporário fora do projeto:

- Todos os arquivos `.php` passam na verificação de sintaxe (`php -l`), com todos os avisos ligados.
- `migrar.php`, `importar-bairros.php` (15 bairros) e `criar-admin.php` rodam sem erro.
- Servidor embutido: páginas públicas e do painel respondem `200`; login funciona; todas as rotas `GET` da API respondem `200` com sessão (e `401` sem ela).
- As funções de GD e EXIF usadas no `FotoService` (criar, redimensionar e gravar JPEG/PNG/WebP, ler EXIF) funcionam sem avisos.

A versão mínima continua sendo o PHP 8.2: o código não usa nada exclusivo do 8.6.

### 4.4 Testes de segurança (19/11/2026)

Bateria de 56 testes com PHP 8.6.0 contra o servidor embutido e um banco temporário (fora do projeto). Para repetir: `bash testes/seguranca.sh` (veja o `INSTALACAO.md`, seção 8). Já estavam corretos: travessia de diretório (`../`), injeção de SQL nos filtros, CSRF, fixação de sessão, cookie `HttpOnly` + `SameSite=Strict`, permissões por perfil (agente não cria usuário nem se promove a admin), upload (arquivo falso recusado; JPEG com código PHP colado é regravado pelo GD e o código some), honeypot/tempo mínimo, coordenada fora do município e erros sem caminho de arquivo.

Corrigido nesta rodada:

1. **Força bruta no login:** após 5 falhas para o mesmo e-mail em 15 minutos, o login responde `429` até a janela passar, mesmo com a senha certa (migration `003_tentativa_login.sql`; o banco guarda só o SHA-256 do e-mail).
2. **Descoberta de e-mails pelo tempo de resposta:** e-mail inexistente demorava ~0,35 s a mais (calculava um hash novo). Agora compara com um hash fixo; a diferença ficou em ~0,01 s.
3. **Fórmulas no CSV:** um `=HYPERLINK(...)` digitado no ponto de referência virava fórmula no Excel. Textos que começam com `= + - @` ganham um apóstrofo; números (ex.: latitude `-26.17`) não mudam.
4. **Versão do PHP exposta:** o cabeçalho `X-Powered-By: PHP/8.6.0` foi removido.
5. **Cabeçalhos:** a CSP das páginas ganhou `object-src 'none'` e `base-uri 'none'`, mais `Permissions-Policy` (só GPS liberado) e `Cross-Origin-Opener-Policy`. A API passou a enviar `Content-Security-Policy: default-src 'none'` e `Cross-Origin-Resource-Policy: same-origin`. Os exemplos de Apache/Nginx do `INSTALACAO.md` não enviavam nenhum cabeçalho de segurança nas páginas; agora enviam, com HSTS.

Fica para depois: Trusted Types (`require-trusted-types-for 'script'`) quebraria o mapa, porque o Leaflet monta os ícones com `innerHTML`. Também fica para depois o prefixo `__Host-` no cookie, que exige HTTPS e por isso não funciona no `localhost` sem certificado.

### 4.5 Mapa do "Registrar ocorrência" em lugar errado (19/11/2026)

No computador, o "GPS" é estimado pela internet ou pelo Wi-Fi e costuma cair em outra cidade. O formulário aceitava essa posição, levava o mapa e o alfinete para lá e o envio só era recusado no fim. Testado com o Edge automatizado: os toques no mapa sempre estiveram precisos (menos de 1 px de erro).

- `/api/opcoes` agora informa `limites_municipio`. O mapa recusa na hora uma posição de GPS, um toque ou um arraste fora de Canoinhas, explica o motivo e continua centrado na cidade.
- Se a posição tiver erro maior que 200 m, avisa que ela é aproximada e pede para conferir e arrastar o marcador.
- O aviso da localização passou para baixo do mapa. Quando o texto muda de tamanho, o mapa não se desloca (antes ele "pulava" uns 20 px e parecia que o alfinete saía do lugar tocado).
- **Localização desligada no Windows:** o Edge deixava o pedido de GPS parado para sempre, o botão ficava desativado e nada acontecia. O limite de tempo do navegador só conta depois da permissão, por isso agora há um limite próprio de 20 s. Ao estourar, o botão volta a funcionar e a mensagem explica onde ligar a localização. Se o GPS responder atrasado, ele não move um local já marcado por toque.
- O `router.php` envia `Cache-Control: no-cache`, para o navegador não usar JS/CSS antigos depois de uma atualização.

### 4.6 Pedidos da Vigilância Sanitária (25/11/2026)

- **Identidade visual:** a cor de destaque passou ao azul da Prefeitura de Canoinhas. O topo e o rodapé da página pública mostram "Vigilância Sanitária de Canoinhas" no lugar de "IFSC e Prefeitura". A página inicial ganhou a frase "Inicie clicando em uma das opções abaixo."
- **Relatórios com gráficos e PDF:** o relatório mostra gráficos de barras por bairro, tipo de ocorrência, porte e status, na tela e no PDF. O botão "Baixar CSV" deu lugar a "Baixar PDF". O PDF é gerado no servidor por `App\Core\Pdf` (sem bibliotecas externas): A4 deitado, cabeçalho da Vigilância Sanitária, gráficos, tabela com quebra de linha e cabeçalho repetido a cada página, numeração "Página X de Y". O CSV continua disponível na API (`formato: "csv"`).
- **Tela "Fotos dos animais"** (`painel/fotos.html`, perfis agente, gestor e admin): mostra os registros com foto lado a lado (filtros RN11 e opção "só sem animal vinculado"). A equipe marca as denúncias do mesmo cão e junta todas num animal existente ou novo, numa única transação (`POST /api/animais/juntar-registros`, até 50 registros por vez). Lista em `GET /api/registros/galeria`.
- **Cloudflare Turnstile:** verificação "Não sou um robô" opcional no formulário público e no login, ligada pelas variáveis `VIGIRAIVA_TURNSTILE_SITE_KEY` e `VIGIRAIVA_TURNSTILE_SECRET_KEY`. O token é conferido no servidor (falha fechada) sem enviar o IP do cidadão. A CSP libera `https://challenges.cloudflare.com` em `script-src` e `frame-src`; o `php-dev.cmd` liga a extensão openssl. Guia de proxy/WAF do Cloudflare no `INSTALACAO.md`, seção 7.
- **Atalho com ícone:** `vigiraiva.ico`, `abrir-vigiraiva.cmd` (liga o servidor minimizado e abre o navegador) e `criar-atalho.cmd` (cria o atalho `Vigiraiva.lnk` com o ícone na pasta do projeto; o `.lnk` fica fora do GitHub porque guarda o caminho do computador).
- **Testes:** os 56 testes de `testes/seguranca.sh` continuam passando. Testados também: galeria e junção (inclusive lista vazia, animal inexistente e falta do token CSRF), PDF gerado pela API e aberto num leitor de PDF, e o Turnstile com as chaves de teste do Cloudflare (aprova com token; recusa sem token e com a chave que sempre recusa).

---

## 5. Próximos passos (o que falta)

1. Publicar em servidor com HTTPS (README e `INSTALACAO.md`, seção 7) e testar no celular de verdade, principalmente o GPS.
2. Criar as chaves do Cloudflare Turnstile para o domínio definitivo e configurar as variáveis de ambiente no servidor.
3. Opcional: ampliar os testes automatizados (hoje há `testes/seguranca.sh`).


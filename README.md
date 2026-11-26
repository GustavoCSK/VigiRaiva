# Vigiraiva

Sistema de registro georreferenciado de cães errantes e de agressões/mordidas em Canoinhas/SC. Projeto de extensão do IFSC com a Prefeitura Municipal de Canoinhas.

- **Área pública** (`/`): o cidadão registra, sem login e de forma anônima, um cão avistado ou uma agressão, com local (GPS ou mapa), características do animal e fotos. Ao final recebe um número de protocolo.
- **Painel da equipe** (`/painel/`): alertas de agressão (lidos e não lidos por usuário), mapa de pontos e de calor, fila de triagem com status, aba Saúde, animais e matilhas, indicadores, relatórios com gráficos (por bairro, tipo de ocorrência, porte e status) na tela e em PDF, tela de fotos para juntar denúncias repetidas do mesmo cão, cadastro de status e de usuários.

**Para rodar no Windows pela primeira vez, siga o [PASSO-A-PASSO.md](PASSO-A-PASSO.md).**

Documentos do projeto: `DOCUMENTACAO.md` (atualizações pedidas pela Vigilância Sanitária), `PROGRESSO.md` (estado e decisões), `INSTALACAO.md` (instalação detalhada e produção), `PUBLICACAO.md` (guia para publicar no servidor) e `PASSO-A-PASSO.md` (guia rápido no Windows).

## Requisitos

- PHP 8.2 ou mais novo com as extensões `pdo_sqlite`, `gd`, `fileinfo` e `mbstring` (`exif` é opcional, endireita fotos tiradas com o celular deitado).
- Navegador atualizado. O GPS do navegador só funciona em `localhost` ou em HTTPS.

Não há Node.js, npm, Composer, framework nem etapa de build. O banco é SQLite (arquivo único). O Leaflet já está em `frontend/assets/vendor/`.

## Instalação (desenvolvimento)

Na raiz do projeto. No Windows, use `php-dev.cmd` no lugar de `php` (ele liga as extensões sem mexer no `php.ini`).

```bash
php backend/bin/migrar.php                 # cria o banco e as pastas de fotos e logs
php backend/bin/importar-bairros.php       # importa backend/database/bairros.geojson
php backend/bin/criar-admin.php            # cria o primeiro administrador (pergunta nome, e-mail e senha)
php -S localhost:8000 router.php           # no Windows: iniciar.cmd
```

Abra http://localhost:8000 (área pública) e http://localhost:8000/painel/login.html (painel).

**Bairros:** `backend/database/bairros.geojson` já traz os 15 bairros oficiais do **CIGA Geo de Canoinhas** (https://canoinhas.geo.ciga.sc.gov.br/externo), em WGS84 com a propriedade `nome`. Como atualizar esse arquivo está no `INSTALACAO.md`, seção 5.

Detalhes, problemas comuns e banco de teste separado: veja `INSTALACAO.md`.

## Produção (Apache ou Nginx)

- `frontend/` é a raiz do site; o prefixo `/api` vai para `backend/public/index.php`.
- `backend/database/`, `backend/storage/` e `backend/config/` nunca podem ser acessíveis pela web (o `backend/.htaccess` nega o acesso no Apache).
- Defina `VIGIRAIVA_AMBIENTE=producao` (esconde detalhes de erro) e use HTTPS (GPS do celular e cookie seguro da sessão).
- Dê permissão de escrita ao usuário do servidor web em `backend/database/` e `backend/storage/`.
- `php.ini`: `upload_max_filesize = 8M`, `post_max_size = 48M`, `max_file_uploads = 20`, `expose_php = Off`.
- O servidor deve enviar nas páginas os mesmos cabeçalhos de segurança do `router.php`: `Content-Security-Policy` (`default-src 'self'`, imagens também de `https://tile.openstreetmap.org`, script e frame também de `https://challenges.cloudflare.com` para o Turnstile), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy` e `Strict-Transport-Security`. O frontend não usa estilos nem scripts inline. A API já envia os dela pelo PHP.
- Após rodar `git pull`, rode de novo `php-dev.cmd backend\bin\migrar.php` (a migration `003` cria a tabela do bloqueio de login).

Exemplos completos de configuração do Apache e do Nginx estão no `INSTALACAO.md`, seção 7.

### Cloudflare

- **Turnstile (anti-robô):** defina `VIGIRAIVA_TURNSTILE_SITE_KEY` e `VIGIRAIVA_TURNSTILE_SECRET_KEY` para exigir a verificação "Não sou um robô" no formulário público e no login. Sem as chaves, fica desligado.
- **Proxy/WAF:** como colocar o site atrás do Cloudflare (HTTPS Full strict, WAF, limite de requisições, sem cache na API) está no `INSTALACAO.md`, seção 7.

## Testes de segurança

`bash testes/seguranca.sh` (no Windows, pelo Git Bash) faz 56 verificações contra um servidor e um banco temporários, sem tocar no banco de verdade. Detalhes no `INSTALACAO.md`, seção 8.

## Backup

Copie **juntos**, com o servidor parado, o arquivo `backend/database/vigiraiva.sqlite` (e os `-wal`/`-shm`, se existirem) e a pasta `backend/storage/fotos/`. Um sem o outro deixa registros apontando para fotos inexistentes, ou fotos sem registro.

## Privacidade (RN04)

- O formulário público não pede dados pessoais, não abre sessão e não cria cookie; o sistema não grava IP nem user-agent.
- As fotos são reencodadas, o que apaga os metadados EXIF (modelo do aparelho e coordenadas).
- O log de erros não grava o corpo das requisições públicas nem IP.
- **Recomendação de infraestrutura:** desative ou anonimize o log de acesso do servidor web para `/api/publico/*` (exemplos no `INSTALACAO.md`).
- Os mapas usam tiles do OpenStreetMap: ao carregá-los, o navegador do cidadão envia o próprio IP aos servidores do OpenStreetMap. O sistema não guarda essa informação, e isso está informado no rodapé da área pública; mencione também na política de privacidade da Prefeitura.
- Com o Cloudflare Turnstile ligado, o widget também se conecta aos servidores do Cloudflare (que recebem o IP). O backend não envia o IP ao Cloudflare, e o rodapé do formulário avisa o cidadão.

## Estrutura

```
backend/     API PHP (MVC + Services + Repositories), SQLite, scripts em bin/
frontend/    HTML, CSS e JS (módulos ES) sem framework
  index.html, registrar.html          área pública
  painel/*.html                       painel da equipe
  assets/css/                         variaveis, base, componentes, publico, painel
  assets/js/core/                     api, sessao, dom, formatadores, opcoes
  assets/js/componentes/              mapa, seletor-local, upload-fotos, filtros, tabela, alertas,
                                      menu-painel, campos, dialogo, formulario-registro
  assets/js/paginas/                  um script por página, com o mesmo nome
  assets/img/                         ícone do site
  assets/vendor/                      Leaflet 1.9.4 e Leaflet.heat
router.php   roteador do servidor embutido do PHP (só desenvolvimento)
testes/      seguranca.sh: testes de segurança com banco temporário
```

Arquivos de apoio do frontend: `assets/js/core/opcoes.js` (cache de `/api/opcoes`), `componentes/campos.js` (campos de formulário acessíveis), `componentes/dialogo.js` (confirmações e formulários em `<dialog>`) e `componentes/formulario-registro.js` (formulário compartilhado entre a área pública, o cadastro em campo e a edição). A página `index.html` é estática e não carrega script.

## Perfis

| Perfil | Pode |
| --- | --- |
| `agente` | ver tudo, criar e editar registros, mudar status, cadastrar animais e matilhas, vincular registros |
| `saude` | ver tudo, criar registros, mudar status, preencher a aba Saúde, editar a situação do animal |
| `gestor` | tudo do agente e da saúde, excluir animais e matilhas, cadastro de status |
| `admin` | tudo, excluir registros e gerenciar usuários |

As permissões são conferidas no backend; o frontend só esconde os botões.

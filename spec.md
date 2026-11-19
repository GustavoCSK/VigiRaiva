# SPEC - Projeto Vigiraiva

> **Especificação Técnica de Desenvolvimento**
> **Base:** `prd.md` v2.0 (incluindo as respostas da Vigilância Sanitária na seção 6)
> **Público-alvo deste documento:** agente de IA / desenvolvedor responsável pela implementação.
> **Regra de ouro:** quando este documento e o PRD divergirem, **este documento prevalece**, porque já incorpora as decisões tomadas com a Vigilância. O que não estiver aqui nem no PRD **não deve ser implementado** sem confirmação.

---

## 0. Sumário

1. Stack e requisitos de ambiente
2. Arquitetura (MVC dividido em backend e frontend)
3. Estrutura de pastas
4. Regras de negócio consolidadas
5. Modelo de dados (SQLite)
6. Protocolo e armazenamento de fotos
7. API (endpoints)
8. Frontend (páginas e componentes)
9. Perfis e permissões
10. Segurança e privacidade
11. Padrões de código, clean code e documentação
12. Ordem de implementação
13. Critérios de aceite

---

## 1. Stack e requisitos de ambiente

| Camada | Tecnologia | Observações |
| --- | --- | --- |
| Frontend | HTML5, CSS3, JavaScript (ES2020+, módulos nativos `type="module"`) | **Sem framework e sem etapa de build** (nada de React, Vue, Webpack, Vite, npm). |
| Backend | PHP **8.2+** | Sem framework. **Sem Composer**: autoload próprio no padrão PSR-4. |
| Banco de dados | SQLite 3 via PDO (`pdo_sqlite`) | Arquivo único em `backend/database/`. |
| Mapa | Leaflet 1.9.x + plugin Leaflet.heat | Arquivos **copiados para `frontend/assets/vendor/`** (não usar CDN em produção). Tiles do OpenStreetMap. |
| Imagens | Extensão GD + `fileinfo` | Usadas para validar, redimensionar e reencodar fotos. |

Extensões PHP obrigatórias: `pdo_sqlite`, `gd`, `fileinfo`, `mbstring`, `json`.

Configurações globais:

- Fuso horário: `America/Sao_Paulo` (`date_default_timezone_set` no bootstrap).
- Codificação: UTF-8 em tudo (arquivos, banco, respostas HTTP).
- Idioma da interface: português do Brasil.
- Centro padrão do mapa (Canoinhas/SC): latitude `-26.1766`, longitude `-50.3900`, zoom `13`.

---

## 2. Arquitetura

### 2.1 Visão geral do MVC

O projeto segue MVC com **separação física entre backend e frontend**:

| Papel MVC | Onde fica | Responsabilidade |
| --- | --- | --- |
| **Model** | `backend/app/Models` (entidades) + `backend/app/Repositories` (acesso a dados) | Representar os dados do domínio e persistir no SQLite. |
| **Controller** | `backend/app/Controllers` | Receber a requisição HTTP, validar a entrada, chamar o Service, devolver a resposta JSON. |
| **View** | `frontend/` (HTML + CSS + JS) | Renderizar a interface e consumir a API JSON. O backend **nunca** gera HTML. |

Camada adicional obrigatória para manter o clean code:

- **Services** (`backend/app/Services`): concentram **todas as regras de negócio** (RN). Controllers não contêm regra de negócio; Repositories não contêm regra de negócio, apenas SQL.

### 2.2 Fluxo de uma requisição

```
Navegador (frontend/*.html + JS)
   │  fetch('/api/...')  (JSON ou multipart/form-data)
   ▼
backend/public/index.php  (front controller)
   │  bootstrap → autoload → config → Router
   ▼
Middlewares (Auth, Perfil, CSRF)
   ▼
Controller  →  Validator  →  Service  →  Repository  →  SQLite (PDO)
   ▼
Response::json(...)
```

### 2.3 Servidor web e roteamento

- Em produção (Apache ou Nginx): o document root aponta para `frontend/`, e o prefixo `/api` é direcionado para `backend/public/index.php`.
- Em desenvolvimento: usar o servidor embutido do PHP com o script `router.php` na raiz do projeto:
  `php -S localhost:8000 router.php`
  O `router.php` envia `/api/*` para `backend/public/index.php` e serve os arquivos estáticos de `frontend/` para o restante.
- As pastas `backend/database/` e `backend/storage/` **nunca** podem ser acessíveis diretamente pela web.

---

## 3. Estrutura de pastas

```
Projeto_Virgiraiva/
├── prd.md
├── spec.md
├── README.md                      # como instalar, rodar e criar o primeiro admin
├── router.php                     # roteador do servidor embutido (apenas desenvolvimento)
├── .gitignore                     # ignora *.sqlite, storage/fotos/*, storage/logs/*
│
├── backend/
│   ├── public/
│   │   └── index.php              # front controller: único ponto de entrada da API
│   │
│   ├── bootstrap.php              # autoload, config, timezone, tratamento global de erros
│   │
│   ├── config/
│   │   └── config.php             # caminhos, limites de upload, limites geográficos, sessão
│   │
│   ├── routes/
│   │   └── api.php                # declaração de todas as rotas (método, caminho, controller, middlewares)
│   │
│   ├── app/
│   │   ├── Core/                  # infraestrutura genérica, sem regra de negócio
│   │   │   ├── Autoloader.php     # PSR-4: namespace App\ → backend/app/
│   │   │   ├── Router.php
│   │   │   ├── Request.php
│   │   │   ├── Response.php
│   │   │   ├── Database.php       # conexão PDO única (singleton), PRAGMAs
│   │   │   ├── Session.php        # sessão PHP apenas para usuários autenticados
│   │   │   ├── Validator.php
│   │   │   └── Exceptions/
│   │   │       ├── HttpException.php
│   │   │       ├── ValidacaoException.php
│   │   │       ├── NaoAutorizadoException.php
│   │   │       └── NaoEncontradoException.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── AutenticacaoMiddleware.php
│   │   │   ├── PerfilMiddleware.php
│   │   │   └── CsrfMiddleware.php
│   │   │
│   │   ├── Enums/                 # enums nativos do PHP 8.1+; fonte única dos valores permitidos
│   │   │   ├── TipoRegistro.php   # avistamento | agressao
│   │   │   ├── OrigemRegistro.php # publico | interno
│   │   │   ├── Porte.php          # pequeno | medio | grande
│   │   │   ├── Condicao.php       # saudavel | emagrecido | machucado
│   │   │   ├── TipoLesao.php      # profundo | corte | lacerado | arranhao | lambedura | perfurante
│   │   │   ├── SituacaoProcedimento.php # sim | nao | em_andamento
│   │   │   ├── Perfil.php         # agente | saude | gestor | admin
│   │   │   └── StatusSistema.php  # pendente | validado | rejeitado
│   │   │
│   │   ├── Models/                # entidades (objetos de dados com tipagem, sem SQL)
│   │   │   ├── Registro.php
│   │   │   ├── RegistroFoto.php
│   │   │   ├── AvaliacaoSaude.php
│   │   │   ├── Animal.php
│   │   │   ├── Matilha.php
│   │   │   ├── Status.php
│   │   │   ├── Bairro.php
│   │   │   ├── Alerta.php
│   │   │   └── Usuario.php
│   │   │
│   │   ├── Repositories/          # todo o SQL do sistema fica aqui (PDO + prepared statements)
│   │   │   ├── RegistroRepository.php
│   │   │   ├── RegistroFotoRepository.php
│   │   │   ├── AvaliacaoSaudeRepository.php
│   │   │   ├── AnimalRepository.php
│   │   │   ├── MatilhaRepository.php
│   │   │   ├── StatusRepository.php
│   │   │   ├── HistoricoStatusRepository.php
│   │   │   ├── BairroRepository.php
│   │   │   ├── AlertaRepository.php
│   │   │   └── UsuarioRepository.php
│   │   │
│   │   ├── Services/              # regras de negócio
│   │   │   ├── RegistroService.php
│   │   │   ├── ProtocoloService.php
│   │   │   ├── FotoService.php
│   │   │   ├── AvaliacaoSaudeService.php
│   │   │   ├── AnimalService.php
│   │   │   ├── MatilhaService.php
│   │   │   ├── StatusService.php
│   │   │   ├── AlertaService.php
│   │   │   ├── GeoService.php     # identifica o bairro por ponto-em-polígono
│   │   │   ├── EstatisticaService.php
│   │   │   ├── RelatorioService.php
│   │   │   └── AutenticacaoService.php
│   │   │
│   │   └── Controllers/
│   │       ├── PublicoRegistroController.php   # formulário anônimo
│   │       ├── OpcoesController.php            # devolve os enums para o frontend
│   │       ├── AutenticacaoController.php
│   │       ├── RegistroController.php
│   │       ├── AvaliacaoSaudeController.php
│   │       ├── FotoController.php
│   │       ├── AnimalController.php
│   │       ├── MatilhaController.php
│   │       ├── StatusController.php
│   │       ├── AlertaController.php
│   │       ├── BairroController.php
│   │       ├── EstatisticaController.php
│   │       ├── RelatorioController.php
│   │       └── UsuarioController.php
│   │
│   ├── database/
│   │   ├── migrations/            # arquivos SQL numerados, executados em ordem
│   │   │   ├── 001_criar_tabelas.sql
│   │   │   └── 002_status_padrao.sql
│   │   ├── bairros.geojson        # polígonos dos bairros de Canoinhas (extraídos do CIGA Geo de Canoinhas, RN09)
│   │   └── vigiraiva.sqlite       # gerado; NÃO versionar
│   │
│   ├── storage/
│   │   ├── fotos/                 # TODAS as fotos dos registros (ex.: 0001-01.jpg)
│   │   └── logs/                  # log de erros da aplicação (sem dados pessoais)
│   │
│   └── bin/                       # scripts de linha de comando
│       ├── migrar.php             # cria/atualiza o banco
│       ├── criar-admin.php        # cria o primeiro usuário admin (senha digitada no terminal)
│       └── importar-bairros.php   # importa bairros.geojson para a tabela bairro
│
└── frontend/
    ├── index.html                 # página pública: escolha "Avistei um cão" / "Houve uma agressão"
    ├── registrar.html             # formulário público (tipo via ?tipo=avistamento|agressao)
    │
    ├── painel/                    # área restrita
    │   ├── login.html
    │   ├── inicio.html            # alertas lidos/não lidos + resumo
    │   ├── mapa.html              # mapa de pontos e mapa de calor + filtros
    │   ├── registros.html         # lista/fila de registros + filtros
    │   ├── registro.html          # detalhe (?id=): dados, fotos, status, aba Saúde, vínculo com animal
    │   ├── novo-registro.html     # cadastro em campo pelo agente
    │   ├── animais.html
    │   ├── animal.html            # detalhe/edição (?id=)
    │   ├── matilhas.html
    │   ├── relatorios.html        # relatório manual com checkboxes de campos
    │   ├── status.html            # cadastro de status
    │   └── usuarios.html          # apenas admin
    │
    └── assets/
        ├── css/
        │   ├── variaveis.css      # cores, espaçamentos, tipografia (custom properties)
        │   ├── base.css           # reset e estilos globais
        │   ├── componentes.css    # botões, formulários, cards, tabelas, badges, abas
        │   ├── publico.css
        │   └── painel.css
        ├── js/
        │   ├── core/
        │   │   ├── api.js         # wrapper de fetch: base URL, JSON, CSRF, tratamento de erro
        │   │   ├── sessao.js      # verifica login e redireciona para login.html
        │   │   ├── dom.js         # helpers seguros de criação de elementos (sem innerHTML com dados)
        │   │   └── formatadores.js# datas, protocolo, rótulos dos enums
        │   ├── componentes/
        │   │   ├── mapa.js        # inicialização do Leaflet, marcadores, camada de calor
        │   │   ├── seletor-local.js # GPS do navegador ou clique no mapa
        │   │   ├── upload-fotos.js# seleção, pré-visualização e remoção antes do envio
        │   │   ├── filtros.js     # período, bairro, tipo, status, porte
        │   │   ├── tabela.js      # tabela paginada
        │   │   ├── alertas.js     # lista de alertas lidos/não lidos
        │   │   └── menu-painel.js # navegação conforme o perfil
        │   └── paginas/           # um arquivo por página HTML, mesmo nome
        │       ├── registrar.js
        │       ├── login.js
        │       ├── inicio.js
        │       └── ... (demais páginas)
        ├── img/
        └── vendor/
            ├── leaflet/
            └── leaflet-heat/
```

Regras da estrutura:

- **Um arquivo por classe** no PHP; nome do arquivo = nome da classe.
- Namespaces espelham as pastas: `App\Controllers\RegistroController` → `backend/app/Controllers/RegistroController.php`.
- Cada página HTML tem **exatamente um** script de página em `assets/js/paginas/` com o mesmo nome.
- Não criar pastas fora deste mapa sem necessidade real; se criar, documentar no `README.md`.

---

## 4. Regras de negócio consolidadas

> Os códigos RN do PRD foram mantidos. As alterações decididas na seção 6 do PRD estão marcadas como **(alterada)** ou **(nova)**.

### RN01 - Status e triagem (alterada)

- Todo registro tem **um status**, escolhido a partir de um **cadastro de status** gerenciável (tabela `status`).
- Existem três status de sistema, criados pela migration e que **não podem ser excluídos nem renomeados no código** (podem ter cor e descrição alteradas):

  | Chave (`chave_sistema`) | Nome | Conta nas estatísticas? |
  | --- | --- | --- |
  | `pendente` | Pendente | Não |
  | `validado` | Validado | Sim |
  | `rejeitado` | Rejeitado | Não |

- O gestor pode cadastrar status adicionais (ex.: "Em atendimento", "Animal recolhido"), informando nome, descrição, cor e se **conta nas estatísticas** (`contabiliza_estatistica`).
- Status inicial:
  - registro da população (origem `publico`) → `pendente`;
  - registro feito por usuário autenticado (origem `interno`) → `validado`.
- Todo registro aparece no mapa da vigilância; registros cujo status não contabiliza aparecem com **marcador diferenciado** (borda tracejada ou opacidade reduzida + cor do status).
- **Estatísticas e relatórios oficiais** consideram apenas registros cujo status tem `contabiliza_estatistica = 1`.
- Toda mudança de status gera uma linha em `historico_status` (quem, quando, de qual para qual, observação).
- O campo `validado_em` do registro é preenchido **na primeira vez** que o registro passa para um status que contabiliza; ele não é sobrescrito depois (serve à métrica "tempo médio até a validação").
- Status em uso por algum registro não pode ser excluído; só pode ser **desativado** (`ativo = 0`), deixando de aparecer nas opções de escolha.

### RN02 - Avaliação das lesões

- Apenas usuários com perfil `saude` (ou `gestor`/`admin`) preenchem a aba Saúde.
- A aba Saúde existe somente para registros do tipo `agressao`.
- As características das lesões são de **múltipla escolha** (uma ou mais de `TipoLesao`).
- O cidadão nunca informa gravidade. **Não existe classificação de urgência** nem cálculo de gravidade no sistema.

### RN03 - Alerta de mordedura (alterada)

- A regra "3 agressões em 15 dias por bairro" **foi descartada**.
- **Toda vez que um registro do tipo `agressao` é criado** (qualquer origem, antes de qualquer validação), o sistema cria um alerta.
- Alertas são visíveis **somente para usuários autenticados**; o cidadão não vê alertas.
- Os alertas aparecem na **tela inicial do painel** (`painel/inicio.html`), separados ou marcados como **não lidos** e **lidos**.
- O estado lido/não lido é **por usuário**: quando um usuário abre/marca um alerta como lido, ele continua não lido para os demais.
- Ações: marcar um alerta como lido, marcar todos como lidos, marcar como não lido. O alerta leva ao detalhe do registro.
- Texto padrão do alerta: `Nova agressão/mordida registrada - protocolo {protocolo} - {bairro ou "bairro não identificado"}`.

### RN04 - Anonimato garantido

- Registros da população **não armazenam** IP, user-agent, cookies, identificadores de dispositivo nem dados pessoais.
- As rotas públicas **não iniciam sessão PHP** e não definem nenhum cookie.
- Os metadados EXIF das fotos (que podem conter modelo do aparelho e coordenadas) **são removidos** ao reencodar a imagem (seção 6.3).
- O log de erros da aplicação nunca grava o corpo da requisição pública nem o IP.
- Recomendação de infraestrutura (documentar no README): desativar ou anonimizar o log de acesso do servidor web para `/api/publico/*`.

### RN05 - Agrupamento por animal

- Um agente pode vincular **vários registros a um único animal** (`registro.animal_id`).
- Um registro pertence a no máximo um animal. O vínculo pode ser desfeito.
- O agente pode cadastrar um animal a partir de um registro existente (os dados do registro preenchem o cadastro do animal).

### RN06 - Formulário mínimo

- O formulário público contém **apenas** os campos da seção 3.1 do PRD. Nenhum campo adicional (nome, telefone, e-mail, CPF, bairro digitado etc.).
- O bairro é **identificado automaticamente** pelas coordenadas (RN09), nunca perguntado ao cidadão.

### RN07 - Protocolo (nova)

- **Todo registro**, de qualquer origem, gera um **número de protocolo único** no momento da criação.
- O protocolo é exibido ao cidadão ao final do envio e aparece em todas as telas do painel.
- Formato e geração: seção 6.1.

### RN08 - Matilhas (nova)

- Cães da mesma matilha ficam associados entre si por meio de um cadastro de **matilha** (`matilha`), e cada animal pertence a no máximo uma matilha (`animal.matilha_id`).
- O agente cria a matilha, dá um nome/identificação (ex.: "Matilha da Praça Lauro Müller") e adiciona ou remove animais.
- O campo "Estava em grupo?" do formulário **não** cria matilha automaticamente; é apenas informação para o agente.

### RN09 - Identificação do bairro (nova)

- **Fonte oficial dos dados geográficos:** os polígonos dos bairros, o limite do município e qualquer outra camada de geolocalização usada pelo sistema devem ser obtidos do **CIGA Geo de Canoinhas** (portal de geoprocessamento do município, mantido pelo CIGA: https://canoinhas.geo.ciga.sc.gov.br/externo). Não usar dados de outras fontes (OpenStreetMap, IBGE, desenhos manuais) para os bairros. Se a camada vier em outro formato ou sistema de coordenadas (ex.: Shapefile, SIRGAS 2000 / UTM), converter para GeoJSON em latitude/longitude (WGS84) antes de importar, mantendo o nome do bairro na propriedade `nome`.
- Ao criar ou alterar a localização de um registro, o `GeoService` verifica em qual polígono de `bairro` o ponto está (algoritmo ray casting, suportando `Polygon` e `MultiPolygon`).
- Se o ponto não estiver em nenhum bairro, `bairro_id` fica `NULL` e o registro aparece como "Bairro não identificado". Usuários autenticados podem corrigir o bairro manualmente.
- Coordenadas fora da caixa limite do município (definida em `config.php`) são **rejeitadas** com mensagem clara.

### RN10 - Procedimentos do animal (nova)

- Vacinação, castração e recolhimento usam os valores `sim`, `nao`, `em_andamento` (`SituacaoProcedimento`).
  - Observação: no PRD, "Vacinado?" é Sim/Não; foi padronizado com os três valores por simplicidade. O formulário da aba Saúde pode exibir apenas Sim/Não para vacinação, mas o banco aceita os três.
- O cadastro do **animal** guarda a situação **atual** (vacinado, castrado, recolhido).
- A aba Saúde de um registro guarda a situação **informada naquela agressão** (registro histórico). Ao salvar a aba Saúde de um registro vinculado a um animal, o sistema atualiza também a situação atual do animal.

### RN11 - Filtros do painel (nova)

- Filtros disponíveis no mapa, na lista de registros, nas estatísticas e nos relatórios: **período** (data inicial e final da ocorrência), **bairro**, **tipo**, **status** e **porte**. Todos opcionais e combináveis.
- Padrão da lista e do mapa: últimos 30 dias, todos os status exceto `rejeitado`.

### RN12 - Relatório manual (nova)

- **Não existe relatório automático** nem agendamento.
- O relatório é gerado **somente quando um usuário autenticado solicitar**, em `painel/relatorios.html`.
- O usuário escolhe, por **checkboxes**, quais informações entram no relatório. Devem estar disponíveis **todas** as informações do registro, da avaliação de saúde e do animal vinculado (lista na seção 7.9).
- Aplicam-se os filtros da RN11. Por RN01, o relatório só inclui registros com status que contabiliza.
- Saídas: tabela na tela pronta para impressão (CSS `@media print`; o usuário salva em PDF pela impressão do navegador) e download em **CSV** (separador `;`, UTF-8 com BOM, para abrir corretamente no Excel em pt-BR).
- O cabeçalho do relatório mostra: título, período, filtros aplicados, total de registros, data/hora de geração e nome do usuário que gerou.

### RN13 - UBS (nova)

- As UBS registram agressões **pelo mesmo formulário público**, sem login e com as mesmas regras de anonimato. Não há perfil específico para UBS.

### RN14 - Fora do escopo (mantido do PRD)

Não implementar: campo "fêmea no cio", priorização automática de castração, classificação de comportamento (apenas "agressivo: sim/não"), classificação de urgência, alertas por quantidade ou raio, relatórios automáticos, consulta pública de protocolo.

---

## 5. Modelo de dados (SQLite)

### 5.1 Convenções

- Nomes de tabelas e colunas em **português, snake_case, singular**.
- Chave primária `id INTEGER PRIMARY KEY AUTOINCREMENT`.
- Datas como `TEXT` no formato `YYYY-MM-DD HH:MM:SS`, no fuso `America/Sao_Paulo`.
- Booleanos como `INTEGER` com `CHECK (coluna IN (0,1))`.
- Enums como `TEXT` com `CHECK (coluna IN (...))`, espelhando os enums do PHP.
- Ao abrir a conexão, executar sempre:
  `PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;`

### 5.2 Diagrama de relacionamentos

```
usuario ─┬─< registro (criado_por_id, nulo para público)
         ├─< historico_status
         ├─< avaliacao_saude (profissional_id)
         └─< alerta_leitura >─ alerta >── registro

status ──< registro
bairro ──< registro
animal ──< registro          matilha ──< animal
registro ──< registro_foto
registro ──1 avaliacao_saude ──< avaliacao_lesao
```

### 5.3 Script de criação (`001_criar_tabelas.sql`)

```sql
CREATE TABLE usuario (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT    NOT NULL,
    email           TEXT    NOT NULL UNIQUE,
    senha_hash      TEXT    NOT NULL,
    perfil          TEXT    NOT NULL CHECK (perfil IN ('agente','saude','gestor','admin')),
    ativo           INTEGER NOT NULL DEFAULT 1 CHECK (ativo IN (0,1)),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

CREATE TABLE status (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    nome                    TEXT    NOT NULL UNIQUE,
    descricao               TEXT,
    cor                     TEXT    NOT NULL DEFAULT '#6B7280',   -- hexadecimal #RRGGBB
    contabiliza_estatistica INTEGER NOT NULL DEFAULT 0 CHECK (contabiliza_estatistica IN (0,1)),
    chave_sistema           TEXT    UNIQUE CHECK (chave_sistema IN ('pendente','validado','rejeitado')),
    ordem                   INTEGER NOT NULL DEFAULT 0,
    ativo                   INTEGER NOT NULL DEFAULT 1 CHECK (ativo IN (0,1)),
    criado_em               TEXT    NOT NULL,
    atualizado_em           TEXT    NOT NULL
);

CREATE TABLE bairro (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nome        TEXT NOT NULL UNIQUE,
    geojson     TEXT NOT NULL,             -- geometria Polygon/MultiPolygon
    min_lat     REAL NOT NULL,             -- caixa limite para pré-filtro rápido
    max_lat     REAL NOT NULL,
    min_lng     REAL NOT NULL,
    max_lng     REAL NOT NULL
);

CREATE TABLE matilha (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nome            TEXT    NOT NULL,
    observacoes     TEXT,
    criado_por_id   INTEGER NOT NULL REFERENCES usuario(id),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

CREATE TABLE animal (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    apelido         TEXT,                  -- identificação livre dada pelo agente
    porte           TEXT    NOT NULL CHECK (porte IN ('pequeno','medio','grande')),
    condicao        TEXT    NOT NULL CHECK (condicao IN ('saudavel','emagrecido','machucado')),
    agressivo       INTEGER NOT NULL CHECK (agressivo IN (0,1)),
    vacinado        TEXT    NOT NULL DEFAULT 'nao' CHECK (vacinado  IN ('sim','nao','em_andamento')),
    castrado        TEXT    NOT NULL DEFAULT 'nao' CHECK (castrado  IN ('sim','nao','em_andamento')),
    recolhido       TEXT    NOT NULL DEFAULT 'nao' CHECK (recolhido IN ('sim','nao','em_andamento')),
    matilha_id      INTEGER REFERENCES matilha(id) ON DELETE SET NULL,
    observacoes     TEXT,
    criado_por_id   INTEGER NOT NULL REFERENCES usuario(id),
    criado_em       TEXT    NOT NULL,
    atualizado_em   TEXT    NOT NULL
);

CREATE TABLE registro (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    protocolo               TEXT    NOT NULL UNIQUE,
    tipo                    TEXT    NOT NULL CHECK (tipo IN ('avistamento','agressao')),
    origem                  TEXT    NOT NULL CHECK (origem IN ('publico','interno')),
    latitude                REAL    NOT NULL,
    longitude               REAL    NOT NULL,
    bairro_id               INTEGER REFERENCES bairro(id),
    data_hora_ocorrencia    TEXT    NOT NULL,
    porte                   TEXT    NOT NULL CHECK (porte IN ('pequeno','medio','grande')),
    agressivo               INTEGER NOT NULL CHECK (agressivo IN (0,1)),
    condicao                TEXT    NOT NULL CHECK (condicao IN ('saudavel','emagrecido','machucado')),
    em_grupo                INTEGER NOT NULL CHECK (em_grupo IN (0,1)),
    quantidade_caes         INTEGER CHECK (quantidade_caes IS NULL OR quantidade_caes BETWEEN 1 AND 50),
    referencia              TEXT    CHECK (referencia IS NULL OR length(referencia) <= 280),
    status_id               INTEGER NOT NULL REFERENCES status(id),
    animal_id               INTEGER REFERENCES animal(id) ON DELETE SET NULL,
    criado_por_id           INTEGER REFERENCES usuario(id),   -- NULL quando origem = publico
    validado_em             TEXT,
    criado_em               TEXT    NOT NULL,
    atualizado_em           TEXT    NOT NULL
);

CREATE INDEX idx_registro_ocorrencia ON registro(data_hora_ocorrencia);
CREATE INDEX idx_registro_bairro     ON registro(bairro_id);
CREATE INDEX idx_registro_status     ON registro(status_id);
CREATE INDEX idx_registro_tipo       ON registro(tipo);
CREATE INDEX idx_registro_animal     ON registro(animal_id);

CREATE TABLE registro_foto (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id     INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    numero          INTEGER NOT NULL CHECK (numero BETWEEN 1 AND 99),
    caminho         TEXT    NOT NULL UNIQUE,  -- relativo a backend/, ex.: storage/fotos/0001-01.jpg
    tamanho_bytes   INTEGER NOT NULL,
    largura         INTEGER NOT NULL,
    altura          INTEGER NOT NULL,
    criado_em       TEXT    NOT NULL,
    UNIQUE (registro_id, numero)
);

CREATE TABLE avaliacao_saude (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id         INTEGER NOT NULL UNIQUE REFERENCES registro(id) ON DELETE CASCADE,
    ja_houve_ataque     INTEGER NOT NULL CHECK (ja_houve_ataque IN (0,1)),
    vacinado            TEXT    NOT NULL CHECK (vacinado IN ('sim','nao','em_andamento')),
    castrado            TEXT    NOT NULL CHECK (castrado IN ('sim','nao','em_andamento')),
    observacoes         TEXT,
    profissional_id     INTEGER NOT NULL REFERENCES usuario(id),
    criado_em           TEXT    NOT NULL,
    atualizado_em       TEXT    NOT NULL
);

CREATE TABLE avaliacao_lesao (
    avaliacao_id    INTEGER NOT NULL REFERENCES avaliacao_saude(id) ON DELETE CASCADE,
    lesao           TEXT    NOT NULL CHECK (lesao IN ('profundo','corte','lacerado','arranhao','lambedura','perfurante')),
    PRIMARY KEY (avaliacao_id, lesao)
);

CREATE TABLE historico_status (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id         INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    status_anterior_id  INTEGER REFERENCES status(id),   -- NULL na criação
    status_novo_id      INTEGER NOT NULL REFERENCES status(id),
    usuario_id          INTEGER REFERENCES usuario(id),  -- NULL na criação pública
    observacao          TEXT,
    criado_em           TEXT    NOT NULL
);

CREATE TABLE alerta (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    registro_id     INTEGER NOT NULL REFERENCES registro(id) ON DELETE CASCADE,
    mensagem        TEXT    NOT NULL,
    criado_em       TEXT    NOT NULL
);

CREATE TABLE alerta_leitura (
    alerta_id       INTEGER NOT NULL REFERENCES alerta(id) ON DELETE CASCADE,
    usuario_id      INTEGER NOT NULL REFERENCES usuario(id) ON DELETE CASCADE,
    lido_em         TEXT    NOT NULL,
    PRIMARY KEY (alerta_id, usuario_id)
);
-- Alerta é "não lido" para um usuário quando NÃO existe linha em alerta_leitura para o par (alerta, usuário).

CREATE TABLE migracao (
    arquivo         TEXT PRIMARY KEY,
    executado_em    TEXT NOT NULL
);
```

### 5.4 Dados iniciais (`002_status_padrao.sql`)

```sql
INSERT INTO status (nome, descricao, cor, contabiliza_estatistica, chave_sistema, ordem, criado_em, atualizado_em) VALUES
('Pendente',  'Aguardando validação por agente ou profissional de saúde', '#D97706', 0, 'pendente',  1, datetime('now','localtime'), datetime('now','localtime')),
('Validado',  'Registro conferido; compõe estatísticas e relatórios',      '#059669', 1, 'validado',  2, datetime('now','localtime'), datetime('now','localtime')),
('Rejeitado', 'Registro inválido, duplicado ou fora do escopo',             '#DC2626', 0, 'rejeitado', 3, datetime('now','localtime'), datetime('now','localtime'));
```

O primeiro usuário admin é criado **apenas** por `php backend/bin/criar-admin.php` (senha digitada no terminal). Nunca colocar senha fixa em migration ou código.

---

## 6. Protocolo e armazenamento de fotos

### 6.1 Protocolo

- Formato: **número sequencial com no mínimo 4 dígitos, completado com zeros à esquerda**. Exemplos: `0001`, `0042`, `1234`, `10500`.
- Geração (`ProtocoloService`), dentro da **mesma transação** da criação do registro:
  1. `BEGIN IMMEDIATE` (bloqueia escrita concorrente no SQLite);
  2. inserir o registro com protocolo temporário único (ex.: `tmp-` + `bin2hex(random_bytes(8))`);
  3. obter o `id` gerado e calcular `protocolo = str_pad((string) $id, 4, '0', STR_PAD_LEFT)`;
  4. atualizar o registro com o protocolo definitivo;
  5. salvar as fotos (6.2), criar o histórico inicial e, se for agressão, o alerta;
  6. `COMMIT`.
- O tamanho mínimo (4) fica em constante (`ProtocoloService::DIGITOS_MINIMOS`), não espalhado pelo código.
- O protocolo é **imutável** após criado.

### 6.2 Nome e caminho das fotos

- Pasta única do projeto: **`backend/storage/fotos/`** (configurada em `config.php` como `caminho_fotos`).
- Nome do arquivo: **`{protocolo}-{numero da foto com 2 dígitos}.jpg`**
  - Exemplos: `0001-01.jpg`, `0001-02.jpg`, `0042-01.jpg`.
  - A numeração começa em `01` para cada registro e segue a ordem de envio.
  - Fotos adicionadas depois (por agente) recebem o próximo número: `MAX(numero) + 1` daquele registro.
  - Números de fotos excluídas **não são reaproveitados**.
- O banco guarda, em `registro_foto`, o **caminho relativo à pasta `backend/`** (ex.: `storage/fotos/0001-01.jpg`), o número, o tamanho e as dimensões, vinculados por `registro_id`.
- O nome do arquivo enviado pelo usuário é **descartado**; nunca usá-lo para montar caminhos.

### 6.3 Processamento das fotos (`FotoService`)

| Regra | Valor (em `config.php`) |
| --- | --- |
| Quantidade máxima por envio público | 5 |
| Quantidade máxima total por registro | 20 |
| Tamanho máximo por arquivo enviado | 8 MB |
| Tipos aceitos (verificados por `finfo`, não pela extensão) | `image/jpeg`, `image/png`, `image/webp` |
| Maior lado após redimensionar | 1920 px (mantendo proporção; não amplia imagens menores) |
| Formato final salvo | JPEG, qualidade 82 |

Passos para cada foto:

1. Conferir `UPLOAD_ERR_OK`, tamanho e MIME real (`finfo_file`).
2. Abrir com GD (`imagecreatefromjpeg/png/webp`); se falhar, rejeitar como "imagem inválida".
3. Corrigir a orientação de JPEGs pela tag EXIF `Orientation` (se `exif_read_data` estiver disponível), **antes** de descartar os metadados.
4. Redimensionar se necessário e salvar com `imagejpeg` → isso **remove todos os metadados EXIF** (RN04).
5. Gravar primeiro com nome temporário na mesma pasta e depois `rename()` para o nome final (escrita atômica).
6. Inserir a linha em `registro_foto`.

Falhas:

- Se qualquer etapa falhar, a transação é desfeita (`ROLLBACK`) e **os arquivos já gravados naquela requisição são apagados**. Não pode sobrar arquivo sem registro nem registro apontando para arquivo inexistente.
- Ao excluir uma foto: apagar a linha e o arquivo. Ao excluir um registro: apagar todos os arquivos das suas fotos.

### 6.4 Acesso às fotos

- As fotos **não** são servidas diretamente pelo servidor web.
- São entregues por `GET /api/fotos/{id}`, que exige usuário autenticado, lê o caminho no banco, confere que o arquivo está dentro de `caminho_fotos` (`realpath`) e responde com `Content-Type: image/jpeg`.
- O cidadão não visualiza fotos de nenhum registro, nem das próprias, após o envio.

---

## 7. API

### 7.1 Convenções

- Prefixo: `/api`. Corpo e resposta em JSON (`Content-Type: application/json; charset=utf-8`), exceto upload (`multipart/form-data`), foto (`image/jpeg`) e CSV (`text/csv`).
- Nomes de campos no JSON: snake_case, iguais às colunas do banco.
- Resposta de sucesso:
  ```json
  { "dados": { ... } }
  ```
  Listas paginadas:
  ```json
  { "dados": [ ... ], "paginacao": { "pagina": 1, "por_pagina": 20, "total": 134 } }
  ```
- Resposta de erro:
  ```json
  { "erro": { "codigo": "VALIDACAO", "mensagem": "Verifique os campos destacados.", "campos": { "porte": "Escolha o porte do animal." } } }
  ```
- Códigos HTTP: `200` ok, `201` criado, `204` sem conteúdo, `400` requisição malformada, `401` não autenticado, `403` sem permissão, `404` não encontrado, `409` conflito (ex.: excluir status em uso), `413` arquivo grande demais, `422` validação, `500` erro interno (mensagem genérica; detalhe só no log).
- Paginação: `?pagina=1&por_pagina=20` (máximo 100).
- Filtros (RN11) por query string: `data_inicio`, `data_fim` (`YYYY-MM-DD`), `bairro_id`, `tipo`, `status_id` (aceita lista separada por vírgula), `porte`.
- Rotas autenticadas que alteram dados (`POST`, `PUT`, `PATCH`, `DELETE`) exigem o cabeçalho `X-CSRF-Token`.

### 7.2 Públicas (sem sessão, sem cookie)

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/api/opcoes` | Valores e rótulos dos enums (tipo, porte, condição, lesões, situação) para montar os formulários. |
| `POST` | `/api/publico/registros` | Cria registro anônimo. `multipart/form-data` com os campos da seção 3.1 + `fotos[]`. Resposta `201`: `{ "dados": { "protocolo": "0042" } }`. |

Campos de `POST /api/publico/registros`:

| Campo | Regra |
| --- | --- |
| `tipo` | obrigatório, `avistamento` ou `agressao` |
| `latitude`, `longitude` | obrigatórios, números dentro da caixa limite do município |
| `data_hora_ocorrencia` | obrigatório, `YYYY-MM-DDTHH:MM`; não pode estar no futuro (tolerância de 5 min) nem ter mais de 1 ano |
| `porte` | obrigatório |
| `agressivo` | obrigatório, `0` ou `1` |
| `condicao` | obrigatório |
| `em_grupo` | obrigatório, `0` ou `1` |
| `quantidade_caes` | opcional, inteiro de 1 a 50; ignorado se `em_grupo = 0` |
| `referencia` | opcional, até 280 caracteres, `trim` aplicado |
| `fotos[]` | opcional, até 5 arquivos (seção 6.3) |
| `site` | campo-isca (honeypot) oculto; se vier preenchido, responder `201` com protocolo falso e **não gravar nada** |

Proteção contra envio automatizado **sem identificar o usuário**: honeypot acima + rejeitar envios em que o campo `preenchido_em_ms` (tempo gasto no formulário, enviado pelo JS) seja menor que 2000 ms. Não usar CAPTCHA de terceiros (exporia dados do cidadão).

### 7.3 Autenticação

| Método | Rota | Descrição |
| --- | --- | --- |
| `POST` | `/api/auth/login` | `{ email, senha }`. Cria a sessão e devolve `{ usuario, csrf_token }`. |
| `POST` | `/api/auth/logout` | Encerra a sessão. |
| `GET` | `/api/auth/eu` | Usuário logado + `csrf_token`; `401` se não logado. |
| `PUT` | `/api/auth/senha` | Troca a própria senha (`senha_atual`, `nova_senha`, mínimo 8 caracteres). |

### 7.4 Registros

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/registros` | todos | Lista paginada com filtros (RN11), ordenada por `data_hora_ocorrencia` desc. |
| `GET` | `/api/registros/mapa` | todos | Lista **sem paginação** e enxuta para o mapa: `id, protocolo, tipo, latitude, longitude, status_id, cor_status, contabiliza, porte, data_hora_ocorrencia`. |
| `GET` | `/api/registros/{id}` | todos | Detalhe completo: dados, bairro, status, fotos (ids), animal, avaliação de saúde, histórico de status. |
| `POST` | `/api/registros` | agente, saude, gestor, admin | Cadastro interno (origem `interno`, status inicial `validado`). Mesmos campos do público + `fotos[]`. |
| `PUT` | `/api/registros/{id}` | agente, gestor, admin | Edita dados básicos, localização e bairro (protocolo e origem não mudam). Recalcula o bairro se a localização mudar e o bairro não for informado. |
| `PATCH` | `/api/registros/{id}/status` | agente, saude, gestor, admin | `{ status_id, observacao }`. Aplica RN01 (histórico e `validado_em`). |
| `PATCH` | `/api/registros/{id}/animal` | agente, gestor, admin | `{ animal_id }` (ou `null` para desvincular). RN05. |
| `DELETE` | `/api/registros/{id}` | admin | Exclui registro e arquivos de foto. Preferir status `rejeitado` no uso normal. |

### 7.5 Fotos

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/fotos/{id}` | todos | Arquivo da foto (seção 6.4). |
| `POST` | `/api/registros/{id}/fotos` | agente, saude, gestor, admin | Acrescenta fotos ao registro (próximos números). |
| `DELETE` | `/api/fotos/{id}` | agente, gestor, admin | Remove a foto e o arquivo. |

### 7.6 Aba Saúde

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/registros/{id}/avaliacao` | todos | Avaliação do registro (ou `null`). |
| `PUT` | `/api/registros/{id}/avaliacao` | saude, gestor, admin | Cria ou substitui: `{ ja_houve_ataque, lesoes: [...], vacinado, castrado, observacoes }`. `422` se o registro não for `agressao`. Atualiza o animal vinculado (RN10). |

### 7.7 Animais e matilhas

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/animais` | todos | Lista paginada; filtros `porte`, `matilha_id`, `vacinado`, `castrado`, `recolhido`, `busca` (apelido). |
| `GET` | `/api/animais/{id}` | todos | Detalhe + registros vinculados + matilha + fotos dos registros vinculados. |
| `POST` | `/api/animais` | agente, gestor, admin | Cria animal; aceita `registro_id` opcional para criar a partir de um registro e já vinculá-lo. |
| `PUT` | `/api/animais/{id}` | agente, saude, gestor, admin | Edita (inclui vacinado, castrado, recolhido, matilha). |
| `DELETE` | `/api/animais/{id}` | gestor, admin | Exclui; registros vinculados ficam com `animal_id = NULL`. |
| `GET` | `/api/matilhas` | todos | Lista com quantidade de animais. |
| `GET` | `/api/matilhas/{id}` | todos | Detalhe + animais. |
| `POST` | `/api/matilhas` | agente, gestor, admin | `{ nome, observacoes, animal_ids: [] }`. |
| `PUT` | `/api/matilhas/{id}` | agente, gestor, admin | Edita nome, observações e a lista de animais. Animal que já está em outra matilha é **movido** (o frontend deve avisar antes). |
| `DELETE` | `/api/matilhas/{id}` | gestor, admin | Exclui; animais ficam sem matilha. |

### 7.8 Status, bairros, alertas e estatísticas

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/status` | todos | Lista (`?ativos=1` para só os ativos). |
| `POST` | `/api/status` | gestor, admin | `{ nome, descricao, cor, contabiliza_estatistica, ordem }`. |
| `PUT` | `/api/status/{id}` | gestor, admin | Edita. Nos status de sistema, `nome` e `contabiliza_estatistica` não podem mudar. |
| `DELETE` | `/api/status/{id}` | gestor, admin | `409` se for status de sistema ou estiver em uso (orientar a desativar). |
| `GET` | `/api/bairros` | todos | `id, nome` (`?geometria=1` inclui o GeoJSON para desenhar no mapa). |
| `GET` | `/api/alertas` | todos | Alertas do usuário com campo `lido` (bool); filtro `?situacao=nao_lidos|lidos|todos`; paginado. |
| `GET` | `/api/alertas/contagem` | todos | `{ nao_lidos: N }` para o selo no menu. |
| `PATCH` | `/api/alertas/{id}/lido` | todos | Marca como lido (insere em `alerta_leitura`). |
| `DELETE` | `/api/alertas/{id}/lido` | todos | Marca como não lido (remove de `alerta_leitura`). |
| `POST` | `/api/alertas/marcar-todos-lidos` | todos | Marca todos como lidos para o usuário. |
| `GET` | `/api/estatisticas` | todos | Com filtros RN11 e apenas status que contabilizam: totais por tipo, por bairro, por porte, por mês; métricas da seção 5 do PRD (registros/mês, tempo médio até validação, % validados vs. rejeitados, nº de animais e % vacinados/castrados/recolhidos). |

### 7.9 Relatórios

| Método | Rota | Perfis | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/relatorios/campos` | todos | Lista de campos disponíveis para os checkboxes, agrupados. |
| `POST` | `/api/relatorios` | todos | `{ filtros: {...}, campos: ["protocolo", ...], formato: "json" \| "csv" }`. |

Campos disponíveis (chave → rótulo), agrupados:

- **Registro:** `protocolo`, `tipo`, `origem`, `data_hora_ocorrencia`, `criado_em`, `latitude`, `longitude`, `bairro`, `porte`, `agressivo`, `condicao`, `em_grupo`, `quantidade_caes`, `referencia`, `status`, `validado_em`, `quantidade_fotos`.
- **Avaliação de saúde:** `ja_houve_ataque`, `lesoes` (lista separada por vírgula), `avaliacao_vacinado`, `avaliacao_castrado`, `avaliacao_observacoes`, `profissional`.
- **Animal vinculado:** `animal_id`, `animal_apelido`, `animal_vacinado`, `animal_castrado`, `animal_recolhido`, `matilha`.

Regras: `campos` deve ter ao menos um item e só aceita chaves da lista acima (lista branca no `RelatorioService`; **nunca** montar SQL com o texto recebido). Valores são devolvidos já com rótulos legíveis (ex.: `medio` → `Médio`, `1` → `Sim`).

### 7.10 Usuários (admin)

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/api/usuarios` | Lista. |
| `POST` | `/api/usuarios` | `{ nome, email, perfil, senha }`. |
| `PUT` | `/api/usuarios/{id}` | Edita nome, e-mail, perfil, ativo e opcionalmente redefine a senha. |

Usuários **não são excluídos**, apenas desativados (preserva autoria do histórico). O admin não pode desativar a si mesmo.

---

## 8. Frontend

### 8.1 Princípios

- HTML semântico (`header`, `main`, `nav`, `form`, `label` ligado a cada campo, `fieldset`/`legend` para grupos de opção).
- **Mobile first**: o formulário público e o cadastro em campo são usados no celular. Alvos de toque com no mínimo 44×44 px.
- CSS com variáveis em `variaveis.css`; sem frameworks CSS. Nada de cor ou espaçamento solto fora das variáveis.
- JS em módulos ES, um script por página, chamando componentes reutilizáveis.
- Toda comunicação com o backend passa por `core/api.js`.
- **Nunca** inserir dados vindos da API com `innerHTML`; usar `textContent` ou os helpers de `core/dom.js`.
- Mensagens de erro do backend são exibidas junto ao campo correspondente (`erro.campos`).
- Acessibilidade: contraste AA, foco visível, navegação por teclado, `aria-live` para mensagens de envio.

### 8.2 Área pública

**`index.html`**: logotipo/identificação do projeto (IFSC × Prefeitura), texto curto explicando o objetivo, dois botões grandes: "Avistei um cão" e "Houve uma agressão/mordida", e aviso de que o registro é anônimo.

**`registrar.html`** (meta de preenchimento < 1 minuto):

1. Localização: botão "Usar minha localização" (Geolocation API, alta precisão) e mapa para tocar/arrastar o marcador. Se o GPS falhar ou for negado, o mapa é a alternativa, com mensagem clara.
2. Data e horário: `input type="datetime-local"` preenchido com o momento atual.
3. Porte, Agressivo?, Condição aparente, Estava em grupo?: botões de opção grandes (radio estilizado).
4. Quantos cães?: aparece somente se "Estava em grupo?" = Sim.
5. Fotos: `input type="file" accept="image/*" multiple capture="environment"`, pré-visualização em miniatura, remoção individual, limite de 5.
6. Ponto de referência: `textarea` curta com contador de caracteres (280).
7. Botão "Enviar"; durante o envio, botão desativado e indicador de progresso.
8. Sucesso: tela com o **protocolo em destaque**, botão para copiar e botão "Fazer outro registro".

A área pública **não** carrega nenhum script de terceiros nem define cookies.

### 8.3 Painel

- Todas as páginas de `painel/` (exceto `login.html`) chamam `sessao.js`, que consulta `/api/auth/eu` e redireciona para o login se necessário.
- Menu lateral (ou inferior no celular) gerado por `menu-painel.js`, exibindo só os itens permitidos ao perfil e o selo com o número de alertas não lidos.
- **`inicio.html`**: lista de alertas com abas "Não lidos" e "Lidos", destaque visual para não lidos, ações "marcar como lido/não lido" e "marcar todos como lidos"; cartões-resumo (registros pendentes, agressões nos últimos 30 dias, animais cadastrados).
- **`mapa.html`**: Leaflet com alternância **Pontos** / **Calor**; filtros RN11; marcadores coloridos pela cor do status, ícone diferente por tipo (avistamento × agressão), marcador diferenciado para status que não contabiliza; pop-up com protocolo, data, tipo, status e link para o detalhe; contornos dos bairros opcionais. O mapa de calor usa apenas registros de **agressão** com status que contabiliza.
- **`registros.html`**: tabela paginada com filtros RN11, colunas protocolo, data, tipo, bairro, porte, status (badge com a cor), origem.
- **`registro.html`**: abas **Dados**, **Fotos**, **Saúde** (só para agressão; editável apenas por saude/gestor/admin) e **Histórico**; mudança de status com observação; vincular/desvincular animal (busca por apelido ou id) ou "criar animal a partir deste registro".
- **`novo-registro.html`**: mesmo formulário do público, com GPS automático ao abrir.
- **`animais.html` / `animal.html`**: lista, cadastro, edição, situação de vacinação/castração/recolhimento, matilha, registros vinculados e galeria de fotos.
- **`matilhas.html`**: lista, criação e edição com seleção de animais.
- **`relatorios.html`**: filtros RN11 + checkboxes agrupados (Registro, Saúde, Animal) com "marcar todos/desmarcar todos" por grupo; botões "Gerar na tela" (tabela com layout de impressão e botão "Imprimir / Salvar PDF") e "Baixar CSV".
- **`status.html`**: CRUD de status com cor (`input type="color"`), "conta nas estatísticas", ordem e ativo; status de sistema identificados e protegidos.
- **`usuarios.html`**: CRUD de usuários (admin).

---

## 9. Perfis e permissões

| Ação | Público | agente | saude | gestor | admin |
| --- | :-: | :-: | :-: | :-: | :-: |
| Enviar registro anônimo | ✔ | ✔ | ✔ | ✔ | ✔ |
| Ver mapa, registros, fotos, alertas, estatísticas | | ✔ | ✔ | ✔ | ✔ |
| Criar registro interno | | ✔ | ✔ | ✔ | ✔ |
| Editar dados do registro | | ✔ | | ✔ | ✔ |
| Mudar status do registro | | ✔ | ✔ | ✔ | ✔ |
| Preencher aba Saúde | | | ✔ | ✔ | ✔ |
| Cadastrar animal / matilha, vincular registros | | ✔ | | ✔ | ✔ |
| Editar situação do animal | | ✔ | ✔ | ✔ | ✔ |
| Excluir animal / matilha | | | | ✔ | ✔ |
| Gerar relatórios | | ✔ | ✔ | ✔ | ✔ |
| Cadastro de status | | | | ✔ | ✔ |
| Excluir registro | | | | | ✔ |
| Gerenciar usuários | | | | | ✔ |

As permissões são verificadas **no backend** (`PerfilMiddleware` declarado em `routes/api.php`). O frontend só esconde botões por conveniência; nunca é a barreira de segurança.

---

## 10. Segurança e privacidade

- **SQL:** sempre prepared statements do PDO com parâmetros. Proibido concatenar entrada do usuário em SQL. Ordenação e colunas dinâmicas apenas por lista branca.
- **Senhas:** `password_hash(..., PASSWORD_DEFAULT)` e `password_verify`. Mínimo 8 caracteres.
- **Sessão (somente usuários autenticados):** cookie `HttpOnly`, `SameSite=Strict`, `Secure` em produção; `session_regenerate_id(true)` no login; expiração por inatividade de 8 horas (configurável).
- **CSRF:** token por sessão (`bin2hex(random_bytes(32))`), enviado pelo `api.js` no cabeçalho `X-CSRF-Token`, comparado com `hash_equals`.
- **Login:** mensagem genérica "E-mail ou senha inválidos"; atraso de 1 segundo em tentativa falha.
- **XSS:** frontend usa `textContent`; backend responde só JSON com `JSON_UNESCAPED_UNICODE`.
- **Uploads:** seção 6 (MIME real, reencode, nome gerado pelo sistema, pasta fora da web).
- **Arquivos sensíveis:** `vigiraiva.sqlite`, `storage/` e `config/` fora do document root. Incluir `.htaccess` com `Require all denied` em `backend/` como proteção extra para Apache.
- **Erros:** em produção, `display_errors = Off`; exceções não tratadas viram `500` com mensagem genérica e são gravadas em `storage/logs/erros.log` (sem corpo de requisição pública, sem IP).
- **Anonimato (RN04):** rotas públicas não chamam `session_start()`; nenhum dado de origem é gravado; EXIF removido.
- **Cabeçalhos:** `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY`, Content-Security-Policy restrita a `'self'` + servidor de tiles do OpenStreetMap.
- Observação para o README: o carregamento de tiles do OpenStreetMap envia o IP do navegador ao servidor de tiles. Isso não é armazenado pelo sistema, mas deve ser mencionado na política de privacidade da página.

---

## 11. Padrões de código, clean code e documentação

### 11.1 Idioma e nomes

- **Domínio em português** (classes, métodos, variáveis, tabelas, rotas, rótulos): `Registro`, `criarRegistro()`, `$dataHoraOcorrencia`, `/api/registros`.
- Termos técnicos consagrados podem ficar em inglês como sufixo/prefixo: `Controller`, `Service`, `Repository`, `Middleware`.
- PHP: classes `PascalCase`, métodos e variáveis `camelCase`, constantes `MAIUSCULAS_COM_UNDERSCORE`.
- JS: funções e variáveis `camelCase`, arquivos `kebab-case.js`.
- CSS: classes `kebab-case`, padrão BEM simplificado (`cartao`, `cartao__titulo`, `cartao--destaque`).
- Nomes descritivos; proibido abreviações obscuras (`$r`, `$tmp2`, `dados1`).

### 11.2 Regras de clean code

- Todo arquivo PHP começa com `declare(strict_types=1);`. Tipar parâmetros, retornos e propriedades.
- Seguir PSR-12 (formatação) e PSR-4 (autoload).
- **Responsabilidade única:** Controller = HTTP; Service = regra de negócio; Repository = SQL; Model = dados. Nada de SQL em Controller, nada de `$_POST` em Service, nada de HTML no PHP.
- Funções curtas (referência: até ~30 linhas) e com um único propósito; preferir retorno antecipado a `if` aninhado.
- Sem números ou textos mágicos: limites em `config.php`, valores de domínio nos `Enums`, mensagens repetidas em constantes.
- Injeção de dependências pelo construtor (Controllers recebem Services; Services recebem Repositories). Uma função simples de montagem (`container`) no `bootstrap.php` é suficiente, sem biblioteca.
- Erros por exceções específicas (`ValidacaoException`, `NaoEncontradoException`...), convertidas em resposta HTTP em um único lugar (front controller).
- Operações que alteram mais de uma tabela ou arquivo usam transação.
- Sem código comentado, sem `var_dump`/`console.log` esquecidos, sem duplicação: lógica repetida vai para função ou componente.
- JS: `const` por padrão, `let` só quando necessário, nunca `var`; `async/await` com `try/catch`; sem variáveis globais (tudo em módulos).

### 11.3 Documentação do código

- **PHP:** PHPDoc em **toda classe** (o que ela representa e sua responsabilidade) e em **todo método público** (descrição, `@param`, `@return`, `@throws`). Métodos privados documentados quando o nome não basta.
- **JS:** JSDoc em todo módulo (comentário de topo) e em toda função exportada (`@param`, `@returns`).
- **SQL:** comentário no topo de cada migration descrevendo o que ela cria; comentários em colunas não óbvias.
- **CSS:** comentário de seção agrupando blocos (`/* === Formulário público === */`).
- Comentários explicam **por quê**, não o quê. Toda regra de negócio implementada leva a referência ao código RN no PHPDoc (ex.: `Aplica RN03: cria alerta para toda agressão registrada.`).
- **`README.md`** na raiz com: requisitos, instalação, `php backend/bin/migrar.php`, `php backend/bin/importar-bairros.php`, `php backend/bin/criar-admin.php`, como rodar em desenvolvimento, configuração Apache/Nginx, backup (copiar `vigiraiva.sqlite` + `storage/fotos/` juntos) e observações de privacidade.

Exemplo de padrão esperado:

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AlertaRepository;
use App\Models\Registro;

/**
 * Regras de negócio dos alertas exibidos no painel da vigilância.
 */
final class AlertaService
{
    public function __construct(private readonly AlertaRepository $alertaRepository)
    {
    }

    /**
     * Cria o alerta de uma nova agressão.
     *
     * Aplica RN03: todo registro do tipo agressão gera um alerta,
     * independentemente da origem e antes de qualquer validação.
     *
     * @param Registro    $registro   Registro recém-criado.
     * @param string|null $nomeBairro Nome do bairro identificado, ou null.
     * @return int Id do alerta criado.
     */
    public function criarAlertaDeAgressao(Registro $registro, ?string $nomeBairro): int
    {
        $mensagem = sprintf(
            'Nova agressão/mordida registrada - protocolo %s - %s',
            $registro->protocolo,
            $nomeBairro ?? 'bairro não identificado'
        );

        return $this->alertaRepository->inserir($registro->id, $mensagem);
    }
}
```

```js
/**
 * Cliente HTTP da API do Vigiraiva.
 * Centraliza base URL, envio do token CSRF e tratamento de erros.
 * @module core/api
 */

/**
 * Envia uma requisição para a API e devolve o campo `dados` da resposta.
 * @param {string} caminho - Caminho a partir de /api (ex.: "/registros").
 * @param {RequestInit} [opcoes] - Opções do fetch.
 * @returns {Promise<any>} Conteúdo de `dados`.
 * @throws {ErroApi} Quando a API responde com erro.
 */
export async function requisitar(caminho, opcoes = {}) { /* ... */ }
```

---

## 12. Ordem de implementação

Implementar e testar manualmente cada fase antes de seguir para a próxima.

1. **Fundação:** estrutura de pastas, `router.php`, `bootstrap.php`, `Autoloader`, `Router`, `Request`, `Response`, `Database`, tratamento global de erros, `bin/migrar.php`, migrations 001 e 002.
2. **Registro público:** enums, `GET /api/opcoes`, `GeoService` + `bin/importar-bairros.php`, `ProtocoloService`, `FotoService`, `RegistroService`, `POST /api/publico/registros`, `AlertaService` (criação), páginas `index.html` e `registrar.html`.
3. **Autenticação:** `bin/criar-admin.php`, login/logout/eu, sessão, CSRF, middlewares, `login.html`, `sessao.js`, `menu-painel.js`.
4. **Painel de registros:** listagem com filtros, detalhe, fotos protegidas, mudança de status com histórico, cadastro interno, `registros.html`, `registro.html`, `novo-registro.html`.
5. **Alertas e início:** endpoints de alertas lidos/não lidos, `inicio.html`.
6. **Mapa:** `/api/registros/mapa`, `/api/bairros`, `mapa.html` com pontos e calor.
7. **Aba Saúde:** avaliação e lesões, sincronização com animal.
8. **Animais e matilhas:** CRUD, vínculo de registros, telas.
9. **Status e usuários:** CRUD de status com proteções, CRUD de usuários.
10. **Estatísticas e relatórios:** `EstatisticaService`, `RelatorioService`, `relatorios.html`, CSV e impressão.
11. **Acabamento:** cabeçalhos de segurança, revisão de acessibilidade e responsividade, README completo.

---

## 13. Critérios de aceite

- [ ] Um cidadão, sem login, envia um registro com 3 fotos pelo celular e recebe um protocolo (ex.: `0007`).
- [ ] As fotos ficam em `backend/storage/fotos/` como `0007-01.jpg`, `0007-02.jpg`, `0007-03.jpg`, e `registro_foto` tem os três caminhos vinculados ao registro `0007`.
- [ ] As fotos salvas não têm metadados EXIF e têm no máximo 1920 px no maior lado.
- [ ] A requisição pública não gera cookie, e nenhuma tabela guarda IP ou user-agent.
- [ ] Um envio com uma foto inválida não grava o registro nem deixa arquivos órfãos.
- [ ] O registro público entra como `Pendente`, aparece no mapa com marcador diferenciado e **não** entra em estatísticas nem relatórios até ser validado.
- [ ] Toda agressão registrada (pública ou interna) gera um alerta que aparece como **não lido** na tela inicial de todos os usuários; marcar como lido afeta só o usuário que marcou.
- [ ] O bairro é identificado automaticamente pelas coordenadas; ponto fora de qualquer bairro mostra "Bairro não identificado".
- [ ] O gestor cria um status novo; não consegue excluir um status de sistema nem um status em uso.
- [ ] Mudanças de status ficam no histórico; `validado_em` é preenchido só na primeira validação.
- [ ] O profissional de saúde marca várias lesões em uma agressão; a aba Saúde não aparece em avistamentos; um agente não consegue salvar a aba Saúde (`403`).
- [ ] O agente vincula três registros ao mesmo animal e agrupa dois animais em uma matilha.
- [ ] Os filtros período, bairro, tipo, status e porte funcionam no mapa, na lista, nas estatísticas e nos relatórios.
- [ ] O relatório é gerado só quando solicitado, contém apenas os campos marcados e exporta CSV que abre corretamente no Excel.
- [ ] Toda classe e todo método público do PHP têm PHPDoc; toda função exportada do JS tem JSDoc.
- [ ] Nenhuma consulta SQL concatena entrada do usuário; nenhum dado da API é inserido com `innerHTML`.

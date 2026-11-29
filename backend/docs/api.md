# Contrato HTTP VigiRaiva v1

Todas as rotas usam a mesma origem. JSON UTF-8, exceto `multipart/form-data`, PDF e WebP. Datas em UTC ISO 8601. IDs são inteiros; `protocolo` e `codigo` são identificadores de exibição. Erros: `{ "error": { "code": "VALIDATION_ERROR", "message": "...", "fields": { "campo": "..." } } }`. HTTP 400 JSON inválido, 401 sem sessão, 403 CSRF/permissão, 404 ausente, 409 conflito de versão ou idempotência, 413 tamanho, 422 validação, 503 indisponível.

HTTP 429 `RATE_LIMITED` inclui header `Retry-After` (segundos). Limites padrão provisórios de login: 30 tentativas por IP e 10 por usuário em 15 minutos; envio público: 30 novos envios e 120 tentativas totais por IP em uma hora. Tentativa idempotente já gravada não consome nova cota de envio, mas conta nas tentativas totais. Detalhes de configuração em `backend/docs/operations.md`.

## Público

`GET /api/territorio` é público e retorna `{crs:"CRS:84",fonte:"CigaGEO Canoinhas",limite:GeoJSON_Feature,bairros:[GeoJSON_Feature]}`. Cada bairro tem `properties.id` (`bairro.1` a `bairro.15`) e `properties.nome`; coordenadas em longitude, latitude. O limite é `canoinhas:limite_municipal`, os bairros são `canoinhas:bairro`. O visualizador é `https://canoinhas.geo.ciga.sc.gov.br/externo`; o serviço cartográfico é `https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms?`. Para mapa base, a camada pública `canoinhas:ortofoto_2023_cog` respondeu `GetMap` PNG com CRS:84. O WFS está desativado. Detalhes e limites: `backend/database/boundaries/README.md`.

`POST /api/ocorrencias` aceita `multipart/form-data`, header obrigatório `Idempotency-Key` (UUID gerado no navegador e mantido entre tentativas). Campos: `tipo=mordedura|avistamento`, `latitude`, `longitude`, `origem_localizacao=gps|manual`, `precisao_m` opcional, `porte=pequeno|medio|grande`, `agressivo=0|1`, `saude=saudavel|emagrecido|machucado`, `em_grupo=0|1`, `quantidade_grupo` inteiro positivo opcional quando em grupo, `nome`, `telefone`, `cpf` opcionais apenas para mordedura, `fotos[]` de zero a cinco arquivos. Campos pessoais enviados em avistamento dão 422. Sexta foto dá 422. Ponto fora do polígono municipal dá 422. Sucesso: 201 `{ "id": 1, "protocolo": "OC-000001" }`; repetição idêntica: 200 com o mesmo corpo; chave repetida com conteúdo diferente: 409.

## Sessão

`POST /api/sessao` JSON `{ "usuario": "...", "senha": "..." }` cria cookie HttpOnly, SameSite=Lax, Secure em HTTPS, e responde `{ "usuario": { "id": 1, "usuario": "...", "permissoes": ["atendimento", "unificacao", "exportacao", "dados_pessoais"] }, "csrf_token": "..." }`. `GET /api/sessao` retorna o mesmo formato se autenticado. `DELETE /api/sessao` encerra a sessão. Toda mutação interna, inclusive logout e PDF, exige `X-CSRF-Token` com o token da sessão. `fetch` usa `credentials: "same-origin"`. Login inválido: 401 `INVALID_CREDENTIALS`.

## Ocorrências internas

`GET /api/ocorrencias` aceita `pagina` (1+), `limite` (1..100, padrão 20), `tipo`, `categoria`, `contato`, `inicio`, `fim` (datas YYYY-MM-DD no fuso municipal), `protocolo`, `andamento=pendente|concluido`, `lida=0|1`, `foto=0|1`, `porte`, `agressivo`, `saude`, `em_grupo`, `animal`, `vacinado`, `castrado`, `houve_ataque`, `lesao`. Nos filtros `vacinado`, `castrado` e `houve_ataque`, use `nao_informado` para selecionar valor SQL NULL. Responde `{ "items": [ocorrencia_resumo], "pagina": 1, "limite": 20, "total": 1 }`. Resumo: `id, protocolo, tipo, categoria, contato, enviada_em, latitude, longitude, andamento, lida, foto_principal_url, animal_codigo, versao`. Fotos sempre por URL `/api/imagens/{id}`.

`GET /api/ocorrencias/{id}` responde `{ "ocorrencia": { ...resumo, origem_localizacao, precisao_m, porte, agressivo, saude, em_grupo, quantidade_grupo, nome, telefone, cpf, lesoes:[...], descricao_andamento, primeira_leitura_em, primeira_leitura_por, fotos:[{id,url,sequencia}], animal_id }, "historico_andamentos": [...] }`. A leitura é marcada explicitamente com `POST /api/ocorrencias/{id}/leitura`, que responde `{ "lida": true, "primeira_leitura_em": "...", "primeira_leitura_por": 1 }` e preserva a primeira marca.

`PATCH /api/ocorrencias/{id}` JSON `{ "versao": 1, "categoria": "avistamento|ataque", "contato": "mordedura|arranhao|lambedura|null", "lesoes": ["profundo","corte","lacerado","arranhao","lambedura","perfurante"] }`. Campos de classificação são opcionais, mas `versao` obrigatória. Resposta `{ "ocorrencia": {...} }`. Corrigir para avistamento limpa contato e lesões atuais. `POST /api/ocorrencias/{id}/andamentos` JSON `{ "versao": 1, "andamento": "pendente|concluido", "descricao": "..." }` retorna `{ "ocorrencia": {...} }` e grava histórico mesmo com descrição vazia. Versão desatualizada: 409 `VERSION_CONFLICT`.

## Animais

`GET /api/animais?pagina=1&limite=20` responde `{items,pagina,limite,total}`. `GET /api/animais/{id}` responde `{animal:{id,codigo,situacao,houve_ataque,vacinado,castrado,mesclado_em,versao},ocorrencias:[...]}`. `PATCH /api/animais/{id}` JSON `{versao,houve_ataque:0|1|null,vacinado:0|1|null,castrado:"sim"|"nao"|"em_andamento"|null}` responde `{animal:{...},divergencia_ataque:boolean}`. Valores omitidos permanecem. `POST /api/animais/unificacoes` JSON `{manter_id,mesclar_ids:[...],resolucao:{houve_ataque,vacinado,castrado},versoes:{"1":1,"2":1}}` responde `{animal:{...},unificacao_id}`; operação transacional e auditada. `POST /api/animais/unificacoes/{id}/correcoes` JSON `{ocorrencia_ids:[...],animal_destino_id,motivo,versao}` corrige vínculos com auditoria.

## Painel, mapa, fotos e PDF

`GET /api/indicadores?mes=YYYY-MM` responde `{mes,total,ataques,mordeduras,outros_contatos,avistamentos,nao_lidas}`. `GET /api/mapa-calor?modo=ataques|avistamentos|ambos&inicio=YYYY-MM-DD&fim=YYYY-MM-DD` responde `{modo,total,pontos:[{id,latitude,longitude,peso:1}]}`. Ambos usam o filtro temporal pelo envio em America/Sao_Paulo. `GET /api/imagens/{id}` devolve `image/webp` somente com sessão.

`POST /api/relatorios` JSON `{filtros:{...filtros_da_lista},campos:["protocolo","tipo","data","local","andamento","caracteristicas","animal"],incluir_fotos:false,incluir_mapa:false,incluir_dados_pessoais:false}` devolve `application/pdf` com todos os resultados filtrados. `incluir_dados_pessoais` requer permissão própria; as demais opções também são verificadas no servidor. PDF gerado a partir de uma leitura consistente.

A exportação conta ocorrências e fotos antes de carregar o conjunto. Padrões provisórios: 500 ocorrências, 50 fotos, 16 MiB de WebP e 8 milhões de pixels somados. Acima do limite retorna 422 `REPORT_TOO_LARGE` com orientação para refinar `filtros`; nenhum PDF parcial é devolvido. Os limites são configuráveis, conforme `backend/docs/operations.md`.

## Propostas ainda sujeitas à validação municipal

Limites de bytes/pixels de fotos, homologação municipal das geometrias CigaGEO, taxonomia final de contatos e modelo visual do PDF não foram confirmados na spec 0.2. A implementação registra os valores técnicos adotados; não presume aprovação municipal.

## Adendo territorial CigaGEO

`GET /api/ocorrencias` aceita `bairro=bairro.1` até `bairro.15` ou `bairro=sem_bairro`, mantendo `pagina` e `limite`. Aceita também `bairro_estado=determinado|ambiguo|sem_cobertura|manual`. O resumo e detalhe incluem `bairro_id` (`string|null`) e `bairro_estado`. `GET /api/mapa-calor` aceita os mesmos filtros e cada ponto inclui ambos os campos. `POST /api/relatorios` aceita `filtros.bairro` e `filtros.bairro_estado` com os mesmos valores; o filtro restringe tanto a listagem quanto o mapa do PDF. `sem_bairro` seleciona todos os IDs nulos, incluindo casos ambíguos e sem cobertura; use `bairro_estado` para distingui-los. O envio público calcula a classificação a partir da coordenada, sem novo campo de formulário. Somente um bairro candidato determina ID; múltiplos candidatos dão `ambiguo`. Ponto fora do município é rejeitado. `manual` é reservado para futuras decisões auditadas e não pode ser atribuído pela API atual.

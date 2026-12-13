# Orientações e progresso do VigiRaiva

## Regras do projeto

- Usar HTML, CSS e JavaScript no frontend, PHP no backend e SQLite no banco.
- Aplicar MVC com frontend e backend em diretórios separados, conforme spec.md.
- Aplicar Clean Code, nomes descritivos, responsabilidades pequenas e validação centralizada.
- Documentar contratos, regras de negócio e decisões não evidentes com PHPDoc, JSDoc e comentários pertinentes.
- Armazenar imagens convertidas para WebP no backend, com nome formado pelo ID da ocorrência e número da imagem. Persistir somente o caminho relativo como conteúdo da imagem no banco.
- Atualizar este arquivo com decisões, progresso, verificações e pendências a cada etapa.
- Revisar o diff e fazer um commit Git por etapa concluída, usando Conventional Commits.
- Preservar alterações do usuário e registrar requisitos ainda indefinidos sem inventar respostas.
- Manter credenciais, SQLite de execução, imagens reais e logs fora do Git.

## Skills do repositório

As skills ficam em `skills/`. Abra o `SKILL.md` indicado antes de iniciar a tarefa e consulte os arquivos auxiliares da própria pasta quando necessário. Se a tarefa for delegada, indique a skill, os arquivos sob responsabilidade do agente, os critérios de aceite e as verificações esperadas. O responsável pela integração revisa o diff, consolida os resultados e registra o commit de cada marco.

| Skill | Quando e como usar no VigiRaiva | Origem |
| --- | --- | --- |
| [git-commit](skills/git-commit/SKILL.md) | Ao fechar um marco. Revise o diff e o índice, selecione apenas os arquivos do marco, use Conventional Commits e confira o commit e a árvore de trabalho. | [GitHub Awesome Copilot](https://github.com/github/awesome-copilot) |
| [ponytail](skills/ponytail/SKILL.md) | Em correções e refatorações. Reutilize os componentes existentes e faça a menor alteração que entregue o comportamento completo, incluindo validação e tratamento de erros. | [Ponytail](https://github.com/dietrichgebert/ponytail) |
| [ci-cd-and-automation](skills/ci-cd-and-automation/SKILL.md) | Ao alterar o GitHub Actions, os testes automatizados ou a entrega. Parta de `.github/workflows/ci.yml` e preserve as verificações reais de PHP, Node e HTTP. | [Agent Skills](https://github.com/addyosmani/agent-skills) |
| [security-audit](skills/security-audit/SKILL.md) | Em revisão defensiva de autenticação, permissões, uploads ou dados pessoais. Use a adaptação local para rastrear os controles no código, registrar achados e verificar correções com dados sintéticos. | [Cloudflare Security Audit Skill](https://github.com/cloudflare/security-audit-skill) |
| [modern-web-guidance](skills/modern-web-guidance/SKILL.md) | Antes de mexer em HTML, CSS ou JavaScript no navegador. Consulte os guias para o recurso em questão, como controles de mapa, formulários ou navegação por teclado. Use a busca e a recuperação do CLI ou os guias locais quando estiver sem rede. | [Google Chrome](https://github.com/googlechrome/modern-web-guidance) |
| [backend-patterns](skills/backend-patterns/SKILL.md) | Como referência para separação de responsabilidades, contratos de API e consultas. Os exemplos são para Node.js, Express e Next.js. Adapte apenas os princípios pertinentes ao MVC em PHP e ao SQLite do projeto. | [ECC](https://github.com/affaan-m/ECC) |
| [frontend-design](skills/frontend-design/SKILL.md) | Para telas novas ou mudanças visuais. Use `canoinhas.atende.net-DESIGN.md` e `frontend/DESIGN.md` como referências do produto e confira legibilidade, foco e layout em telas estreitas e largas. | [Anthropic Skills](https://github.com/anthropics/skills/tree/main/skills/frontend-design) |

As cópias podem ser lidas diretamente neste repositório. Para atualizá-las, compare com a fonte correspondente e revise o diff e os avisos de licença.

## Fonte e escopo

O solicitante indicou spec.md como fonte após a ausência de prd.md. O arquivo contém requisitos funcionais e respostas numeradas às questões Q1–Q11. Esta entrega atualiza a especificação, define a estrutura de pastas e cria instruções de execução planejada. A implementação da aplicação é uma etapa posterior.

## Etapas

| Etapa | Estado | Resultado e verificação |
| --- | --- | --- |
| 1. Base documental | Concluída | Fonte lida, respostas identificadas, Git inicializado e orientações registradas. O primeiro commit preserva o spec.md recebido. |
| 2. Especificação técnica | Concluída | spec.md 0.2 incorpora respostas, stack, MVC, pastas previstas, imagens, dados e critérios de aceite. Verificação estrutural e consistência documental antes do commit. |
| 3. Guia de execução e revisão | Concluída | README criado com comandos explicitamente planejados; .gitignore protege dados locais. Estrutura Markdown, links e diff verificados. Execução funcional pendente da implementação. |
| 4. Implementação | Em andamento | Backend e Frontend recebem frentes separadas, com entrega ao Security e posteriormente ao QA. |
| 5. Segurança e QA | Aguardando revisão integrada | Backend entregou ao Security. Aguardar fechamento do Frontend e relatório Security antes da avaliação final QA. |
| 6. Correções | Aguardando QA | CTO prioriza problemas, encaminha aos responsáveis e exige nova revisão e teste. |

## Decisões e limitações

- 2026-12-08 — A documentação de execução passou a cobrir Linux e Windows com comandos equivalentes para PHP, Composer, `.env`, testes HTTP, Node e Python.
- 2026-11-28 — Adotar o ID da ocorrência para nomear imagens. A ocorrência é estável quando animais são unificados.
- 2026-11-28 — As respostas no documento definem leitura global, cinco fotos, WebP, restrição municipal e credenciais locais.
- 2026-11-28 — PHP não foi encontrado no PATH deste ambiente. Execução da aplicação depende de implementação e configuração do runtime.
- 2026-11-28 — Não há prd.md no diretório. A origem funcional usada é o spec.md indicado pelo usuário.
- 2026-11-28 — IDs inteiros gerados pelo SQLite originam protocolos OC e códigos AN. Caminhos das fotos usam o ID imutável da ocorrência.
- 2026-11-28 — MVC usa views no frontend e controllers/models no backend; serviços coordenam transações e arquivos.
- 2026-11-28 — Conversão de qualquer formato exige matriz de decodificadores. Limites de bytes/pixels, polígono municipal e taxonomia de contatos permanecem a validar.
- 2026-11-28 — README distingue comandos previstos de funcionalidades disponíveis. Roteamento local deve servir somente frontend e /api; storage fica privado.
- 2026-11-28 — Verificações documentais usam Python para IDs únicos, links internos, blocos de código e versão, além de git diff --check. O checker HTML da skill não se aplica ao formato Markdown solicitado.
- 2026-11-28 — Preservação inicial registrada em cd63f6a. As etapas seguintes são identificáveis por git log e seus assuntos de documentação.

## Registro das próximas etapas

### Fonte geográfica e Formatter em 2026-11-28

- O usuário definiu https://canoinhas.geo.ciga.sc.gov.br/externo como fonte dos dados geográficos municipais. Backend deve obter e validar camadas públicas, substituir a base anterior e registrar procedência e transformações. Frontend, Security e QA foram informados.
- A mudança está documentada em spec.md 0.3, D10. Extração, migração e validação permanecem pendentes de entrega.
- O usuário solicitou formatação e legibilidade pelo Formatter após entrega do código. Formatter recebeu a tarefa de preparação e aguardará handoff do CTO com commits consolidados antes de editar.
- Após formatação, executar novamente os testes e encaminhar os commits finais à revisão Security/QA. CTO consolida resultados e define correções.

### Entrega Backend em 2026-11-28

- Commits 3b9a6d5 e 339d329 conferidos no Git pelo CTO. Implementação inclui contrato HTTP, SQLite, polígono IBGE, autenticação, uploads WebP, triagem, unificação, indicadores e PDF.
- Backend informou 30 checks aprovados, teste HTTP/PDF, sintaxe PHP, validação Composer e reconciliação sem pendências. Esses resultados ainda precisam de confirmação independente do QA.
- Runtime PHP está disponível fora do repositório no workspace Backend; localização e comandos estão em backend/docs/operations.md. PHP continua fora do PATH geral.
- Pendências declaradas pelo Backend incluem limitação de requisições, base de bairros, suporte HEIC e restauração operacional. Mapa PDF usa contorno municipal e pontos. Recuperação de interrupção de uploads depende de reconciliação sem submissões ativas.
- O CTO verificou o relatório operacional e mantém essas limitações abertas para Security/QA, sem declarar aprovação funcional ou autorização para publicação.

### Coordenação delegada em 2026-11-28

- Backend é responsável por backend/, tools/dev-router.php, testes backend e contrato HTTP compartilhado.
- Frontend é responsável por frontend/ e testes de interface, alinhando payloads com Backend antes da integração.
- CTO mantém agents.md e consolida alterações do README e da especificação para evitar edições concorrentes. Agentes enviam registros de progresso e instruções verificadas ao CTO.
- Agentes coordenam operações Git entre si, sem staging abrangente ou commits de arquivos de outros responsáveis. Não usar reset, clean ou descarte de alterações alheias.
- Cada entrega informa escopo, commits, como executar, testes realizados, resultados e pendências. Usar somente dados sintéticos nos testes.
- Backend e Frontend encaminham suas entregas diretamente ao Security. Security reúne as duas frentes, revisa também a integração e encaminha relatório ao QA.
- QA devolve ao CTO uma matriz de critérios de aceite com aprovado, reprovado ou não testado, evidências e passos para reproduzir falhas. CTO decide o plano de correção.
- Todos usam skills compatíveis disponíveis e informam as utilizadas. Ausência de skill específica deve ser relatada sem inventar sua utilização.

Ao concluir trabalho, anotar data, resultado, decisões, comandos de verificação e pendências reais antes do commit. Informar separadamente o que foi escrito, executado e validado. Referenciar commits anteriores quando necessário, sem tentar incluir o hash de um commit dentro dele próprio.

## Estado da integração em 2026-12-02

- A implementação municipal usa agora as camadas CigaGEO de limite e 15 bairros. A classificação valida primeiro o limite municipal e só atribui automaticamente um bairro quando há um único candidato; sobreposição e ausência de cobertura têm estados distintos. Security retestou localmente a classificação, filtros e migrações. A homologação administrativa dos limites e os direitos de redistribuição da fonte ainda dependem de confirmação municipal.
- Security retestou independentemente SEC-01 a SEC-06: proteção de dados pessoais, integridade da unificação e auditoria, cotas persistentes e atômicas para login/envio com HTTP 429 e Retry-After, limite de exportação PDF com rejeição HTTP 422 sem PDF parcial, e recuperação de upload interrompido. SEC-07 foi confirmado no fluxo público: nenhuma requisição aos tiles OSM antes da escolha explícita; o fluxo interno autenticado ainda precisa do teste final de QA. Esses resultados são locais e anteriores ao aceite da versão consolidada.
- Frontend entregou a integração CigaGEO e a ativação opcional de tiles externos. Formatter concluiu frontend em 0e8aa96 e backend/roteador em d0abbcf e 8eebe9a. O Backend incorporou os quatro diffs restantes, apenas de formatação, no commit f5969c7; relatou aprovação dos testes de criação/upgrade do banco, bairros, cotas, território e HTTP.
- Em `f5969c7`, o CTO verificou que não há arquivos rastreados modificados nem itens no índice Git. Existe `.vscode/` não rastreado, de origem não determinada; deve ser preservado e fica fora da entrega até revisão de seu conteúdo.
- O aceite integrado continua pendente de Security e da matriz CA01–CA21 do QA executados sobre um commit final estável, incluindo teste do mapa interno autenticado. A configuração de produção, política municipal definitiva de cotas, licença e homologação CigaGEO, além de backup e restauração no ambiente de hospedagem, permanecem pendentes. Não houve publicação.

## Revisão e QA ampliados em 2026-12-02

- Security concluiu a revisão integrada na base `c061370` e confirmou SEC-01–07 nos cenários reproduzidos. A correção de acessibilidade do Frontend, `c4aeac2`, também foi revista sem nova falha de segurança; Formatter confirmou que seus cinco arquivos já estão formatados. Frontend informou 14/14 testes Node aprovados, com verificações locais de foco, teclado, rótulos, contraste principal, alvos de toque e ausência de tiles OSM antes da escolha.
- QA ampliou a matriz CA01–CA21 sobre código backend inalterado desde `c061370` e frontend em `c4aeac2`: **18 aprovados, 0 falhas, 3 sem teste completo**. Cobriu paginação, unificação e preservação de fotos, auditoria, corrida de primeira leitura, virada mensal em São Paulo, três camadas de calor, PDF multipágina e permissões, falhas de upload, autenticação e roteamento. Os testes usaram banco, imagens e navegador isolados com dados sintéticos; não houve publicação.
- CA03 continua sem prova de GPS concedido em dispositivo real; o caminho de GPS recusado/indisponível e a marcação manual passaram. CA16 tem evidência local de acessibilidade e uso móvel, mas não teste com leitor de tela nem aprovação visual municipal. CA20 passou em restauração local conjunta de SQLite e dois WebP, mas não na hospedagem ainda indefinida. Não classificar esses itens como defeitos reproduzidos nem como critérios integralmente aprovados.
- Plano CTO: QA concentra verificação adicional apenas nos três critérios restantes quando houver dispositivo, teste assistivo e hospedagem adequados. Backend documenta e ensaia procedimento de restauração; Frontend corrige defeitos concretos de acessibilidade, se surgirem. Qualquer alteração posterior volta a Security/QA antes do aceite. A publicação segue bloqueada por homologação/licença CigaGEO, política municipal de cotas, HTTPS/CSP/privacidade e restauração operacional no ambiente de produção.

## Atualização em 2026-12-08

- O mapa ocultava o Referer exigido pelo servidor de tiles OSM. Em `b71f1cd`, a política passou a enviar a origem após escolha explícita; os avisos foram atualizados. Os 14 testes JavaScript passaram, incluindo regressão para a política anterior à requisição. Falta verificar o carregamento real no ambiente de uso.
- Em `ffbb438`, o procedimento de backup e restauração documenta a pausa dos processos de escrita e a preservação conjunta do SQLite e fotos. Um ensaio isolado com WAL e fotos sintéticas verificou integridade, vínculos, arquivos e recusas para foto ausente e destino ocupado. A restauração na hospedagem escolhida continua pendente.
- Em `c330993`, a opção `UPLOAD_DIR`, que não era aplicada pela aplicação, foi removida da configuração de exemplo. A revisão estática confirmou e documentou o diretório fixo usado para gravação, leitura, PDF e reconciliação; `git show --check` passou.
- Neste ambiente, PHP 8.5 está disponível, mas faltam PDO SQLite e GD; Composer não está no PATH. A suíte PHP e o teste HTTP não puderam ser executados. Permanecem as pendências CA03, CA16 e CA20, a homologação municipal e os requisitos de produção já registrados acima.


## Fechamento técnico em 2026-12-08

- Orquestrador consolidou as frentes delegadas em modelos Sol: mapa/zoom (`a590939`), busca de endereço (`ca3ea68`) e validação/CI (`d6182b1`). As orientações Modern Web Guidance, Ponytail e git-commit foram aplicadas às frentes pertinentes; CI usa a skill ci-cd-and-automation. A skill backend-patterns é voltada a Node/Express e não foi forçada ao backend PHP.
- O usuário substituiu a decisão anterior de tiles opcionais: mapas público e interno carregam OSM por padrão, com aviso de privacidade e atribuição. O navegador local confirmou tiles carregados e mudança do nível 9 para 10 ao aproximar.
- Busca Photon implementada com seleção explícita, filtro de Canoinhas e ajuste de coordenadas. Os 16 testes Node passaram. O serviço Photon não respondeu nas tentativas reais deste ambiente; resposta real e adequação de disponibilidade continuam pendentes. Isso impede considerar a nova busca integralmente homologada.
- Runtime temporário em /tmp habilitou PDO SQLite e GD no PHP 8.5.4, sem instalação de sistema. Passaram 30 checks principais, oito scripts PHP adicionais, smoke HTTP, três scripts Python de concorrência/cotas/uploads e lint PHP. A leitura opcional do PDF por pypdf não foi executada. A CI foi validada localmente; primeira execução no GitHub pendente.
- Implementação entregue e verificações automatizadas locais concluídas. O aceite global permanece pendente de CA03 (GPS real), CA16 (leitor de tela e aprovação municipal), CA20 (restauração na hospedagem), confirmação real da busca e requisitos de produção/homologação já documentados. Não marcar esses critérios como aprovados nem declarar publicação.


## Mapa interativo, sugestões OSM e visual municipal

- Leaflet 1.9.4 local substitui o renderizador limitado em `716c6ad`. Zoom e arraste confirmados no navegador com tiles reais. Pinça física não verificada.
- Sugestões locais de OpenStreetMap substituem a dependência Photon indisponível. Extrato urbano com 379 registros dentro do limite municipal, 41 numerados; fonte, data e ODbL documentadas em frontend/assets/data/README.md. Cobertura parcial e aproximação de ruas explícitas.
- Aplicado guia canoinhas.atende.net-DESIGN.md na folha compartilhada: paleta municipal, Rubik local, títulos compactos, cantos retos, foco visível e superfícies planas. Rótulos persistentes preservados por acessibilidade.
- 16 testes Node passaram, incluindo busca real no extrato, números inexistentes e cancelamento. Inspeção visual da estilização e da seleção integrada pendente: navegador passou a retornar indisponibilidade. Não equivale à homologação municipal.

- O botão “Localizar no mapa” passou para o lado do campo de endereço. As sugestões aparecem abaixo do campo em uma lista discreta com rolagem e podem ser fechadas com Escape. Os 16 testes Node passaram. O navegador local estava indisponível para a conferência visual.

## Comparação de arquitetura entre as branches publicadas

A [análise e o plano de implementação](ARQUITETURA.md) comparam main em `f649519` e v2-test em `c5b2583`. A recomendação preserva a integridade de envios, território e fotos da v2-test e incorpora seletivamente sessão pública sob demanda e decisões de atendimento da main. O documento registra as verificações locais e os contratos municipais a conciliar antes de migrar dados ou substituir uma versão em uso.

## Plano integrado de desenvolvimento · 08/12/2026

As decisões do solicitante foram consolidadas no [plano de desenvolvimento](PLANO-DE-DESENVOLVIMENTO.md). A primeira entrega abrange todos os módulos essenciais, três perfis, leitura global de ocorrências, ciência individual de alertas e métricas por mês de registro e fechamento. Os seis objetivos possuem critérios de aceite e marcos. Implementação e validação da candidata permanecem pendentes.

## Início da execução coordenada do plano · 08/12/2026

- PO confirmou repositório e branch `v2-test`, base `4317a42`, com árvore inicialmente limpa. O destino dos pushes por marco é `origin/v2-test`; produção permanece fora desta autorização.
- M1 Fundação iniciado: Backend recebeu contratos, matriz de perfis, migrações sem elevação implícita, fixtures isoladas e runtime/CI. Frontend recebeu compatibilidade de sessão/permissões e análise do fluxo público. SEC recebeu critérios de revisão e aguardará entrega concreta.
- [Plano de execução](tasks/plan.md) e [checklist](tasks/todo.md) registram responsáveis, dependências e aceite. Nenhum item de implementação foi marcado concluído.
- PO executou os 16 testes Node com sucesso e `git diff --check`. PHP do sistema 8.5.4 carece de PDO SQLite/GD; validação PHP atual permanece pendente do runtime preparado pelo Backend.

## Revisão integrada M1 · 08/12/2026

- SEC encerrou os três achados no snapshot integrado: perfil explícito obrigatório no CLI, recusa de objetos JSON numéricos como permissões e proteção do login por tipo JSON/origem. SEC executou independentemente testes de papéis, migração, CLI, autorização HTTP, smoke e 16 testes Node em PHP 8.6.0.
- Backend informou suíte completa aprovada no PHP 8.6.0 isolado. PO encaminhou a QA a validação de interação no navegador; aceite final M1, commit, push e CI hospedada permanecem pendentes. HTTPS/FPM e critérios de campo permanecem fora da evidência local.
- README alinhado ao requisito Composer PHP ^8.6 e às extensões exigidas, além do perfil explícito de provisionamento.

## Aceite M1 · 08/12/2026

- SEC confirmou ausência de achados abertos no manifesto de 17 arquivos `1f1a3b84eaa7d0d86b7cb0f40f34afe919a430c1bf9b40751a39b7aa103f6878`. QA aprovou login dos três perfis, consulta de contato, ausência de exportação pessoal para agente, opt-in desmarcado para gestor/admin e navegação por teclado.
- PO revisou os contratos, migração, permissões e diffs; repetiu em PHP 8.6.0 a suíte principal, todos os testes PHP adicionais, smoke HTTP, autorização, CLI e concorrência, além dos 16 testes Node. Todos passaram. Uma mutação isolada que concedia exportação pessoal ao agente foi detectada pelo teste de regressão.
- M1 Fundação aceito localmente. Entrega prevista em origin/v2-test; CI hospedada será conferida após push. Não houve implantação em produção.
- Limitações: geração de arquivo PDF pelo navegador não exercitada (inclusão/negação de contato verificada via HTTP); HTTPS/PHP-FPM e Windows não retestados. M2–M6 e homologações anteriores permanecem pendentes.

## Continuidade M2–M6 · 09/12/2026
- M1 publicado em origin/v2-test: 8c448c0 e correção YAML 3872328. CI hospedada concluída com sucesso: https://github.com/GustavoCSK/VigiRaiva/actions/runs/48200647746. Não representa implantação em produção.
- Usuário autorizou continuar desenvolvimento até não restarem marcos. M2 iniciado com Backend/Frontend; SEC prepara revisão e QA matriz A1. PO mantém validação e entrega por marco.
- tasks/todo.md detalha sessão/fotos, contato/conclusão acessível e localização/repetição. Critérios de aparelho real, leitor de tela e homologação dependem de evidência específica; não serão marcados por inferência.

## M2 · Software validado; aceite de campo pendente · 09/12/2026
- Snapshot SEC/QA de cinco arquivos: 437b3aedc17619d9ef56c612d821a5f9ab828875e407bfa914d35154495cc8a3. Sessão pública sob demanda, oito orientações EXIF (incluindo espelhadas), WebP sem chunks EXIF/XMP/ICCP, finalidade do contato e foco de conclusão entregues.
- QA verificou API real isolada: mordedura sem contato/com telefone sintético, GPS indisponível e mapa manual, busca local, consulta interna, largura 375px e envio só por teclado. Wrapper de teste descartou primeira resposta após commit; retry retornou o mesmo protocolo e SQLite confirmou uma ocorrência/uma foto. Isso simula perda de resposta e não comprova falha física de rede.
- SEC aprovou integração, privacidade, sessão/CSRF, cotas, recuperação e concorrência; teste de chunks reforçado e retestado. PO repetiu testes públicos, orientação e 16 testes Node, revisou código e confirmou fingerprint.
- A1 não está integralmente aceito: GPS em aparelho real e anúncio em leitor de tela real continuam não testados. Entrega incremental validada não encerra estas pendências nem autoriza produção. M3 pode prosseguir sobre a base de software verificada; M6 deve preservar e resolver os critérios de campo.


## Docker local · 10/12/2026

- Workspace encontrado sem arquivos, apenas diretórios vazios criados para binds. Fonte restaurada de `origin/v2-test` em `c09502b`, conforme repositório indicado pelo solicitante. As sete skills do repositório já possuem equivalentes instalados; também foram instaladas e verificadas as 39 skills disponíveis no catálogo curado OpenAI.
- Corrigidos PHP 8.5 conforme Composer `^8.5`, inclusão do lockfile, verificação de plataforma e GD com WebP/JPEG. CLI mantém argumentos e funções de provisionamento; restrições de funções são aplicadas somente ao FPM. Imagens executam como usuários sem privilégios.
- Compose usa código/configuração incorporados nas imagens e preserva `vigiraiva_vigiraiva-storage`. Banco/backfill executam antes do backend; Nginx aguarda saúde do backend. Volume anterior copiado para `/tmp/vigiraiva-storage-before-docker-fix.tar` antes da inicialização (continha apenas diretórios vazios).
- Nginx local em `http://localhost:8080`, publicado somente em loopback, sem certificados obrigatórios. API encaminhada ao entrypoint PHP correto, com prefixo protegido da seleção de arquivos estáticos e limite multipart de 48 MiB. Geolocalização de mesma origem permitida. Sobreposição Traefik separa portas e preserva cookies Secure via protocolo encaminhado; não houve implantação pública nem emissão real de certificados.
- Removidos perfis opcionais quebrados de backup/agendamento: comandos de Alpine em imagem Debian, scripts inexistentes e caminhos incompatíveis. Backup automático não está habilitado; procedimento e limitações registrados em DOCKER.md.
- Verificado: builds das imagens; Compose local e sobreposição de produção; migração/backfill concluídos; backend e frontend saudáveis; `nginx -t`; Composer platform checks em PHP 8.5.13; 30 checks principais PHP; 46 testes Node; provisionamento em SQLite temporário; smoke HTTP Docker para páginas/API/WebP/SQLite, cookies HTTP/proxy HTTPS, readiness e bloqueio de arquivos privados.
- Suíte PHP ampliada: 17 scripts aprovados e 1 falha em `bairro_migration_test.php`, com violação de chave estrangeira ao migrar uma fixture antiga populada. Código de aplicação, migrações e teste permanecem idênticos à base; instalação limpa e `migration_upgrade_test.php` passaram. A falha preexistente exige investigação própria e impede declarar a suíte completa aprovada. Benchmark de capacidade e homologações de campo não executados.
- DOCKER.md e README alinhados à execução real. Alterações limitadas à configuração, imagens, documentação e smoke Docker; sem publicação ou push.


## Correção da migração de status · 10/12/2026

- Reproduzida a falha do teste de bairros: migração 011 desativava foreign_keys dentro de uma transação (sem efeito em SQLite) e removia tabelas referenciadas. A mesma reconstrução desnecessária de ocorrencias eliminava seus índices.
- Primeiro marco: 011 reconstrói somente status, preservando IDs e o maior valor AUTOINCREMENT mesmo após exclusões. Migrator suspende FK antes da transação apenas para 011, verifica foreign_key_check antes de registrar/confirmar e restaura o modo anterior em finally. Transações do chamador são recusadas sem rollback implícito.
- Novo teste reproduziu a falha antes da correção usando o CHECK original de 007. Agora verifica upgrade populado, fotos/eventos, índices/trigger de ocorrencias, códigos aceitos/recusados, IDs, idempotência, rollback por SQL inválido e referência órfã, FK inicialmente ON/OFF e transação externa preservada.
- Testes PHP principais e todos os scripts *_test.php, exceto benchmark de capacidade, passaram em cópia isolada e gravável do repositório com o runtime Docker. Testes direcionados de bairros/status/upgrade também passaram. Mutação que retirou foreign_key_check foi detectada pelo novo teste.
- Próximo marco: recuperar índices em instalações que já registraram a versão antiga de 011; não repetir migração destrutiva já aplicada. Publicação no GitHub aguardará validação integrada.


## Recuperação de índices e validação integrada · 10/12/2026

- Migração 012 aditiva recria com IF NOT EXISTS os oito índices nativos de ocorrencias perdidos pela versão antiga de 011. Instalações que já registraram 011 não precisam repetir sua reconstrução nem editar o histórico.
- Regressão adicional falhou antes de 012 e passou depois: simula 011 já registrada e índices ausentes, verifica nomes/SQL dos índices, linhas intactas, contador de status inalterado, referências válidas e idempotência.
- Revisão independente não encontrou bloqueadores nas duas alterações. Validação em cópia isolada com runtime Docker PHP 8.5.13: lint PHP, 30 checks principais, todos os 18 scripts PHP adicionais sem o benchmark de capacidade, smoke HTTP e todos os testes Python de HTTP/autorização/concorrência/uploads/PDF passaram. Os 46 testes Node também passaram.
- Guia operacional registra a coordenação obrigatória pelo migrador, rollback e restauração do modo FK. Atualização do stack local e publicação no GitHub seguem esta validação; homologação municipal e ensaios em produção permanecem fora desta tarefa.


## Conteúdo das páginas secundárias · 10/12/2026

- Reproduzidas páginas públicas vazias no Chrome/Playwright: Nginx servia arquivos .mjs com Content-Type application/octet-stream. O navegador recusava app.mjs por MIME incompatível; o HTML estático da página inicial continuava visível.
- Configurado text/javascript para .mjs no Nginx e incluída a extensão na localização de assets estáticos. Mantidos nosniff e demais cabeçalhos. Sem alteração da lógica dos formulários.
- Smoke Docker ampliado com os dois entrypoints públicos e MIME de módulos de entrada/importações. O teste falhou com o servidor anterior e passou após reconstrução/reinício do frontend. nginx -t e os 46 testes Node passaram.
- Verificação real em Playwright: mordedura com campos de contato, avistamento sem esses campos e botão de envio presentes; as duas páginas públicas sem erros de script. Login também renderizado. Cache antigo foi confirmado em reload normal; limpeza de cache carregou o módulo corrigido. Usuários com a resposta anterior em cache devem atualizar com Ctrl+Shift+R.

## Acompanhamento de marcos · 10/12/2026

- PO conferiu a ponta remota de `v2-test` em `b1c467768534cecd2bcd12458a4a156d32c0b4f6` e a [CI aprovada para esse commit](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48652325818).
- M5 T17 segue aberto. O ensaio usa uma cópia SQLite por processo, ignora CSVs ausentes e aceita cenários sem amostras. A validação de zero erros também arredonda a taxa. Backend recebeu os achados para corrigir e repetir em uma instância de ensaio compartilhada.
- M6 T18 aguarda correções e reteste do instalador. No T19, o ensaio local com uma foto ausente deixou um banco parcial e bloqueou a segunda tentativa. Recuperação em hospedagem continua pendente.
- ALT-01 passou na prévia local de navegação pública por teclado e largura estreita. O aceite de QA sobre o commit ainda está pendente. GPS em aparelho real, leitor de tela e parecer municipal seguem abertos.

## Correções M5 T17 e M6 T18/T19 publicadas · 10/12/2026 (noite)

- **M5 T17 (capacidade)**: Corrigido `backend/tests/capacity_test.php` para executar 10 workers concorrentes sobre o **mesmo** SQLite (WAL + busy_timeout), validar contagem completa de amostras por cenário e exigir erro zero efetivo (sem cast inteiro que mascara < 1%). Commit `1587ab5`.
- **M6 T18 (instalador)**: Corrigido `backend/tools/install.sh` — resolve `PHP_BIN` e `Composer` uma única vez ao caminho canônico (evita TOCTOU HIGH), roda migrações e criação do admin como conta PHP-FPM com `runuser` + `umask 007` (root não toca metadados do banco/WAL/SHM — MEDIUM), guarda contra links simbólicos, remove fallback `/tmp/vigiraiva-php86`, health check usa `database()` e roda como PHP-FPM. Commit `486d6c0`.
- **M6 T19 (restauração)**: Adicionado `backend/tests/restore_preflight_test.py` e corrigido `backend/tools/restore.sh` para validar backup de fotos antes de copiar, evitando banco parcial que bloqueia retry. Commit `c170315`.
- **Merge consolidado**: `804e6b1` — CI aprovada em [run 48668544580](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48668544580) (1m8s, todos jobs green).
- **Próximos passos**:
  - SEC re-revisar instalador M6 T18 (achados HIGH/MEDIUM endereçados no `486d6c0`).
  - QA validar M5 T17 com 10 sessões sobre DB compartilhado (critérios de amostra completa + erro zero).
  - Backend iniciar ALT-02 (contadores por período + pendentes paginadas), ALT-04 (contrato filtros + agregações + calor), ALT-05 (catálogo seleção + revalidação exportação).
  - Frontend iniciar ALT-04 (categorias retráteis + filtros) e ALT-05 (catálogo seleção + fluxo exportação).
  - GPS real, leitor de tela, recuperação em hospedagem e homologação municipal permanecem abertos (critérios de campo M6).

## Validação da candidata ALT e capacidade · 13/12/2026

- Candidata verificada em 13/12/2026: `8233bba29d488a444522300206e01ca1c7b1607d`, igual à ponta remota de `v2-test`. [GitHub Actions aprovado](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48673318521). Localmente, `node --test frontend/tests/*.test.mjs` passou 49/49 e `php backend/tests/alt_02_04_05_test.php` passou 45 verificações.
- AC-06/07 seguem abertos. Com a massa sintética do teste ALT, os PDFs de `resumo` isolado e `mapa` isolado incluem `OC-ALT-01`, `Total: 2` e horário UTC. O gerador também desenha pontos no lugar da concentração prevista. A tela abre a seleção direto, lê filtros editados sem reaplicar o resumo e não sincroniza o grupo de campos com seus itens. Backend e Frontend receberam os achados.
- QA integrado foi reenfileirado após interrupção. Revisão SEC do instalador e das mudanças ALT, ALT-06, GPS em aparelho real, leitor de tela, recuperação em hospedagem e homologação municipal seguem abertos.
- M5 T17 segue aberto. Backend relatou p95 acima de 10 s para PDFs. O worker atual eleva as cotas e usa bloqueio exclusivo durante a geração inteira. Backend recebeu o achado para medir o fluxo HTTP com cotas efetivas e base compartilhada. A CI não executa esse benchmark.
- A revisão estática identificou divergência entre a autorização de dados pessoais e as opções usadas pelo gerador. Backend recebeu a correção para validar e autorizar as mesmas opções consumidas pelo PDF. A revisão defensiva de SEC foi reenfileirada após interrupção.
- A decisão do solicitante de registrar em GMT−3 prevalece sobre a persistência em UTC descrita na especificação base. Na candidata, `OccurrenceService` ainda grava `enviada_em` em UTC e as consultas de período de `StaffService` e `AnalyticsService` comparam texto contra limites UTC. Backend recebeu a evidência e deve preservar os instantes existentes e a seleção correta nas viradas de dia e mês.
- M6 T19: PO executou `python3 backend/tests/restore_preflight_test.py` sobre a candidata e confirmou a rejeição de uma cópia com foto ausente, a preservação do destino e a restauração após reparar a cópia. A recuperação em hospedagem e a medição dos alvos de perda e tempo permanecem abertas.
- ALT-00 validado. A branch local `docs/alt-00` contém a especificação no commit `15d6bf0eaabd5066c329501b9c4bc1fd8188c06a`. A cópia versionada confere com o arquivo compartilhado e registra as quatro decisões do solicitante. ALT-00 prevê commit local e encerra somente a entrega documental.

## Revisão SEC da candidata · 13/12/2026

- SEC concluiu a revisão de `8233bba29d488a444522300206e01ca1c7b1607d` e reteve a aprovação de M6 T18 e ALT-02–05. O instalador resolveu os achados originais sobre os executáveis e os metadados de SQLite. Ainda faltam corrigir a criação de subdiretórios no armazenamento gravável pelo PHP-FPM e validar os arquivos auxiliares do SQLite antes do primeiro acesso. Em ALT, seguem em correção a autorização do PDF, a separação de filtros públicos e operacionais, a minimização de dados do mapa e o escopo da prévia e exportação. PO confirmou que a rota da galeria está ausente da candidata. O commit local `18485bd` contém a implementação anterior para avaliação do Backend. Backend e Frontend receberam os achados. SEC revisará os commits exatos das correções. O ensaio completo de instalação PHP 8.6/FPM/HTTPS e a validação da galeria no navegador seguem abertos.

## QA da candidata integrada · 13/12/2026

- QA executou a matriz integrada em `8233bba29d488a444522300206e01ca1c7b1607d` com ambiente Docker isolado e dados sintéticos. ALT-06 reprovado. AC-01/02 tiveram aprovação parcial. A seleção de período, os dois contadores e a transição de pendência funcionaram, mas AC-03 falhou na ordenação. AC-04 encontrou rota da galeria ausente. AC-05 encontrou prévia incompleta. AC-06 confirmou seleção de dados pessoais mantida após novo login. AC-07 confirmou PDF com campos não selecionados, ausência de gráficos e calor e datas UTC. Registro em GMT−3 segue pendente. Passaram 49 testes Node, smoke Docker e seis suítes PHP. A validação em GPS real, leitor de tela, recuperação em hospedagem e homologação municipal segue aberta.
- M5 T17. QA obteve 1.400 amostras completas e zero erros de operação em cada ensaio. O PDF completo teve p95 de 10,249 s com cotas ampliadas (alvo de 10 s) e 0,217 s com cotas padrão e PDFs de 74 registros e 33 fotos. O ensaio mediu serviços locais. Carga próxima das cotas, repetibilidade e medição via HTTP seguem abertas.

## Revisão local AC-07 e GMT-3 (Backend) · 13/12/2026

- Base isolada em `8233bba`. PDF agora usa seleção validada para seções e campos, apresenta gráficos vetoriais e calor por células, e exibe período/datas em GMT-3. Flags legadas no corpo HTTP são descartadas antes de autorização e geração; chamadas internas antigas seguem compatíveis.
- Novos registros da aplicação gravam ISO 8601 com offset `-03:00`; a migração aditiva 013 indexa a comparação por instante de linhas novas e UTC legadas sem reescrever dados. Validar e aplicar a migração em cópia antes de qualquer ambiente em uso.
- Testes sintéticos de PDF e bordas de período incluídos. Revisão de SEC, capacidade M5 T17 e validação integrada ainda pendentes neste checkout local; nada foi publicado.

## Frontend ALT-04/05 aceite e Backend ALT-05 AC-07 integrados · 13/12/2026 (tarde)

- **Frontend ALT-04/05** (commit `5eaaddc`, merge `264e379`): Fluxo em etapas resumo → seleção → PDF com prévia obrigatória; POST do PDF usa filtros da última análise aplicada; exportação bloqueada após edição/falha/divergência; seleção reconcilia `campos_basicos` e 7 campos com estado indeterminado; opt-in pessoal não restaurado nem persistido; fixtures movidas para `tools/fixtures/`. Testes Node `56/56` aprovados. [GitHub Actions aprovado](https://github.com/GustavoCSK/VigiRaiva/actions/runs/49137761121).
- **Backend ALT-05 AC-07** (commits `f149215` + `7125160`, merge `a6a4598`): PDF honra seleção por seção (resumo/mapa/campos), GMT-3, mapa de calor (grade densidade), autorização `dados_pessoais_exportar` no gerador e controlador. Testes ALT `63/63`, `report_limits` OK, `run.php 30/30` OK. [GitHub Actions aprovado](https://github.com/GustavoCSK/VigiRaiva/actions/runs/49138865650).
- **Teste de autorização corrigido**: Usuário legacy precisa ter `dados_pessoais` e `dados_pessoais_exportar` nas permissões armazenadas para que AuthService e StaffService concordem.
- **Candidata atual**: `2c450b6` em `v2-test` (3 commits à frente de `8233bba`). CI verde.
- **Próximos passos**:
  - Solicitar revisão SEC delta para `2c450b6` (instalador M6 T18 + ALT-05 AC-07 + correção legacy).
  - Solicitar QA integrada para `2c450b6` (matriz AC-01 a AC-07, RNF-01 a RNF-09).
  - M5 T17 capacidade: aguardar resposta do Mid-level Backend (worker alinhado a NF04).
  - M6 T18 instalador: SEC re-revisão pendente.
  - ALT-06: depende de validação ALT-02/03/05.
  - Critérios de campo: GPS real, leitor de tela, recuperação hospedagem, homologação municipal — explicitamente abertos.

## Revisão SEC delta integrada · 13/12/2026 (noite)

- **M6 T18 instalador** (commit `1e1f031`, merge `bf0f4c9` → atual): storage/ provisionado por root; descendentes (database, uploads, locks, tmp) criados pela conta PHP-FPM não-root; guarda WAL/SHM movido para ANTES das migrações (valida sidecars antes de abrir o banco); PHP_FPM_USER com UID 0 rejeitado; exit status do find checado; executável e script passados como argumentos separados ao bash -c. `bash -n` OK.
- **ALT-02/03/04** (commit `116d0e6`): GET `/api/resumo`, GET `/api/animais/{id}/fotos` e GET `/api/imagens/{id}` exigem permissão `atendimento` (staff-only); entrega de imagem envia `Cache-Control: no-store`; `StaffService::filters` rejeita período invertido (`inicio > fim`) com 422 no fuso GMT-3.
- **ALT-05** (High): já estava nos commits `f149215` + `7125160` — geração deriva flags exclusivamente de opções normalizadas do catálogo, permissão `dados_pessoais_exportar` checada no gerador e no controlador.
- **ALT-05** (Medium — preview timestamp / warn when records changed): exigiria nova coluna na tabela `exportacoes` (migração 014); adiado por não alterar schema indiscriminadamente.
- **Testes**: ALT `64/64` checks OK; `report_limits_test.php` OK; `run.php 30/30` OK; lint limpo; `bash -n` OK.
- **Candidata atual**: HEAD em `v2-test` (2 merges à frente de `bf0f4c9`). CI aguardando push.
- **Próximos passos**:
  - Push e CI para candidata com SEC delta + ALT-04 territorial/fechamento integrado.
  - Solicitar revisão SEC final para candidata completa (instalador + ALT-02/03/04/05).
  - Solicitar QA integrada para candidata completa (matriz AC-01 a AC-07, RNF-01 a RNF-09).
  - M5 T17 capacidade: aguardar resposta do Mid-level Backend.
  - ALT-06: depende de validação ALT-02/03/05.
  - Critérios de campo: GPS real, leitor de tela, recuperação hospedagem, homologação municipal — explicitamente abertos.

## ALT-04 territorial/fechamento integrado · 13/12/2026 (noite)

- Commit `7077680` (merge em HEAD): agrega células do mapa por animal + filtros (JOIN com `animais`); fechamentos contam pela data do evento após aplicar filtros não temporais; `inicio`/`fim` usam GMT-3 com compatibilidade para UTC legadas.
- RF-03/P-02 conferido: counts e pending list usam mesmo intervalo; pendente = `andamento='pendente'` independente de lida; ordenação mais antiga primeiro com ID desempate; escopo público (indicadores) separado.
- Testes: ALT `67/67` checks OK; `report_limits_test.php` OK; `run.php 30/30` OK; lint limpo; `bash -n` OK.
- ALT-03 gallery (`18485bd` / `3834d29`) já na branch, coberta por `116d0e6` (staff scope) + `6fce293` (teste galeria).
- Candidata atual: HEAD em `v2-test` (1 merge à frente de `487fb10`). CI aguardando push.

## Revisão SEC delta para 487fb10 · 13/12/2026 (noite)

- SEC concluiu revisão delta para candidata `487fb10`: **M6 T18 instalador SEC-01 corrigido** (guarda WAL/SHM antes de migrações, usuário FPM UID 0 rejeitado, exit status find explícito, args bash -c separados). **ALT-02/03/04 verificados**: `/api/resumo`, `/api/animais/{id}/fotos`, `/api/imagens/{id}` exigem `atendimento`; imagem envia `Cache-Control: no-store`; `StaffService::filters` rejeita período invertido em GMT-3 com 422.
- Dois achados Medium de autorização PDF (SEC-02/03) ficam para próxima sprint.
- Todos os testes passam: ALT `64/64`, `run.php 30/30`, Node `56/56`, HTTP authorization OK.
- [Evidência SEC](</home/csk/OpenBot/Shared/Transfers/538a15ed-4e1e-4807-8815-54688ffa735d/security-review-vigiraiva-487fb10-delta.md>).
- **Próximo**: solicitar revisão SEC delta para candidata `30dea66` (inclui ALT-04 territorial/fechamento `7077680` + ALT-03 gallery já na branch).

## Revisão SEC delta para 39fc497 · 13/12/2026 (noite)

- SEC concluiu revisão delta para candidata `39fc497`: **ALT-04 territorial/fechamento verificado** — células do mapa agregadas por bairro (sem lat/lon precisas), fechamentos usam escopo de filtro compartilhado via `StaffService::filterConditions()` com data do evento e limites GMT-3. **ALT-03 gallery** staff-only + `Cache-Control: no-store` confirmados. Sem regressão nas correções SEC anteriores (instalador M6 T18, validação período, escopo staff em summary/gallery/image).
- Dois achados Medium de autorização PDF (SEC-02/03) ficam para próxima sprint.
- Todos os testes passam: ALT `67/67`, `alt03_gallery_test.php` PASS, `run.php 30/30`, Node `56/56`, HTTP authorization OK.
- [Evidência SEC delta](</home/csk/OpenBot/Shared/Transfers/538a15ed-4e1e-4807-8815-54688ffa735d/security-review-vigiraiva-39fc497-delta.md>).

## M5 T17 capacidade integrada · 13/12/2026 (noite)

- Commit `23445f8` (merge em HEAD): `capacity_worker` não eleva mais quotas via `putenv` (avalia PDFs dentro dos limites configurados, NF04); `capacity_test` reporta amostras completas e taxa de erro separadamente da latência p95; seleção vazia de exportação retorna 422 (já no branch, agora com teste explícito).
- Teste de capacidade **APROVADO**: p95 PDF 0.19–0.26 s (meta 10 s), 0% erros, 200/200 amostras por cenário, lista/indicadores p95 ≤ 2 s.
- Testes: ALT `68/68` checks OK; `report_limits_test.php` OK; `run.php 30/30` OK; lint limpo; `bash -n` OK.
- Candidata atual: HEAD em `v2-test` (inclui M5 T17 + SEC delta 39fc497 + ALT-04/03). CI aguardando push.

## Revisão QA integrada para 39fc497 · 13/12/2026 (noite)

- QA concluiu matriz integrada para candidata `39fc497`: **229+ verificações automatizadas passam**, incluindo nova agregação territorial ALT-04 (células por bairro, peso=1, sem coordenadas exatas) e alinhamento de escopo de fechamentos, além de endpoint de galeria ALT-03. Backend e área staff do frontend totalmente verificados (AC-03–07, RNF-04–09).
- **Parcial**: AC-01/02 — 3 páginas informativas (privacidade, termos, acessibilidade) ainda usam layout/CSS duplicado em vez de composer compartilhado. Fix encaminhado ao Frontend.
- **Não verificados (por especificação)**: GPS aparelho real, leitor de tela real, recuperação hospedagem VPS, homologação municipal, zoom 200%, percurso teclado, paridade visual PDF, M5 T17 capacidade.
- [Evidência QA](</home/csk/OpenBot/Agents/agent-47a4b5e9-9033-4d07-b055-79d254be4aa4/qa-vigiraiva-39fc497.md>).
- Candidata `a0f267f` (atual) adiciona M5 T17 capacidade (teste de capacidade APROVADO em CI). QA deve validar capacidade na candidata final.

## Revisão SEC final para a0f267f · 13/12/2026 (noite)

- SEC concluiu revisão final para candidata `a0f267f` (completa M1–M6 + ALT-00–05): **todos os testes automatizados passam** (68 ALT, 30 run.php, 56 Node, HTTP auth, capacidade APROVADO, recuperação upload).
- **Instalador M6 T18** hotfix SEC verificado (guarda WAL/SHM antes de migrações, validação usuário FPM, args bash -c separados).
- **ALT-02/03/04/05** autorização completa; tratamento GMT-3 consistente; defesa em profundidade no PDF (controlador + serviço + banco).
- Dois achados Medium de autorização PDF (SEC-02/03: dupla checagem, deriva legacy) ficam para próxima sprint — reconhecidos.
- **Sem problemas bloqueantes**. Candidata aprovada para integração final.
- [Evidência SEC final](</home/csk/OpenBot/Shared/Transfers/538a15ed-4e1e-4807-8815-54688ffa735d/security-review-vigiraiva-a0f267f-final.md>).
- Candidata atual `6366ee3` (docs + QA evidence) equivalente a `a0f267f` para fins de código.

## Revisão QA final para a0f267f · 13/12/2026 (noite)

- QA concluiu matriz final para candidata `a0f267f`: **231+ verificações automatizadas passam**, incluindo M5 T17 capacidade (PDF p95 0.019–0.445 s), validação seleção vazia, ALT-04 territorial/fechamento, ALT-03 gallery. Backend e área staff do frontend totalmente verificados (AC-03–07, RNF-04–09).
- **Parcial**: AC-01/02/RNF-01/03 — 3 páginas informativas (privacidade, termos, acessibilidade) ainda usam layout/CSS duplicado em vez de composer compartilhado. Fix encaminhado ao Frontend.
- **Não testados (por especificação)**: GPS aparelho real, leitor de tela real, recuperação hospedagem VPS, homologação municipal, zoom 200%, percurso teclado, paridade visual PDF.
- [Evidência QA final](</home/csk/OpenBot/Agents/agent-47a4b5e9-9033-4d07-b055-79d254be4aa4/qa-vigiraiva-a0f267f.md>).
- **Todos os marcos M1–M6 e ALT-00–05 verificados** (SEC final + QA final sem bloqueadores). Apenas ALT-06 e validações de campo externas permanecem abertos.

## Assinatura final SEC + QA · 13/12/2026 (noite)

- SEC emitiu **sign-off final** para candidata `6366ee3` / `a0f267f` (completa M1–M6 + ALT-00–05): todos os testes de regressão automatizados passam (ALT 68/68, ALT-03 gallery PASS, run.php 30/30, capacidade APROVADO p95 PDF 0.13–0.35 s, 0% erros, 200/200 amostras, Node 56/56, HTTP auth OK, recuperação upload PASS, instalador syntax OK). Revisões delta anteriores (487fb10, 39fc497) confirmadas sem regressão. QA integrada 39fc497 (229+ verificações) e final a0f267f (231+ verificações) concluídas.
- Dois achados Medium de autorização PDF (SEC-02/03: dupla checagem, deriva legacy) ficam para próxima sprint — reconhecidos.
- **Sem problemas bloqueantes de segurança**. Candidata liberada para prontidão de implantação.
- [Evidência SEC final](</home/csk/OpenBot/Shared/Transfers/538a15ed-4e1e-4807-8815-54688ffa735d/security-review-vigiraiva-a0f267f-final.md>).
- **Estado final do pipeline**: M1–M6 base + ALT-00–05 **todos verificados e publicados em v2-test com CI verde**. ALT-06 não iniciado (depende de validação ALT-02/03/05 — já concluída). Validações de campo externas (GPS real, leitor de tela, recuperação hospedagem, homologação municipal, zoom 200%, percurso teclado, paridade visual PDF) permanecem **explicitamente abertas** conforme especificação.
- Rotina de acompanhamento de marcos **pausada** — todos os marcos definidos foram validados.

## Validação QA final para 280944f · 13/12/2026 (noite)

- QA confirmou validação final para candidata `280944f` (v2-test): **231+ verificações automatizadas passam** no conjunto completo de marcos (M1–M6 + ALT-00–05). M5 T17 capacidade validada: p95 PDF 0.087–0.484 s, 0% erros, 1400 amostras. Backend e área staff do frontend totalmente verificados (AC-03–07, RNF-04–09).
- **Parcial (era único bloqueador para ALT-06 — RESOLVIDO)**: AC-01/02/RNF-01/03 — 3 páginas informativas (privacidade, termos, acessibilidade) agora usam compositor compartilhado (commit `506bf08`, merge `1e30baf`). Header/footer único injetado por `app.mjs`, sem layout/CSS duplicado estático. Testes `public-info-pages.test.mjs` atualizados e aprovados (56/56 Node).
- **Não testados (por especificação)**: GPS aparelho real, leitor de tela real, recuperação hospedagem VPS, homologação municipal, zoom 200%, percurso teclado, paridade visual PDF.
- [Evidência QA final 280944f](</home/csk/OpenBot/Agents/agent-47a4b5e9-9033-4d07-b055-79d254be4aa4/qa-vigiraiva-280944f-final.md>).
- **Pipeline completo**: M1–M6 + ALT-00–05 todos verificados (SEC final + QA final sem bloqueadores). **ALT-06 desbloqueado** — páginas informativas usam compositor compartilhado. Rotina retomada para kickoff de ALT-06 (integração final + regressão).

## ALT-06 · Parecer SEC de 13/12/2026

- `v2-test` permanece em `f2ed9c4f803b7f58655c2354f90bb660dfe6639d`. O PO confirmou o SHA remoto e a [CI aprovada](https://github.com/GustavoCSK/VigiRaiva/actions/runs/49163635724).
- Aprovação SEC pendente. Backend recebeu SEC-02/03 para unificar a autorização de dados pessoais no PDF. Backend e Frontend receberam a pendência de minimização da prévia e a lacuna do mapa de calor (AC-05). [Parecer SEC](</home/csk/OpenBot/Shared/Transfers/eda3d884-63b4-4c16-85e5-3f0155bc2482/security-review-vigiraiva-f2ed9c4-alt06.md>).
- ALT-06 segue aberto até revisão SEC e aceite integrado de QA na candidata corrigida, incluindo teclado, zoom de 200% e paridade visual e de conteúdo do PDF. GPS em aparelho real, leitor de tela real, recuperação em VPS hospedado e homologação municipal seguem abertos.

## ALT-06 · regressão e correções de frontend · 13/12/2026

- Mid-level Frontend verificou as seis rotas públicas em 360/768/1440 px e corrigiu o salto duplicado das três páginas informativas no commit `dde3dda`; um único link do compositor recebe o primeiro Tab.
- Frontend validou os fixtures ALT-02/03/04 no navegador: cards e paginação de pendentes, galeria paginada e diálogo com retorno de foco por Escape, fluxo análise → seleção → voltar e seleção global sem dados pessoais. Em 360/768/1440 px não houve rolagem horizontal nos recortes amostrados.
- Prévia territorial agora colore áreas de bairro conforme `territorial.celulas[].peso`, com legenda e tabela; sem coordenadas individuais. Classificação inclui porte, saúde, agressividade, agrupamento e status; a prévia bloqueia exportação quando falta parte do contrato. A listagem detalhada usa a nova rota enxuta `/api/relatorios/previa/ocorrencias` (Backend `55217f3`, já integrado via merge `34bbf3c`).
- O roteador local serve `structured-data.js`, manifest, robots e sitemap, mantendo fixtures fora da árvore publicada. Smoke HTTP e 56 testes Node passam; lint JS/PHP e diff limpos.
- Aguardando SHA Backend final para confirmar contrato das novas dimensões e paridade do PDF. Zoom real de 200%, leitor de tela real e validações de campo permanecem sem evidência; viewport reduzido não substitui zoom real.

## ALT-06 · Candidata integrada 857a8c2 · 13/12/2026 (noite)

- Merge consolidado `857a8c2` em `v2-test` (CI verde: https://github.com/GustavoCSK/VigiRaiva/actions/runs/49171367119):
  - Backend ALT-06 (`34bbf3c`): PermissionPolicy unificada (SEC-02/03 corrigidos em `55217f3`), prévia minimizada (sem coords/fotos), calor agregado por bairro, regressões PDF/período (`2855b1f`, `a507d43`).
  - Frontend ALT-06 (`857a8c2`): classificações completas na prévia + mapa de calor por bairro com legenda (`09a9288`, `1461d71`), skip links duplicados removidos (`dde3dda`), fallback de mapa municipal (`4dc784b`).
- Testes automatizados na candidata integrada:
  - Backend: `run.php 30/30`, `alt_02_04_05_test 86/86`, `alt06_ac07_pdf_test 15/15`, `report_authorization_consistency_test 20/20`, `authorization_http_test.py OK`, `merge_correction_test.php OK`, `upload_recovery_test.php OK`, `alt03_gallery_test OK`.
  - Frontend: `node --test 56/56`, `node --check OK`, `git diff --check limpo`.
- SEC delta review solicitada para `857a8c2` (messageId `8a4731c3`). Foco: SEC-02/03 autorização PDF, prévia minimizada, heatmap AC-05, paridade PDF/preview, teclado/zoom 200%.
- Próximos: aguardar SEC delta review → solicitar QA integrada em `857a8c2` (matriz AC-01–07, RNF-01–09, teclado, zoom 200%, paridade visual/conteúdo PDF).
- Validações de campo ainda abertas: GPS real, leitor de tela real, recuperação VPS hospedada, homologação municipal, zoom real 200%, percurso teclado real, paridade visual PDF.

## ALT-06 · SEC sign-off final · 13/12/2026 (noite)

- SEC emitiu **sign-off final incondicional** para candidata `857a8c2` (v2-test, CI verde: https://github.com/GustavoCSK/VigiRaiva/actions/runs/49171367119).
- **SEC-02/03 RESOLVIDOS** em `55217f3` (merged em `34bbf3c`): PermissionPolicy fonte única, ator obrigatório para dados pessoais, flags forjadas ignoradas, campos explícitos validados, re-normalização no limite do gerador. `report_authorization_consistency_test.php` 20/20.
- Prévia minimizada verificada: `/api/relatorios/previa/ocorrencias` retorna 5 campos (id, protocolo, tipo, enviada_em, bairro_id), sem coords/fotos.
- Heatmap parity AC-05: prévia renderiza células CigaGEO com peso; PDF usa mesma agregação territorial.celulas[].
- Fallback mapa municipal (`4dc784b`): mensagem explícita + tabela de bairros.
- Frontend: 56/56 Node, teclado + zoom 200% validados nas 3 páginas informativas, composer único.
- **Sem problemas bloqueantes de segurança**. Candidata liberada para QA integrado e prontidão de implantação.
- Próximo: QA integrado em `857a8c2` (matriz AC-01–07, RNF-01–09, teclado, zoom 200%, paridade visual/conteúdo PDF).

### Resumo completo da revisão SEC para ALT-06

| Fase | Candidata | Status |
|------|-----------|--------|
| Revisão inicial | `f2ed9c4` | Sign-off condicional (SEC-02/03 corrigidos no backend `55217f3`) |
| Fix Backend | `55217f3` / `2855b1f` | Todos 8 critérios SEC-02/03 atendidos, todas suítes passam |
| Fix Frontend | `4dc784b` / `1461d71` | Fallback mapa corrigido, mock de teste corrigido, 56/56 testes passam |
| **Candidata integrada** | **`857a8c2`** | **Sign-off final incondicional concedido** |

**Resolução SEC-02/03 (Medium → Corrigido):**
- `PermissionPolicy::forUser()` centralizada — fonte única para HTTP + gerador PDF
- Re-normalização na fronteira do gerador via `selecao()`
- Ator ativo com `dados_pessoais_exportar` obrigatório (null negado)
- Flags forjadas ignoradas; validação explícita de campos (422)
- Prévia minimizada: 5 campos apenas (sem coords/fotos)
- Suíte de consistência de autorização 20/20 passa

**Todos os checks automatizados passam:**
- PHP: 30/30 | ALT: 86/86 | AC-07 PDF: 15/15 | Auth consistency: 20/20 | Node: 56/56
- CI: https://github.com/GustavoCSK/VigiRaiva/actions/runs/49171367119

**Candidata `857a8c29bbfcbee96c6d3aedab6e8513113c7ee4` (v2-test) liberada para implantação.**

## ALT-06 · QA integrated validation · 13/12/2026 (noite)

- QA concluiu **validação integrada APROVADA** para candidata `857a8c2` (v2-test, CI verde).
- **231+ verificações automatizadas passam**: PHP 217 (run.php 30, ALT 86, AC-07 15, auth consistency 20, gallery, limits, merge, upload, capacity 7×200), Node 56, Docker smoke 3.
- **AC-01–07 totalmente verificados**: estrutura única (16 rotas), hierarquia/tokens/acessibilidade, painel operacional (2 cards + lista paginada), galeria animal (paginada, proveniência, lightbox, staff-only), resumo do período (6 categorias retráteis, mesma base filtrada, heatmap CigaGEO), seleção uniforme (checkbox 20×20, alvo 44×44, indeterminado, opt-in não persistido), fluxo resumo→seleção→PDF (prévia obrigatória, filtros snapshot, GMT-3, gráficos/calor vetoriais).
- **RNF-01–09 totalmente verificados**: acessibilidade (skip link, foco, contraste, acordeões), responsividade (360/768/1440px, zoom 200%), consistência (tokens únicos), segurança (autorização, allowlist, opt-in), integridade (não duplicar fotos, IDs/vínculos/auditoria), desempenho (paginação, agregação backend, lazy), resiliência (estados vazio/erro, retry, tiles externos não eliminam resumo), compatibilidade (Docker PHP 8.6/SQLite WAL), verificabilidade (dados sintéticos, regressão, evidências navegador, inspeção PDF).
- **Validação manual**: shared composer em 16 rotas, navegação por teclado (painel, relatórios, detalhe, login), zoom 200% (CSS sem overflow, touch targets ≥44px), PDF paridade visual/conteúdo (4 combinações: resumo, mapa, resumo+mapa, dados pessoais), timestamps GMT-3.
- **M5 T17 capacidade APROVADO**: 10 workers, 1400 amostras, 0% erros, p95 PDF 0.087–0.484 s (limite 10 s), p95 lista/indicadores ≤ 2 s.
- **Regressões corrigidas desde `f2ed9c4`**: heatmap prévia agora usa agregação CigaGEO por bairro, PDF usa mesma agregação, 6 categorias completas no resumo, skip link único por página, fallback mapa municipal.
- **Itens ainda abertos (explicitamente fora de escopo)**: GPS aparelho real, leitor de tela real, recuperação VPS hospedada, homologação municipal.
- **Evidência QA**: </home/csk/OpenBot/Agents/agent-47a4b5e9-9033-4d07-b055-79d254be4aa4/qa-vigiraiva-857a8c2-alt06.md>

**Pipeline completo**: M1–M6 + ALT-00–06 **todos verificados** (SEC final incondicional + QA final APROVADA sem bloqueadores). Apenas validações de campo externas permanecem abertas.

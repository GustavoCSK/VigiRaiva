# Execução do plano integrado

Fonte: ../PLANO-DE-DESENVOLVIMENTO.md. Início: 08/12/2026.

## Base e entrega

- Repositório: https://github.com/GustavoCSK/VigiRaiva.
- Branch de integração e destino dos pushes: `v2-test`; base inicial `4317a42`.
- A autorização do solicitante cobre implementação e entrega por marcos. Não autoriza implantação em produção.
- Primeiro marco: M1 Fundação. M2–M6 seguem as dependências do plano aprovado.
- Backend mantém backend/, tools/ e CI. Frontend mantém frontend/. PO mantém este plano, checklist e documentação raiz. SEC revisa segurança; PO valida antes de marcar concluído e fazer commit/push.
- Durante trabalho compartilhado, implementadores não trocam branch nem fazem staging/commit/push. PO integra apenas arquivos revisados de cada marco.

## Decisões

Preservar aplicação existente e contratos compatíveis. Separar permissões de consulta pessoal das de exportação pessoal; o agente pode consultar contato, mas não exportá-lo. Migrações de usuários antigos não podem elevar privilégios implicitamente. Dados de demonstração ficam isolados de qualquer banco operacional. Nenhuma migração de acervo da main é necessária.

## Sequência

1. M1: matriz por ação, contratos de rotas, migrações incrementais, dados sintéticos, runtime e CI verificáveis.
2. M2: sessão pública sob demanda, orientação das fotos e fluxo A1 completo.
3. M3: contas, status, eventos, alertas individuais e repasse; A2/A5.
4. M4: saúde, matilhas, galeria e unificação com prévia integral; A3.
5. M5: registradas/fechadas e seleção comum em tela/PDF/mapa; A4.
6. M6: instalação Linux, carga, recuperação e candidata; A1–A6.

Checklist operacional: [todo.md](todo.md). Critérios de produto completos permanecem no plano original.

## Verificação inicial

Árvore limpa na leitura inicial. Os 16 testes Node passaram e `git diff --check` passou. PHP do sistema é 8.5.4, sem PDO SQLite e GD; não se executou a suíte PHP nessa configuração. Backend deve verificar o runtime alvo em fonte oficial, preparar execução reproduzível e registrar comandos e resultados. Relatos históricos de testes não contam como validação da nova entrega.

## Riscos e pendências

- Conferir a versão PHP estável mencionada no plano antes de fixar CI/runtime.
- Compatibilidade entre permissões antigas e novos perfis exige teste negativo de elevação.
- GPS em aparelho real, leitor de tela, homologação municipal e restauração no VPS exigem evidência específica; não presumir aprovação.
- Só marcar M1 concluído após revisão SEC, testes novos de migração/autorização e regressão da base.

## Continuação · 09/12/2026
M1 entregue em 8c448c0, com correção YAML 3872328; CI hospedada aprovada (run 48200647746). Árvore limpa antes da retomada. Usuário autorizou continuar todos os marcos restantes. M2 atribuído a Backend e Frontend; SEC e QA recebem a entrega concreta. A ordem M2–M6 e as responsabilidades permanecem. A cada retorno, PO encaminha correções, valida, entrega e inicia o marco seguinte sem reconfirmação. Produção continua fora do escopo autorizado.

## Continuação de 14/12/2026 · Fidelidade visual à main

O usuário pediu que as páginas equivalentes da `v2-test` fiquem praticamente idênticas à `main`. Páginas e funções exclusivas da v2 usam os mesmos padrões de interface. A referência inicial é `origin/main` (`e4f76b5`). A candidata nasce das alterações locais sobre `a32c0a8` em `/run/media/csk/7320E3191678B0B7/VigiRaiva`. Preservar as alterações em andamento. O usuário decide se a versão será publicada depois de testar localmente.

### 1. Área pública e cadastro · Frontend

- Inventariar as rotas públicas e casar as páginas equivalentes com a estrutura, tipografia, cores, espaçamento e componentes da main. Aplicar os mesmos padrões a termos, privacidade e acessibilidade.
- Conferir os arquivos HTML/CSS já parcialmente adaptados e alinhar o HTML gerado por `app.mjs`. Manter as rotas existentes e os fluxos completos de mordedura e avistamento. Os quatro grupos de escolha única devem usar botões horizontais com quebra de linha, foco visível e seleção por teclado. Validar “Não” como valor zero e quantidade condicional no agrupamento.
- Verificar no navegador a página inicial, o cadastro e as páginas informativas em desktop e celular, com tema claro e escuro.

### 2. Painel autenticado · Frontend

- Inventariar as páginas equivalentes e exclusivas, validar a estrutura das páginas parcialmente copiadas e adaptar a navegação, formulários, tabelas, cartões e estados gerados por `server-ui.mjs`. Checar se páginas novas são destinos funcionais ou cópias provisórias.
- Preservar navegação e login, menu móvel com Escape e retorno de foco, gestão de ocorrências, animais, galeria, matilhas, mapas, conta, alertas, status e usuários. Preservar os dois indicadores com um período aplicado por botão, relatório com intervalo editável que começa no primeiro e termina no último dia do mês, PDF com todos os campos opt-in e registros em GMT−3.
- Verificar todas as rotas do inventário e os testes Node. Frontend coordena seu agente de nível intermediário com arquivos de responsabilidade separados. Somente um responsável edita cada arquivo compartilhado.

### 3. Contratos e ambiente local · Backend

- Em paralelo, revisar contratos e a forma de subir as duas versões para comparação com portas e dados sintéticos separados. Validar disponibilidade das rotas da v2, sessão e perfis, dados dos formulários, filtros e PDF. Entregar os comandos reais de build, execução e smoke conforme o Compose do repositório.
- Reportar diferenças e regressões ao PO. Correção de backend comprovadamente necessária depende da coordenação com o PO para evitar mudanças simultâneas nos mesmos arquivos.

### 4. Aceite independente · QA e SEC

- QA monta a matriz de rotas em paralelo e executa o aceite sobre a candidata estável após Frontend. Comparar no navegador cada página equivalente com a main em estados e dados comparáveis. Nas exclusivas da v2, comparar com componentes equivalentes da main. Verificar desktop e celular, claro/escuro, teclado, zoom de 200%, formulários, menu e fluxos funcionais. Registrar resultado por rota em texto com diferenças concretas, passos e gravidade.
- SEC prepara a revisão e, sobre a candidata estável, verifica defensivamente autenticação, autorização, exposição de dados e comportamento dos campos, galeria, relatório e PDF. Identificar a versão exata revisada e registrar achados e evidências em texto.

### 5. Entrega local · PO

- Consolidar os resultados, encaminhar ajustes ao responsável e validar a candidata final pelas evidências e regressões. Deixar a aplicação pronta para avaliação do usuário na pasta indicada, com os comandos e o endereço local confirmados. Push e implantação ficam fora desta etapa.

# Execução rastreável

## M1 · Fundação (concluído e entregue)

### T1 · Backend: matriz de perfis e contratos
- [x] Documentar rota, método, sessão, CSRF e permissão por ação.
- [x] Distinguir consulta pessoal, exportação pessoal e correção de unificação.
- [x] Preservar formato de sessão compatível e negar ações não autorizadas no servidor.
Verificação: testes positivos/negativos de permissões; visitante, três perfis e contas antigas. Dependência: nenhuma. Arquivos: AuthService, política de permissões/rotas, contrato API e testes, em fatias separadas.

### T2 · Backend: migração e demonstração isolada
- [x] Banco vazio e upgrade da versão 004 convergem para o esquema novo.
- [x] Reaplicar migrações preserva estado; usuários antigos não ganham privilégios.
- [x] Fixtures sintéticas cobrem perfis e não alteram banco operacional.
Verificação: comparação de esquema, integridade/chaves estrangeiras, repetição e permissões antes/depois. Dependência: T1. Arquivos: migração incremental, fixtures e teste dedicado.

### T3 · Backend: runtime e CI
- [x] Conferir PHP estável oficial, fixar versão testada e extensões necessárias.
- [x] Alinhar execução local reproduzível e CI.
- [x] Executar lint, PHP, Node, HTTP e concorrência e registrar falhas/limitações.
Verificação: comandos e saídas identificados por versão; primeira execução remota será verificada após push. Dependência: T1/T2 para suíte final. Arquivos: workflow, composer e documentação operacional.

### T4 · Frontend: compatibilidade de autorização
- [x] Conferir contrato com Backend e ajustar apenas controles afetados.
- [x] Exportação pessoal permanece desmarcada e indisponível sem permissão específica.
- [x] Testes Node e verificações pertinentes de teclado passam.
Verificação: cenários de agente/gestor/admin e contrato de sessão; registrar quando nenhuma mudança for necessária. Dependência: T1. Arquivos: cliente de sessão, controles afetados e testes.

### Checkpoint M1 · SEC e PO
- [x] SEC revisou entrega concreta; achados impeditivos corrigidos e retestados.
- [x] PO revisou diff e confirmou critérios e regressões.
- [x] Evidência e progresso atualizados em agents.md.
- [x] Commit do marco e push para origin/v2-test; CI remota aprovada em 3872328 (run 48200647746).

## Próximos marcos
- [ ] M2: A1 e regressões do relato público.
- [ ] M3: A2/A5, fila, alertas, contas e repasse.
- [ ] M4: A3, saúde, matilhas e unificação.
- [ ] M5: A4, indicadores e PDF reconciliados.
- [ ] M6: A1–A6 e candidata instalável.

Detalhar cada próximo marco em tarefas pequenas antes de iniciá-lo. Não interpretar estes itens como implementados.

## M2 · Relato público (software validado · aceite de campo pendente)

### T5 · Backend: sessão e fotos
- [x] Sessão pública criada somente quando necessária; controles de cotas e privacidade preservados.
- [x] Orientação EXIF normalizada, até cinco fotos reencodadas WebP em armazenamento privado.
- [x] Testes de uploads, sessão e integridade passam no runtime alvo.
Dependência: M1. Responsável: Backend. Arquivos: serviços de sessão/upload e testes em fatias separadas.

### T6 · Frontend: contato e conclusão acessível
- [x] Finalidade e repasse institucional explicados antes do envio; dados pessoais opcionais.
- [x] Mordedura sem contato e com telefone sintético concluem com protocolo.
- [x] Sucesso anunciado e foco útil, teclado e tela estreita verificados.
Dependência: M1 e contrato T5. Responsável: Frontend. Arquivos: formulário público, mensagens e testes.

### T7 · Integração: localização e repetição
- [x] GPS recusado permite mapa manual e busca local, respeitando município.
- [x] Resposta perdida e reenvio da mesma chave preservam protocolo único e fotos.
- [x] Equipe consulta o relato completo pelo protocolo; regressões passam.
Dependência: T5/T6. Responsáveis: Backend/Frontend; validação QA/PO.

### Checkpoint M2
- [x] SEC revisa snapshot integrado, correções retestadas.
- [x] QA entrega matriz A1 com evidência e limitações de aparelho real separadas.
- [x] Entrega de software publicada em `origin/v2-test` no commit `7a4cb46`, com [CI aprovada](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48278516283).
- [ ] Aceite integral A1 pendente de GPS em aparelho real e verificação com leitor de tela.

## Continuidade autorizada
O solicitante determinou em 09/12/2026 continuar até esgotar os marcos. Prosseguir M2 → M3 → M4 → M5 → M6 automaticamente após cada revisão, sem pedir autorização para continuar. Não considerar critérios físicos, homologação municipal ou implantação em produção verificados sem evidência. Dependências externas permanecem explícitas enquanto todo trabalho executável continua.

## M3 · Operação da fila (preparado; execução após checkpoint M2)

### T8 · Contas e autorização
- [ ] Administrador cria/desativa contas e altera perfil; usuários trocam a própria senha.
- [ ] Visitante/agente/gestor não administram contas; alterações afetam sessões existentes.
- [ ] Recuperação administrativa documentada e testada sem ampliar privilégios implicitamente.
Responsável Backend + Frontend; API primeiro, UI em seguida. Verificação: matriz HTTP negativa/positiva e fluxo UI A5. Dependência M1/M2 entregue. Fatias: serviço/rotas/testes, depois controles e formulários.

### T9 · Catálogo e eventos de status
- [ ] Status configuráveis indicam categoria aberto/fechado e preservam significado histórico ao renomear/desativar.
- [ ] Transição entre categorias registra autor e instante UTC; repetir fechamento não gera evento.
- [ ] Reabertura preserva fechamento anterior e controle de versão recusa conflito.
Responsável Backend + Frontend. Verificação: transições e concorrência por API, fluxo UI A2 e fonte rastreável para A4. Dependência T8. Fatias: migração/eventos/testes, depois catálogo/UI.

### T10 · Leitura global e alertas individuais
- [ ] Dois agentes abrindo o caso preservam primeiro leitor/data; fila compartilha leitura.
- [ ] Alertas de agressão têm destinatário e ciência próprios; ler caso não lê alertas alheios nem fecha caso.
- [ ] Contagem, marcar lido/não lido e lote respeitam destinatário e concorrência.
Responsável Backend + Frontend. Verificação: duas sessões HTTP/browser A2. Dependência T8/T9. Fatias: persistência/serviço/testes, depois controles de fila/alertas.

### T11 · Repasse e autoria de exportação
- [ ] Repasse explícito registra instituição destinatária, finalidade, protocolo, autor/data e referência ao contato.
- [ ] Agente consulta/encaminha, mas não exporta dados pessoais; gestor/admin optam explicitamente pela exportação.
- [ ] Exportação pessoal registra autoria sem copiar contato para logs; exportação padrão omite dados pessoais.
Responsável Backend + Frontend. Verificação: A5 UI/API, logs e auditoria; nenhum envio automático externo. Dependência T8. Fatias: serviço/contrato/testes, depois detalhe/relatório.

### Checkpoint M3
- [ ] SEC aprova snapshot integrado e retesta achados.
- [ ] QA/PO validam A2/A5 com duas sessões e regressões M1/M2.
- [ ] PO registra evidência, commit/push origin/v2-test e CI aprovada antes de M4.

## M4 · Animais, saúde e galeria (preparado; depende de M2/M3)

### T12 · Saúde e matilhas
- [ ] Avaliações/lesões pertencem à ocorrência; vacinação/castração/ataque complementam o animal.
- [ ] Três perfis usam Saúde; gerir membros de matilha não unifica animais nem ocorrências.
- [ ] Versões, permissões e auditoria protegem atualização e desativação.
Responsáveis Backend/Frontend. Fatias: migração/serviço/testes de saúde; serviço/testes de matilhas; UI de cada módulo. Verificação A3 e matriz de perfis.

### T13 · Galeria e prévia integral
- [ ] Galeria paginada e filtrada permite comparar fotos lado a lado.
- [ ] Prévia mostra destino, origens e todos os protocolos, incluindo os sem foto.
- [ ] Divergências de atributos e matilhas exigem resolução explícita.
Responsáveis Backend/Frontend. Verificação A3 com animais de cinco e duas ocorrências; prévia resolve vínculos no servidor. Dependência T12.

### T14 · Unificação e correção
- [ ] Confirmação revalida versão/prévia e move todas as ocorrências atomicamente.
- [ ] Protocolos, fotos, coordenadas, avaliações e histórico permanecem íntegros.
- [ ] Cancelamento, conflito concorrente e correção posterior auditada passam.
Responsáveis Backend/Frontend. Verificação API/UI A3, integridade SQLite/arquivos e permissões de correção. Dependência T13.

### Checkpoint M4
- [ ] SEC/QA/PO aprovam A3 e regressões; evidência identifica snapshot e ambiente.
- [ ] Commit/push origin/v2-test e CI aprovada.

## M5 · Indicadores e relatórios (preparado; depende de M3/M4)

### T15 · Métricas e seleção comum
- [ ] Aplicar a decisão de registrar dados em GMT−3. Validar persistência e filtros de dia/mês com dados legados em UTC. Backend recebeu a divergência observada em `8233bba`.
- [ ] Registradas por registro e fechadas por transição usam mês civil America/Sao_Paulo.
- [ ] Reaberturas preservam fechamento histórico; mesmo protocolo conta uma vez por mês de fechamento.
- [ ] Tela/lista/PDF usam seleção autorizada reconciliável, inclusive período vazio e bairro indeterminado.
Responsável Backend. Fatias: consulta/eventos/testes; seleção de relatórios/testes. Verificação A4 com novembro/dezembro/janeiro e virada UTC/local.

### T16 · Visualizações e PDF
- [ ] Séries, gráficos por bairro/tipo/porte/status e mapas de pontos/calor identificam métrica/período/fuso.
- [ ] Campos, totais, paginação, filtros, mapa e fotos opcionais funcionam no PDF.
- [ ] Dados pessoais continuam opt-in autorizado e auditado; totais reconciliam com protocolos.
Responsáveis Backend/Frontend. Fatias: dashboard; filtros/gráficos; PDF. Verificação A4 UI/API/PDF e teclado/tela estreita. Dependência T15.

### T17 · Capacidade
- [x] Ensaio sintético documenta 10 mil ocorrências, 10 sessões, hardware, fotos/PDF, espera e erros.
- [x] Dez sessões usam a mesma instância de ensaio e o mesmo SQLite (WAL + busy_timeout). O orquestrador verifica a saída de cada processo, a quantidade esperada de amostras e a contagem exata de erros antes de aprovar (corrigido em `1587ab5`).
- [x] Medir p95 lista/indicadores versus alvo 2 s e PDF versus 10 s dentro das cotas — **APROVADO** (commit `23445f8`, merge `804e6b1`): p95 PDF 0.19–0.26 s (meta 10 s), 0% erros, 200/200 amostras por cenário, lista/indicadores p95 ≤ 2 s.
- [x] QA final validou em `a0f267f`/`280944f`: p95 PDF 0.087–0.484 s, 0% erros, 1400 amostras.
Responsáveis Backend e QA. Dependência T15/T16. Verificação relatório reprodutível e dados isolados. **Código mesclado em `804e6b1`; validação QA APROVADA.**

- Benchmark atual: cotas elevadas e bloqueio exclusivo durante a geração. Backend deve repetir via HTTP com cotas efetivas e medir espera, p95 e erros. A CI exclui o benchmark.

QA independente em `8233bba`. QA obteve 1.400 amostras completas e zero erros de operação em cada ensaio. O PDF completo teve p95 de 10,249 s com cotas ampliadas (alvo de 10 s) e 0,217 s com cotas padrão e PDFs de 74 registros e 33 fotos. O ensaio mediu serviços locais. Carga próxima das cotas, repetibilidade e medição via HTTP seguem abertas.

### Checkpoint M5
- [ ] SEC/QA/PO aprovam A4, reconciliação e desempenho medido.
- [ ] Commit/push origin/v2-test e CI aprovada.

## M6 · Candidata instalável (preparado; depende de M2–M5)

### T18 · Instalação e operação
- [x] Instalação Linux limpa reproduzível com PHP CLI/FPM verificado e HTTPS de ensaio (corrigido em `486d6c0`: PHP_BIN/Composer canônicos, migrações/admin como PHP-FPM, storage privado, sem fallback `/tmp`).
- [x] Banco vazio, primeiro administrador, migrações e armazenamento privado verificados; reinício preserva operação.
- [ ] Atualização/reversão, espaço em disco e monitoramento/alerta de backup documentados e exercitados.
Responsável Backend, PO documentação raiz. Verificação A6 em ambiente de ensaio explicitamente identificado; não implantar produção por inferência. **Código mesclado em `804e6b1`; SEC confirmou as duas correções originais. Aprovação retida até corrigir o provisionamento de subdiretórios e antecipar a verificação dos arquivos auxiliares do SQLite.**

### T19 · Backup e restauração
- [x] Backup consistente de SQLite/fotos com acesso restrito e cópia pré-atualização.
- [x] Restaurar em destino vazio, verificar integridade e fotos por amostra (corrigido em `c170315`: valida backup de fotos antes de copiar, evita banco parcial que bloqueia retry; teste `restore_preflight_test.py` adicionado).
- Evidência local do PO em `8233bba`: `python3 backend/tests/restore_preflight_test.py` passou.
- [ ] Medir perda/tempo contra alvos 24 h/4 h e identificar dependência de destino externo.
Responsáveis Backend/QA. Verificação A6, falha de backup e recuperação. Dependência T18. **Código mesclado em `804e6b1`; validação em hospedagem pendente.**

### T20 · Aceite integrado e demonstração
- [ ] Repetir A1–A5 na candidata; executar acessibilidade, carga e restauração A6.
- [ ] Registrar GPS físico, leitor de tela e demais critérios externos com resultado real ou pendência explícita.
- [ ] Preparar contas sintéticas e roteiro municipal; versão, evidências e falhas impeditivas consolidadas.
Responsáveis QA/SEC/PO. Dependência T18/T19. Não confundir aceite técnico com parecer municipal nem ambiente local com VPS de produção.

### Checkpoint M6
- [ ] Todos os recursos essenciais verificados e falhas impeditivas resolvidas.
- [ ] SEC/QA/PO aprovam candidata e documentam qualquer dependência externa ainda aberta.
- [ ] Commit/push origin/v2-test, CI aprovada e evidência de instalação/restauração entregue.
- [ ] Encerrar apenas quando critérios do marco estiverem satisfeitos; se depender do usuário/Secretaria, identificar precisamente o que falta sem declarar aceite fictício.

## ALT · Alterações de interface e relatórios (espec. /home/csk/OpenBot/Shared/Transfers/b004d859-4dcb-4944-8e11-5ca76dc8359d/spec-alterações.md)

### ALT-00 · Especificação local
- [x] Documento local contém requisitos, critérios de aceite, decisões e marcos.
- [x] ALT-00 validado. A branch local `docs/alt-00` contém a especificação no commit `15d6bf0eaabd5066c329501b9c4bc1fd8188c06a`. A cópia versionada confere com o arquivo compartilhado e registra as quatro decisões do solicitante.

### ALT-01 · Estrutura única + base visual (CONCLUÍDO)
- [x] Compositor único, tokens compartilhados, hierarquia de tela, regressão completa
- [x] Push: `fa97136`, CI [48666354500](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48666354500)

### ALT-03 · Galeria animal (INTEGRAÇÃO ABERTA)
- [x] Frontend: grid paginado, proveniência, fallback, lightbox acessível (`f9d83e3`)
- [ ] Integrar e validar a API paginada `GET /api/animais/{id}/fotos?pagina=&limite=`. A implementação local `18485bd` está fora do histórico de `v2-test`. Conferir permissões, dados mínimos e proveniência após unificação e correção.
- [x] Push do frontend: `3cd29ee`, CI [48666396830](https://github.com/GustavoCSK/VigiRaiva/actions/runs/48666396830)

### ALT-02 · Painel operacional (PENDENTE)
- [ ] Separar os filtros públicos dos filtros operacionais e validar os predicados de período e pendência em comum.
- [ ] Backend: contadores agregados por período (total + `andamento='pendente'`) + lista paginada pendentes ordenada por `enviada_em` ASC
- [ ] Backend: contrato de filtros normalizado (America/Sao_Paulo, fim inclusivo → exclusivo next-day)
- [ ] Frontend: dois cards (total, pendentes) + lista paginada + botão seletor de período na home do servidor
- [ ] Dependência: ALT-01 estável

### ALT-04 · Resumo do período em Relatórios (PENDENTE)
- [ ] Alinhar o escopo das agregações e da prévia com os filtros aceitos e minimizar os dados enviados ao mapa.
- [ ] Backend: contrato de filtros compartilhado → agregações (geral, série, classificação, territorial, animais) + mapa de calor (pontos + concentração local, sem tile externo)
- [ ] Backend: paginação de registros detalhados com fotos por expansão
- [ ] Frontend: categorias retráteis (acordeões teclado), gráficos SVG + mapa local, estado vazio explicado, falha parcial por categoria
- [ ] Dependência: ALT-01 estável

### ALT-05 · Seleção uniforme + exportação PDF (AC-06/07 ABERTOS)
- [ ] A revisão estática identificou divergência entre a autorização de dados pessoais e as opções usadas pelo gerador. Backend recebeu a correção para validar e autorizar as mesmas opções consumidas pelo PDF. A revisão defensiva de SEC foi reenfileirada após interrupção.
- [ ] Corrigir PDF com campos desmarcados, totais exibidos sem seleção de resumo, mapa de pontos no lugar da camada de calor e datas em UTC. PO confirmou campos extras em PDFs de resumo e mapa no commit `8233bba`.
- [ ] Usar os filtros do último resumo válido na exportação. Conferir voltar/cancelar, sincronização de grupos e bloqueio de exportação se a análise falhar.
- [ ] Backend: catálogo único de seções/itens exportáveis (IDs estáveis, validação servidor), reutilizar `SelectionService`/`ReportService`/`SimplePdf`
- [ ] Backend: exportação respeita seleção, filtros, opt-in dados pessoais, limites de exportação, rejeição explícita de excedentes
- [ ] Frontend: componente visual único (checkbox 20×20, alvo 44×44, não-cor), hierarquia grupos/itens, estado intermediário, "Selecionar todos"/"Limpar" (dados pessoais nunca por ação global)
- [ ] Frontend: fluxo Resumo → Seleção (voltar/cancelar) → Gerar PDF (progresso, anti-duplo, preserva escolhas em falha)
- [ ] Dependência: ALT-04 (catálogo de conteúdo da análise)

### ALT-06 · Acabamento integrado + regressão (CONCLUÍDO)
- [x] Backend: SEC-02/03 corrigidos (PermissionPolicy unificada, ator obrigatório, flags forjadas ignoradas, campos explícitos) + prévia minimizada + calor agregado por bairro + regressões PDF/período (`55217f3`, `a507d43`, `2855b1f` integrados via `34bbf3c`)
- [x] Frontend: classificações completas na prévia + mapa de calor por bairro com legenda (`09a9288`, `1461d71`), skip links duplicados removidos (`dde3dda`), fallback mapa municipal (`4dc784b`) integrados via `857a8c2`
- [x] Candidata integrada `857a8c2` em `v2-test` com CI verde: https://github.com/GustavoCSK/VigiRaiva/actions/runs/49171367119
- [x] Testes automatizados: Backend 30/30 + 86/86 + 15/15 + 20/20 + auth/merge/upload/galeria OK; Frontend 56/56
- [x] **SEC sign-off final incondicional** (13/12/2026): SEC-02/03 resolvidos, prévia minimizada verificada, heatmap parity AC-05, sem bloqueadores
- [x] **QA integrado APROVADO** (13/12/2026): 231+ verificações automatizadas passam, AC-01–07 e RNF-01–09 totalmente verificados, M5 T17 capacidade APROVADO (p95 PDF 0.087–0.484s, 0% erros, 1400 amostras), validação manual (shared composer 16 rotas, teclado, zoom 200%, PDF paridade 4 combinações, GMT-3)
- [ ] Validações de campo ainda abertas (explicitamente fora de escopo): GPS real, leitor de tela real, recuperação VPS hospedada, homologação municipal
- Dependência: ALT-02, ALT-03, ALT-05 (todas verificadas)

## Fidelidade visual à main · 14/12/2026

- [ ] Frontend conclui e verifica área pública e cadastro.
- [ ] Frontend conclui e verifica painel e páginas exclusivas da v2.
- [ ] Backend valida contratos, build e execução local com dados sintéticos.
- [ ] QA entrega comparação por rota e regressões da candidata estável.
- [ ] SEC entrega revisão defensiva da mesma candidata.
- [ ] PO verifica a candidata e disponibiliza para avaliação local do usuário.

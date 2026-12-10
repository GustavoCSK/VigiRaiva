# VigiRaiva · Plano de desenvolvimento para validação pela Vigilância

**Resultado esperado.** Entregar à Secretaria uma versão instalável em VPS Linux na qual cidadão, agente, gestor e administrador consigam executar o ciclo completo com dados de demonstração. Todos os recursos solicitados integram a primeira versão. A validação municipal ocorre depois do aceite técnico.

**Ponto de partida.** Desenvolver sobre `v2-test` (`c5b2583` na comparação) e adaptar as funções da `main` (`f649519`). Nenhuma versão está em uso. Preparar instalação com banco vazio, migrações versionadas e demonstração sintética isolada. Dispensar a importação de acervo entre branches. Este plano consolida as decisões de 08/12/2026 e prevalece para o novo escopo onde a comparação ou a especificação anterior apresenta alternativas. [Comparação das branches](ARQUITETURA.md) · [Especificação e critérios anteriores](spec.md)

## Regras de negócio

| ID | Regra |
| --- | --- |
| RN01 | O cidadão registra avistamento ou mordedura sem login. Em mordeduras, pode fornecer contato para retorno e repasse à equipe responsável. O envio e o protocolo funcionam com todos os campos pessoais vazios. Preservar nome, telefone e CPF opcionais já previstos na especificação. Na interface, explicar a finalidade antes do envio. |
| RN02 | Cada ocorrência tem protocolo imutável. Repetir o mesmo envio com a mesma chave e conteúdo devolve o protocolo original. Campos, posição e fotos pertencem à ocorrência, inclusive depois de unificar animais. |
| RN03 | A primeira abertura da ocorrência registra quem leu e quando. A leitura vale para toda a equipe e independe do andamento. Alertas de agressão têm destinatário individual e ciência própria. Ler um alerta não fecha o caso. Abrir um caso não marca automaticamente os alertas dos colegas. |
| RN04 | Registrar, fechar e reabrir são eventos datados. Usar o mês civil de Canoinhas (America/Sao_Paulo). *Registradas* conta protocolos distintos pelo instante do registro. *Fechadas* conta protocolos distintos com transição para fechado no mês. Um caso registrado em novembro e fechado em dezembro entra em métricas e meses diferentes. |
| RN05 | Convenção proposta para reaberturas: preservar os fechamentos históricos. Dois fechamentos do mesmo protocolo no mesmo mês contam uma ocorrência fechada naquele mês. Se houver reabertura e novo fechamento em outro mês, o protocolo conta também nesse outro mês. Somar os meses mede atividade mensal e pode repetir protocolos no ano. Fechar um caso já fechado não cria novo evento. |
| RN06 | Status configuráveis devem indicar se representam caso aberto ou fechado. Só a travessia entre essas categorias altera a métrica de fechamento. Registrar autor, instante e categorias da transição. Renomear ou desativar um status mantém o histórico interpretável. A opção estatística antiga da main não oculta entradas ou fechamentos dos dois indicadores. |
| RN07 | As fotos selecionam os animais candidatos. Antes de confirmar, exibir destino, origens e todos os protocolos afetados, inclusive os sem foto. Unificar move todas as ocorrências dos animais de origem em uma transação, preservando protocolos, arquivos, coordenadas, avaliações e andamentos. Resolver atributos e vínculos de matilha divergentes explicitamente. Correção auditada e conflito de versão protegem alterações posteriores. |
| RN08 | Saúde mantém avaliações e lesões por ocorrência e complementações do animal no respectivo cadastro. Matilha agrupa animais. Participar da mesma matilha não altera a identidade do animal nem associa automaticamente as ocorrências. |
| RN09 | Existem três perfis internos: agente, gestor e administrador. Autorizar no servidor cada operação e cada saída com dados pessoais. Repasse é uma ação explícita de atendimento. Fotos públicas recebidas, dados pessoais e relatórios detalhados ficam em área privada. |
| RN10 | Validar a posição pelo polígono municipal. Distinguir bairro determinado, ambíguo e sem cobertura e preservar correção manual. Aceitar até cinco fotos por envio, normalizar a orientação, reencodar em WebP e guardar no banco o caminho relativo. |

### Distribuição proposta dos três perfis

Os nomes dos perfis foram definidos pelo solicitante. A distribuição abaixo permite implementar e testar a primeira versão. A Secretaria poderá revisar os poderes por ação após a demonstração.

| Ação | Agente | Gestor | Administrador |
| --- | --- | --- | --- |
| Registrar em campo, triar, ler, fechar/reabrir, receber alertas, manter avaliações e matilhas | Sim | Sim | Sim |
| Consultar contato e registrar repasse para atendimento | Sim | Sim | Sim |
| Ver galeria, selecionar fotos e confirmar unificação com prévia dos vínculos | Sim | Sim | Sim |
| Corrigir unificação, gerir catálogo de status e desativar matilhas | — | Sim | Sim |
| Consultar indicadores, mapa e gerar PDF sem contato | Sim | Sim | Sim |
| Exportar dados pessoais com seleção explícita e registro de autoria | — | Sim | Sim |
| Criar e desativar usuários, trocar perfis e recuperar acesso administrativo | — | — | Sim |

Proposta para **repasse de contato**: permitir à equipe autorizada consultar o contato e registrar destinatário institucional, finalidade, protocolo, autor e data do encaminhamento. O histórico guarda a referência ao contato e evita repetir telefone ou CPF em texto livre. O fluxo inicial prevê entrega pelo canal institucional da equipe. Envio automático por e-mail, WhatsApp ou a terceiros exigiria definir destinatário e canal com a Secretaria.

## Requisitos funcionais

| ID | Comportamento a entregar | Origem e trabalho |
| --- | --- | --- |
| F01 | Formulários públicos, GPS, mapa manual, busca local, fotos e protocolo idempotente, com contato opcional em mordeduras. | Preservar território, busca e envio da v2-test. Adaptar sessão pública sob demanda e orientação EXIF da main. |
| F02 | Login, logout, troca de senha, administração de contas e três perfis com autorização por ação. | Adaptar gestão de usuários e rotas declarativas da main às verificações da v2-test. Aplicar desativação e mudança de perfil às sessões existentes. |
| F03 | Cadastro interno, lista filtrada, detalhe, leitura global, alteração de status, fechamento, reabertura e histórico. | Estender StaffService, o painel e as migrações da v2-test com o catálogo administrável da main. |
| F04 | Alertas individuais de agressão com contagem, leitura, retorno a não lido e leitura em lote por destinatário. | Adaptar AlertaService e telas da main. Persistir um alerta por evento e uma ciência por usuário. |
| F05 | Aba Saúde, complementações de vacinação/castração/ataque, gestão de animais e cadastro, edição e consulta dos membros de matilhas. | Adaptar os módulos da main e manter as versões e auditoria da v2-test. Disponibilizar Saúde nos três perfis. |
| F06 | Galeria paginada com filtros, fotos lado a lado, prévia por animal, unificação integral e correção. | Adaptar a galeria da main sobre AnimalService da v2-test. A API resolve os vínculos completos no servidor e revalida a prévia ao confirmar. |
| F07 | Painel com séries de registradas e fechadas, detalhamento por tipo, filtros de período e mapas de pontos e de calor. | Estender AnalyticsService a partir do histórico de transições. Exibir a métrica, o período e o fuso usados. |
| F08 | Tela e PDF com gráficos por bairro, tipo, porte e status, campos selecionáveis, totais, paginação, filtros, mapa e fotos opcionais. | Adaptar os gráficos da main usando os filtros e limites da v2-test. Selecionar a métrica antes de aplicar o período. Exibir separadamente a contagem de casos sem bairro determinado. |
| F09 | Consultar contato, registrar repasse e distinguir exportações com e sem dados pessoais. | Estender detalhe, auditoria e testes de permissões da v2-test. Relatório inicia com contato desmarcado. |

## Requisitos não funcionais

| ID | Requisito e forma de verificação |
| --- | --- |
| NF01 · Acesso e privacidade | Testar a matriz pela API com os três perfis e como visitante. Sessão só quando necessária, cookies seguros em HTTPS, CSRF em mutações internas, cotas persistentes e logs sem campos pessoais. Verificar recusa de download direto de banco, fotos e backups. Avaliar Turnstile configurável com chaves de teste, mantendo cotas locais e aviso ao cidadão quando ativado. |
| NF02 · Integridade | Usar transações SQLite, chaves estrangeiras, controle de versão e reconciliação de WebP. Exercitar reenvio simultâneo, atualização concorrente e interrupção durante gravação. Exigir ausência de protocolos duplicados, alterações parciais e referências quebradas após recuperação. |
| NF03 · Acessibilidade e campo | Exercitar envio, triagem, galeria e PDF em tela estreita e desktop. Completar a operação por teclado, validar foco e erros com leitor de tela e testar GPS concedido e recusado em aparelho real. Registrar dispositivo, navegador e resultado. |
| NF04 · Capacidade | Como carga inicial de ensaio, propor 10 mil ocorrências sintéticas, 10 sessões simultâneas, p95 até 2 s para lista e indicadores e até 10 s para PDF dentro das cotas. Registrar hardware, volume de fotos, tamanho do PDF, espera pelo bloqueio e taxa de erros. Ajustar os alvos após medir o VPS e conhecer o volume municipal. |
| NF05 · Runtime e implantação | Usar VPS Linux, HTTPS, PHP-FPM e a versão estável mais recente de PHP com o último patch disponível. Em 08/12/2026 a página oficial lista 8.6.0. Reconsultar no preparo de cada release, fixar a versão testada e verificar CLI, FPM, PDO SQLite, GD/WebP, fileinfo e EXIF. Replicar a versão na CI e no ambiente de ensaio. [Distribuições](https://www.php.net/downloads.php) · [Suporte oficial](https://www.php.net/supported-versions.php) |
| NF06 · Continuidade | Propor cópia diária fora do VPS, com acesso restrito e cópia extra antes de atualizar. Preservar SQLite e fotos no mesmo ponto de consistência. Restaurar em destino vazio, verificar integridade e abrir fotos por amostra. Medir perda máxima e tempo de recuperação. Alvos iniciais propostos: até 24 h de perda e até 4 h para restaurar. |
| NF07 · Entrega verificável | CI por alteração com lint PHP, testes PHP/Node, HTTP e concorrência. Identificar versão e cenário em cada evidência. Ensaiar instalação limpa, atualização, reversão, espaço em disco, alerta de falha de backup e verificação de correções de segurança de PHP, SO e dependências. |

## Objetivos rastreáveis e aceite

Cada linha liga um resultado para o usuário às regras, aos requisitos, ao marco que o entrega e à prova que a equipe deve guardar. Registrar o commit, o ambiente, o resultado e o caminho da evidência antes de marcar um objetivo concluído. Os cenários abaixo são critérios planejados, com cobertura complementar dos CA01–CA21 de spec.md.

| Objetivo | Regras e requisitos | Marco | Prova de aceite |
| --- | --- | --- | --- |
| G1 · Cidadão conclui o relato mesmo após perda de conexão | RN01, RN02, RN10 · F01 · NF01–03 | M2 | A1. Enviar mordedura sem contato e outra com telefone, recusar GPS e marcar manualmente. Perder a resposta e reenviar a mesma chave. Conferir um protocolo por relato e fotos orientadas. Repetir em aparelho real com GPS concedido. CA01–04, CA13, CA17–19. |
| G2 · Equipe compartilha triagem e cada agente controla seus alertas | RN03, RN06, RN09 · F02–04 · NF01–02 | M3 | A2. Dois agentes abrem o mesmo caso. O primeiro leitor permanece, a fila de ambos atualiza e a ciência do alerta de um preserva a do outro. Alterar status e conferir histórico. CA08–09, CA15. |
| G3 · Animais são identificados sem perder ocorrências ou avaliações | RN02, RN07–08 · F05–06 · NF02–03 | M4 | A3. Selecionar uma foto de A com cinco ocorrências e uma de B com duas. Confirmar sete protocolos no destino, inclusive os sem foto. Conferir avaliação, matilha, arquivos e histórico. Testar cancelamento, conflito simultâneo e correção posterior. CA05–07, CA18. |
| G4 · Gestão reconcilia números da tela e do PDF | RN04–06, RN10 · F07–08 · NF04 | M5 | A4. Registrar em 30/11, fechar em 01/12, reabrir e fechar em dezembro e novamente em janeiro. Esperar uma registrada em novembro e uma fechada em cada um dos dois meses seguintes. Incluir caso na virada do fuso, caso sem bairro e filtro vazio. Conferir protocolos, tabela, gráficos, PDF e camadas do mapa. CA10–12. |
| G5 · Contato chega ao atendimento com acesso rastreável | RN01, RN09 · F02, F09 · NF01 | M3 | A5. Administrador cria usuários dos três perfis. Agente registra encaminhamento de contato sintético e consulta a ocorrência. Sua exportação pessoal é recusada. Gestor realiza exportação explícita. Visitante e conta desativada têm acesso recusado. Conferir autoria e ausência de contato nos logs. CA02, CA12, CA14. |
| G6 · TI consegue instalar, atualizar e recuperar o sistema | RN02, RN10 · F01–09 · NF01–07 | M6 | A6. Em Linux limpo, instalar a release, criar o primeiro administrador, percorrer A1–A5, reiniciar serviços, atualizar e restaurar banco e fotos. Anexar resultados da carga, acessibilidade, backup e reversão. CA16, CA19–21. |

## Sequência de desenvolvimento e dependências

| Marco | Trabalho executável | Condição de saída |
| --- | --- | --- |
| M1 · Fundação | Backend e operação partem da v2-test, registram contratos de rotas e matriz de perfis, ajustam CI/runtime, criam migrações incrementais e dados sintéticos. Mapear usuários com permissões antigas sem elevar privilégios automaticamente. | Banco novo e banco de teste na versão anterior chegam ao mesmo esquema. Reaplicar migrações mantém o estado. Testes da base passam na versão PHP alvo. |
| M2 · Relato público | Após M1, backend e frontend separam sessão pública, adaptam orientação de fotos e validam todos os meios de localização e contato. | A1 demonstrado do formulário até a consulta do protocolo pela equipe. |
| M3 · Operação da fila | Após M1, implementar contas, autorização, repasse, catálogo de status, eventos de fechamento e alertas individuais. Usar horário do servidor e persistir instantes em UTC. Testar com dois agentes simultâneos. | A2 e A5 passam pela UI e API. O histórico oferece a fonte dos indicadores de M5. |
| M4 · Animais, saúde e galeria | Sobre os perfis de M3 e as fotos de M2, adicionar avaliações e matilhas. Entregar prévia completa, transação e correção de unificação. | A3 passa, inclusive para ocorrência sem foto e animal com matilha divergente. |
| M5 · Indicadores e relatórios | Após M3, implementar consultas das duas métricas e usar a mesma seleção autorizada em tabela, gráficos e PDF. Concluir integração com as fotos de M4 e ensaio de carga. | A4 passa e cada agregado reconcilia com a lista de protocolos que o compõe. |
| M6 · Candidata à validação | Integrar M2–M5. Operação prepara instalação reproduzível, configuração do servidor web, monitoramento, atualização e retorno à versão anterior. QA executa A1–A6 em Linux equivalente ao VPS e prepara contas e roteiro para a Secretaria. | Versão identificada, todos os recursos essenciais utilizáveis, evidências dos seis objetivos, falhas impeditivas resolvidas e restauração demonstrada. Entregar acesso de demonstração e registrar parecer posterior da Secretaria. |

**Pronta para apresentar** significa que a equipe técnica já realizou os fluxos completos com dados sintéticos e consegue repetir a instalação. A escolha de provedor, domínio e tamanho do VPS pode ocorrer durante o desenvolvimento. **Entrada em produção** exige repetir instalação, HTTPS, medição de carga e restauração no VPS escolhido, além de obter o aceite da Secretaria sobre fluxos, perfis, contato, identidade visual e uso da malha territorial. Registrar o resultado de campo dos critérios CA03, CA16 e CA20 no ambiente correspondente.

### Evidência de aceite em 10/12/2026

- M5 T17 aguarda ensaio completo de 10 sessões sobre a mesma aplicação e base de ensaio. A medição com cópias individuais do SQLite caracteriza o desempenho isolado dos processos.
- M6 aguarda instalação limpa após a revisão do instalador e restauração que permita nova tentativa após uma falha. GPS em aparelho real, leitor de tela, recuperação em hospedagem e aceite municipal seguem pendentes.

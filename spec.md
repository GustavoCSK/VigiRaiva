# VigiRaiva — especificação funcional e arquitetura

Gerenciamento e georreferenciamento de cães errantes e ocorrências envolvendo cães em Canoinhas, Santa Catarina.

| Metadado | Valor |
| --- | --- |
| Status | Rascunho para validação |
| Versão | 0.1 |
| Data | 2026-11-28 |
| Fonte dos requisitos | Descrição fornecida pelo solicitante nesta conversa |
| Autoria | Elaboração técnica assistida por IA |
| Revisão | Responsável municipal a definir |

<a id="overview"></a>
## 1. Visão geral

O VigiRaiva recebe relatos de mordeduras e avistamentos de cães pela população e permite que servidores municipais organizem o atendimento e os cadastros dos animais. O sistema possui duas áreas de acesso, com páginas internas conforme cada tarefa. A área pública funciona em celular e computador. A área dos servidores reúne triagem, animais, indicadores, mapas e relatórios.

Os requisitos funcionais abaixo refletem a solicitação. As decisões técnicas estão identificadas como propostas e dependem de validação. Não foram encontrados arquivos existentes no diretório do projeto durante esta elaboração.

<a id="problem"></a>
## 2. Problema e objetivos

O município precisa reunir relatos localizados e reconhecer quando diferentes ocorrências se referem ao mesmo cão, preservando os registros de cada evento e permitindo acompanhamento pelos servidores.

**Exemplo ilustrativo.** Uma pessoa avista um cão e envia sua localização. Outra registra uma mordedura envolvendo o mesmo animal. O servidor associa os dois relatos ao cadastro do cão. Permanecem duas ocorrências, dois protocolos e um animal identificado.

### Objetivos verificáveis

| ID | Resultado esperado |
| --- | --- |
| RF01 | Oferecer as opções públicas “Fui mordido(a)” e “Avistei um cão”. |
| RF02 | Registrar os campos e comportamentos definidos no formulário público. |
| RF03 | Gerar um protocolo único por ocorrência e um identificador por cadastro de animal. |
| RF04 | Listar todas as ocorrências com foto, permitindo identificar relatos do mesmo cão. |
| RF05 | Complementar lesões, histórico de ataques, vacinação e castração. |
| RF06 | Controlar leitura e andamento, com descrição opcional. |
| RF07 | Exibir totais mensais de ocorrências, mordeduras e avistamentos. |
| RF08 | Exibir mapas de calor de ataques, avistamentos e ambos combinados. |
| RF09 | Gerar relatórios PDF com filtros consistentes com os dados cadastrados. |
| RF10 | Adotar a identidade visual das plataformas da Prefeitura de Canoinhas. |

### Condições de planejamento

O escopo entregue é uma especificação. Tecnologia, infraestrutura municipal, orçamento, prazo, volume de acessos e metas de desempenho ainda precisam de definição. As perguntas estão em [Questões em aberto](#questions). Recursos adicionais só entram no desenvolvimento após definição de escopo.

<a id="decisions"></a>
## 3. Decisões

| ID | Status | Decisão e justificativa | Detalhamento |
| --- | --- | --- | --- |
| <a id="d1"></a>D1 | Requisito confirmado | Duas áreas de acesso, pública e de servidores, para os públicos descritos. | [Navegação](#navigation) |
| <a id="d2"></a>D2 | Proposta | Separar ocorrência de animal, mantendo protocolos mesmo após associação de relatos. Exige tratamento explícito de cadastros duplicados. | [Modelo de dados](#data-model), [A2](#a2) |
| <a id="d3"></a>D3 | Proposta | Usar aplicação modular única com banco relacional e consultas geográficas. Simplifica implantação inicial e exige separação interna de responsabilidades. | [Componentes](#components), [A1](#a1) |
| <a id="d4"></a>D4 | Requisito confirmado | Solicitar GPS por padrão e oferecer marcação manual no mapa. | [Formulário](#public-form) |
| <a id="d5"></a>D5 | Proposta | Manter leitura por servidor independente do andamento compartilhado. | [Triagem](#workflow), [A3](#a3) |
| <a id="d6"></a>D6 | Proposta | Contar ocorrências por data de envio inicialmente e preservar seus pontos geográficos após unificação de animais. | [Indicadores](#analytics) |
| <a id="d7"></a>D7 | Proposta | Restringir dados pessoais, fotos e relatórios à área autenticada, com permissões verificadas no servidor. | [Acesso](#security) |

<a id="architecture"></a>
## 4. Arquitetura e requisitos detalhados

<a id="fig-architecture"></a>
```mermaid
flowchart LR
    subgraph Clientes
        Publico[Área pública]
        Equipe[Área dos servidores]
    end
    subgraph VigiRaiva
        API[Aplicação modular e API]
        Banco[(Banco relacional geográfico)]
        Fotos[(Armazenamento privado de fotos)]
        PDF[Gerador de PDF]
    end
    Mapas[Provedor de mapa base]
    Publico -->|HTTPS| API
    Equipe -->|HTTPS autenticado| API
    API -->|Ocorrências e animais| Banco
    API -->|Anexos autorizados| Fotos
    API -->|Dados filtrados| PDF
    Publico -->|Mapa base| Mapas
    Equipe -->|Mapa base| Mapas
```

*As duas áreas usam a mesma aplicação. O acesso a informações restritas é controlado pela API.*

<a id="navigation"></a>
### 4.1. Navegação e perfis

| Área | Página | Conteúdo e ações |
| --- | --- | --- |
| Pública | Entrada | Nome VigiRaiva e botões “Fui mordido(a)” e “Avistei um cão”. |
| Pública | Nova ocorrência | Formulário condicionado à opção escolhida. |
| Pública | Confirmação | Protocolo gerado e confirmação de recebimento. |
| Servidores | Acesso | Autenticação conforme mecanismo a definir. |
| Servidores | Início | Indicadores do mês e card de registros não lidos. |
| Servidores | Ocorrências | Lista paginada, filtros, fotos e acesso ao detalhe. |
| Servidores | Detalhe da ocorrência | Dados enviados, complementação, andamento e associação ao cão. |
| Servidores | Animais | Lista e cadastro individual com histórico e unificação de duplicados. |
| Servidores | Mapas | Camadas de calor e filtros. |
| Servidores | Relatórios | Filtros e exportação PDF. |

**Proposta de acesso público.** O envio dispensa conta. A área pública recebe relatos e mostra o protocolo resultante. Consulta posterior por protocolo depende de definição em [Q10](#q10).

<a id="public-form"></a>
### 4.2. Formulário público

| Campo | Valores ou comportamento | Obrigatoriedade proposta |
| --- | --- | --- |
| Tipo | “Mordedura” para “Fui mordido(a)”; “Avistamento” para “Avistei um cão” | Definido pela entrada escolhida |
| Fotos | Captura pela câmera ou seleção de arquivos, com prévia e remoção antes do envio | Opcional, validar em [Q1](#q1) |
| Localização | Latitude e longitude obtidas por GPS ou marcador no mapa | Obrigatória |
| Porte | Pequeno, médio ou grande | Obrigatório |
| Agressividade | Sim ou não, conforme relato | Obrigatória |
| Condição de saúde | Aparentemente saudável, emagrecido ou machucado | Obrigatória, seleção única proposta |
| Estava em grupo? | Sim ou não | Obrigatório |
| Quantos? | Número inteiro positivo quando “Estava em grupo?” for sim | Opcional por requisito |
| Nome | Dado pessoal disponível apenas em mordedura | Opcional |
| Telefone para contato | Dado pessoal disponível apenas em mordedura | Opcional |
| CPF | Dado pessoal disponível apenas em mordedura | Opcional |

A obrigatoriedade dos campos sem indicação expressa do solicitante é uma proposta de validação em [Q1](#q1). Cada dado pessoal pode ser omitido independentemente dos demais. O sistema deve aceitar uma mordedura sem identificação da pessoa.

#### Localização

1. Ao abrir o formulário, solicitar permissão de localização pelo navegador em conexão HTTPS.
2. Apresentar o ponto obtido e permitir sua correção pelo usuário, pois a posição atual pode diferir do local do evento.
3. Em caso de recusa, indisponibilidade ou erro, oferecer marcação manual sem perder os campos preenchidos.
4. Registrar a origem da coordenada e, quando disponibilizada, a precisão informada pelo GPS.
5. Mostrar o mapa inicialmente enquadrado em Canoinhas quando não houver posição válida.

A aceitação de pontos fora do município depende de [Q3](#q3). Rua, bairro e endereço aproximado podem auxiliar a busca, mas a coordenada é a referência geográfica persistida. A disponibilidade desses dados depende do provedor e da base territorial.

#### Regras de preenchimento e envio

- Campos de sim ou não exigem escolha explícita, evitando respostas assumidas.
- Ao mudar “Estava em grupo?” para não, limpar a quantidade oculta.
- Ao trocar mordedura por avistamento, remover dados pessoais da submissão e validar essa regra também na API.
- Validar CPF e telefone quando preenchidos, sem considerar validação de formato como comprovação de identidade.
- Manter o formulário preenchido após falha de envio e informar quais campos precisam de correção.
- Gerar o protocolo somente quando o registro estiver persistido. Repetir a mesma tentativa de envio deve recuperar o mesmo resultado, conforme [F2](#f2).

<a id="workflow"></a>
### 4.3. Trabalho dos servidores

A listagem permite acessar todos os registros por paginação e busca. Cada item exibe protocolo, tipo, data de envio, localização resumida, foto principal ou indicação de ausência, leitura e andamento. A visualização detalhada apresenta todas as fotos disponíveis.

| Campo ou ação | Regra |
| --- | --- |
| Já houve ataque | Campo do animal editável entre sim e não. Enquanto não revisado, armazenar ausência de informação e exibir “Não informado”. |
| Características da lesão | Disponível nas ocorrências de mordedura. Valores solicitados — profundo, corte, lacerado, arranhão, lambedura, perfurante. Seleção múltipla proposta, a confirmar em [Q5](#q5). |
| Vacinado | Campo do animal com sim ou não. Inicialmente sem informação até complementação. Tipo de vacina a confirmar em [Q6](#q6). |
| Castrado | Campo do animal com sim, não ou em andamento. Inicialmente sem informação até complementação. |
| Andamento | Pendente ou concluído. Nova ocorrência inicia pendente, como proposta. |
| Descrição do andamento | Texto opcional associado à alteração, preservado no histórico. |
| Leitura | Abrir o detalhe marca como lido para o servidor autenticado, conforme proposta D5. |

Permitir concluir e reabrir uma ocorrência, registrando autor, data, estado anterior e novo estado. A descrição pode ser complementada sem alterar o andamento. Conclusão representa encerramento administrativo da ocorrência.

“Já houve ataque” é uma avaliação editável do cadastro do animal. As ocorrências de mordedura permanecem como histórico factual dos relatos recebidos. Se o servidor marcar não para um cão com mordeduras vinculadas, exibir a divergência e registrar a alteração para revisão. Indicadores e mapas continuam usando o tipo das ocorrências.

#### Identificação do mesmo cão

1. Cada novo relato cria uma ocorrência e, inicialmente, um cadastro provisório para o cão descrito.
2. O servidor compara fotos, localização, datas e características dos registros selecionados.
3. A ação de unificação apresenta o cadastro que será mantido e os valores conflitantes de vacinação, castração e histórico de ataque.
4. O servidor resolve os conflitos e confirma a associação.
5. Uma transação transfere os vínculos para o cadastro escolhido e mantém os identificadores antigos como referências ao cadastro consolidado.
6. Registrar os vínculos anteriores para permitir correção de uma associação indevida por servidor autorizado.

Os relatos originais, fotos, locais, protocolos e andamento são preservados. Um relato de grupo descreve o cão principal observado e a presença do grupo. A quantidade informada não cria automaticamente outros animais. O tratamento de múltiplos cães individualmente identificados depende de [Q4](#q4).

<a id="data-model"></a>
### 4.4. Modelo de dados proposto

| Entidade | Dados principais | Relações e integridade |
| --- | --- | --- |
| Ocorrência | ID interno, protocolo único, tipo, data de envio, coordenada, origem e precisão da localização, porte relatado, agressividade relatada, saúde relatada, presença e quantidade do grupo, andamento | Vinculada a um animal principal. Os atributos relatados pertencem ao evento e permanecem após unificação. |
| Animal | ID interno, código público administrativo único, situação provisória ou consolidada, já houve ataque, vacinado, castrado, cadastro de destino quando unificado | Um animal possui várias ocorrências. Campos desconhecidos admitem valor nulo. |
| Contato da ocorrência | Nome, telefone, CPF, datas de criação e alteração | Registro opcional, exclusivo de mordedura. Acesso restrito. |
| Foto | ID, chave privada do arquivo, tipo validado, tamanho, data, estado de processamento | Vinculada à ocorrência de origem. Visível também no histórico do animal. |
| Lesão da ocorrência | Código da característica | Relação de múltiplas características por ocorrência, condicionada à confirmação de Q5. |
| Leitura | Servidor, ocorrência, primeira leitura | Par servidor/ocorrência único. |
| Histórico de andamento | Ocorrência, autor, data, estado anterior, novo estado, descrição opcional | Registros ordenados sem substituição do histórico anterior. |
| Auditoria | Autor, ação, entidade, data e alterações relevantes | Inclui complementações, unificações e correções, com acesso restrito. |
| Servidor | Identificador, vínculo de autenticação, permissões, ativo | Sem compartilhamento de credenciais entre pessoas. |

Identificadores são gerados no servidor e protegidos por restrições de unicidade no banco. O formato legível do protocolo e do código do animal depende de [Q9](#q9). Datas são persistidas com referência temporal inequívoca e exibidas no fuso America/Sao_Paulo.

<a id="analytics"></a>
### 4.5. Painel, mapas e relatórios

#### Painel inicial

| Indicador | Definição proposta |
| --- | --- |
| Total de ocorrências no mês | Quantidade de ocorrências enviadas no mês selecionado, incluindo pendentes e concluídas. |
| Mordeduras no mês | Ocorrências do tipo mordedura no mesmo intervalo. |
| Avistamentos no mês | Ocorrências do tipo avistamento no mesmo intervalo. |
| Não lidos | Todas as ocorrências ainda não lidas pelo servidor atual, independentemente do mês. O card abre a lista com esse filtro aplicado. |

O mês padrão é o atual no fuso municipal. O intervalo começa no primeiro instante do mês e termina antes do primeiro instante do mês seguinte. O total deve ser igual à soma de mordeduras e avistamentos. A data real do evento, ainda não solicitada como campo público, está em [Q2](#q2).

#### Mapas de calor

- Disponibilizar modos exclusivos de ataques, avistamentos e ambos combinados.
- Inicialmente, “ataques” corresponde às ocorrências de mordedura. A terminologia depende de [Q5](#q5).
- Usar o ponto de cada ocorrência e peso unitário por registro. A unificação de animais mantém a quantidade de eventos.
- Aplicar filtros de período e localização. Exibir legenda, intervalo selecionado e quantidade de ocorrências representadas.
- No modo combinado, cada ocorrência entra uma vez. O servidor pode alternar os modos para comparar os tipos.
- Usar o mesmo critério de intensidade para comparar camadas sob o mesmo enquadramento e filtros. Parâmetros de raio e agregação serão definidos na implementação e documentados.
- Exibir estado vazio quando não houver ocorrências. Registros eventualmente importados sem coordenadas devem ser sinalizados como não representados no mapa.

#### Filtros e PDF

| Grupo | Filtros previstos |
| --- | --- |
| Ocorrência | Tipo, intervalo de envio, protocolo, pendente ou concluída, lida ou não lida, com ou sem foto. |
| Local | Bairro quando disponível e área selecionada no mapa. |
| Características relatadas | Porte, agressividade, condição de saúde, presença de grupo. |
| Animal | Código, já houve ataque, vacinado, castrado, incluindo “Não informado”. |
| Lesão | Característica registrada para mordeduras. |

Combinar grupos de filtros por interseção. Dentro de um campo com múltiplos valores selecionados, aceitar qualquer um desses valores. Filtros do animal usam o cadastro atual, enquanto características relatadas usam os valores da ocorrência.

O PDF inclui título VigiRaiva, município, data de geração, filtros, totais e relação das ocorrências com protocolo, tipo, local, andamento, características e código do animal. A exportação cobre todos os resultados filtrados, independentemente da página aberta. Cada geração deve usar um conjunto consistente de dados, para que totais e linhas correspondam.

Dados pessoais ficam omitidos na exportação padrão. A inclusão desses dados, fotos e mapas exige definição do modelo e das permissões em [Q8](#q8). Uma falha de geração apresenta erro e opção de tentar novamente.

<a id="components"></a>
### 4.6. Componentes e contratos propostos

Organizar a aplicação em módulos de ocorrências, animais, identidade e acesso, anexos, indicadores, relatórios e auditoria. PostgreSQL com extensão PostGIS é uma proposta para persistência e consultas espaciais. A linguagem, o framework, as versões e o ambiente de hospedagem ficam pendentes de levantamento da infraestrutura municipal.

| Operação da API | Acesso | Comportamento |
| --- | --- | --- |
| Criar ocorrência | Público, sujeito a controle de abuso | Validar campos e chave de idempotência; retornar protocolo após persistência. |
| Anexar foto | Público durante a submissão autorizada | Usar autorização limitada à submissão, validar conteúdo e vincular apenas arquivos finalizados. |
| Listar e consultar ocorrências | Servidor autenticado | Aplicar paginação, filtros e permissões sobre dados pessoais. |
| Complementar ocorrência ou animal | Servidor autorizado | Validar valores, registrar auditoria e detectar atualização concorrente. |
| Registrar leitura | Servidor autenticado | Atualização idempotente por servidor e ocorrência. |
| Alterar andamento | Servidor autorizado | Persistir novo estado e histórico na mesma transação. |
| Unificar ou corrigir vínculo de animais | Servidor autorizado | Validar conflitos, preservar referências e histórico em transação. |
| Consultar indicadores e calor | Servidor autenticado | Aplicar definições de período, tipo e filtros desta especificação. |
| Exportar PDF | Servidor autorizado | Reaplicar permissões e filtros no servidor. |

<a id="security"></a>
### 4.7. Acesso, proteção dos dados e interface

- Exigir autenticação e autorização no servidor para todos os recursos internos, incluindo downloads.
- Definir permissões para atendimento, unificação, exportação e acesso a dados pessoais. A divisão em perfis depende de [Q7](#q7).
- Usar HTTPS, armazenamento privado de anexos e proteção contra tentativas automatizadas de envio e autenticação.
- Validar tamanho, quantidade e conteúdo real das imagens. Os limites ficam em [Q1](#q1). Remover metadados desnecessários das imagens antes de disponibilizá-las.
- Preservar a coordenada confirmada no formulário sem depender da localização embutida nas fotos.
- Evitar CPF, telefone e conteúdo de imagens em logs técnicos. Proteger também os históricos que contenham informações pessoais.
- Elaborar aviso de privacidade, finalidade, responsáveis e política de retenção com o município, conforme [G2](#g2).
- Garantir rótulos acessíveis, uso por teclado, foco visível, erros junto aos campos e mensagens compreensíveis em telas pequenas.
- Permitir confirmação da localização por campos de coordenadas ou alternativa assistida quando a interação visual com o mapa for insuficiente.

**Identidade visual.** Usar nome VigiRaiva e componentes coerentes com as plataformas municipais. Cores, brasão, logotipo, tipografia, cabeçalho e rodapé devem ser obtidos de referências aprovadas pela prefeitura. Nenhuma referência visual oficial foi consultada ou validada nesta versão, conforme [G1](#g1).

### 4.8. Critérios de aceite

| ID | Verificação |
| --- | --- |
| CA01 | Cada botão público abre o formulário com o tipo correto e o envio gera o protocolo correspondente. |
| CA02 | Mordedura aceita dados pessoais vazios; avistamento oculta esses campos e a API rejeita sua inclusão. |
| CA03 | GPS autorizado preenche o mapa; GPS recusado permite escolher um ponto manualmente e enviar. |
| CA04 | Quantidade do grupo é opcional e valores incompatíveis com “não” são removidos. |
| CA05 | A lista de servidores apresenta fotos ou indicação de ausência e permite alcançar todos os registros. |
| CA06 | Dois relatos unificados mantêm protocolos, fotos, locais e andamento, passando a compartilhar o animal. |
| CA07 | Complementações aceitam os valores previstos e registram autoria e data da alteração. |
| CA08 | Abrir uma ocorrência reduz o contador de não lidos apenas para o servidor que a abriu, conforme D5. |
| CA09 | Concluir e reabrir preserva o histórico e aceita descrição vazia. |
| CA10 | Total mensal corresponde à soma por tipo, inclusive em transições de mês no fuso definido. |
| CA11 | As três camadas de calor correspondem aos registros filtrados e permanecem consistentes após unificação. |
| CA12 | PDF contempla todos os resultados filtrados, com totais correspondentes e proteção dos dados pessoais. |
| CA13 | Reenvio da mesma submissão após interrupção retorna o protocolo já criado. |
| CA14 | Acesso sem autenticação a registros internos, fotos e PDFs é negado. |
| CA15 | Conflitos de edição simultânea são informados sem sobrescrever silenciosamente os dados de outro servidor. |
| CA16 | Interface funciona em celular e computador e sua identidade visual é validada pelo município. |

<a id="tradeoffs"></a>
## 5. Vantagens e custos aceitos

| Efeito | Origem ou tratamento |
| --- | --- |
| Preservar cada evento permite manter os indicadores após identificar o mesmo cão. | [D2](#d2) |
| A aplicação única reduz a quantidade de componentes a implantar inicialmente, mas compartilha falhas e ciclos de implantação. | [D3](#d3), [F1](#f1) |
| Unificação manual permite revisão das evidências, mas exige tempo da equipe e correção de enganos. | [Triagem](#workflow), [F6](#f6) |
| Leitura individual atende servidores diferentes, mas o contador varia conforme a pessoa autenticada. | [D5](#d5), [Q7](#q7) |
| Relatos opcionais e anônimos facilitam o envio, mas podem limitar o contato posterior e exigir moderação. | [Formulário](#public-form), [F7](#f7) |
| Mapas dependem da qualidade da localização e da cobertura dos relatos recebidos. | [D4](#d4), [F4](#f4) |

<a id="alternatives"></a>
## 6. Alternativas consideradas

| ID | Opções | Proposta atual e custo | Quando reconsiderar |
| --- | --- | --- | --- |
| <a id="a1"></a>A1 | Aplicação modular única ou serviços distribuídos | D3 propõe aplicação única pela implantação inicial mais simples. Exige disciplina nos limites dos módulos. | Equipes independentes ou necessidades de escala distintas justificarem operação distribuída. |
| <a id="a2"></a>A2 | Ocorrência e animal separados ou ficha única sobrescrita a cada relato | D2 propõe entidades separadas para preservar eventos, locais e protocolos. Exige conciliação de vínculos. | A regra de negócio deixar de exigir histórico individual de ocorrências. |
| <a id="a3"></a>A3 | Leitura por servidor ou leitura global da equipe | D5 propõe leitura individual para indicar o que cada pessoa consultou. Exige armazenar a relação de leitura. | O município definir que a primeira leitura representa ciência de toda a equipe. |
| <a id="a4"></a>A4 | Unificação manual ou reconhecimento automático por imagem | Revisão manual é proposta porque os critérios de identificação ainda serão definidos. Consome trabalho de triagem. | Existirem dados validados e critérios aprovados para avaliar sugestões automáticas. |

<a id="operations"></a>
## 7. Operação e falhas

### Tratamento de falhas

| ID | Falha e efeito visível | Detecção | Recuperação |
| --- | --- | --- | --- |
| <a id="f1"></a>F1 | API ou banco indisponível impede salvar | Monitoramento de disponibilidade e erros | Manter campos na sessão aberta, informar falha e permitir nova tentativa após recuperação. |
| <a id="f2"></a>F2 | Conexão cai após salvar e o usuário repete o envio | Mesma chave de idempotência | Retornar o protocolo existente; gravar chave e ocorrência atomicamente com unicidade. |
| <a id="f3"></a>F3 | Uma foto falha no envio | Estado do upload e validação | Permitir reenviar ou remover o anexo, sem confirmar silenciosamente uma foto ausente; limpar arquivos temporários abandonados. |
| <a id="f4"></a>F4 | GPS ou mapa base falha | Erro do navegador ou provedor | Oferecer alternativa manual; diante de falha do mapa, preservar formulário e oferecer coordenadas com confirmação. |
| <a id="f5"></a>F5 | PDF falha ou excede capacidade operacional | Erros e duração das exportações | Informar falha, permitir tentar novamente; avaliar processamento em fila conforme volume medido. |
| <a id="f6"></a>F6 | Associação de cães incorreta ou edição concorrente | Histórico e verificação de versão | Permitir correção auditada; rejeitar gravação baseada em versão desatualizada e solicitar revisão. |
| <a id="f7"></a>F7 | Envio abusivo prejudica triagem | Volume anormal e registros repetidos | Limitar submissões e encaminhar suspeitas para revisão; regras de exclusão dependem de Q10. |

### Monitoramento e continuidade

Monitorar disponibilidade, erros de criação de ocorrência, falhas de anexos, duração das consultas e PDFs, espaço ocupado e resultado dos backups. Registrar identificadores técnicos para diagnóstico. Limiares de alerta, capacidade, tempo de recuperação e perda de dados tolerável serão definidos com a equipe responsável em [Q11](#q11).

Manter cópias de segurança do banco e dos anexos, com restauração conjunta testada. Controlar migrações de esquema e compatibilidade entre versões da aplicação. Antes da publicação, executar os critérios de aceite, validar acessos e realizar um piloto com servidores indicados pelo município. O retorno de versão deve preservar ocorrências recebidas durante o piloto e usar migrações compatíveis ou restauração previamente planejada.

<a id="gaps"></a>
## 8. Lacunas conhecidas

| ID | Lacuna | Opções e proposta | Responsável e marco |
| --- | --- | --- | --- |
| <a id="g1"></a>G1 | Identidade visual oficial ainda não validada | Obter manual institucional ou selecionar plataforma municipal de referência. Proposta de aprovação pelo município antes de finalizar o desenho das telas. | Comunicação municipal, antes da aprovação visual. |
| <a id="g2"></a>G2 | Regras de tratamento de dados pessoais ainda não definidas | Definir finalidade, acesso, retenção e atendimento a solicitações. Proposta de validação pelos responsáveis municipais antes do piloto com dados reais. | Responsável municipal por dados e gestão do serviço, a designar. |
| <a id="g3"></a>G3 | Fluxo público após relato de mordedura ainda sem conteúdo institucional | Obter texto e destino aprovados pela equipe municipal responsável pelo atendimento. | Gestão do serviço, antes da publicação. |

<a id="questions"></a>
## 9. Questões em aberto

| ID | Pergunta | Efeito e momento necessário | Quem responde |
| --- | --- | --- | --- |
| <a id="q1"></a>Q1 | Fotos são obrigatórias? Quantas e de qual tamanho? Os demais campos propostos como obrigatórios estão corretos? | Define validações e capacidade de armazenamento, antes de implementar o formulário. | Gestão do serviço |
| <a id="q2"></a>Q2 | É necessário registrar data e hora do evento, além da data de envio? Qual data deve orientar os indicadores? | Define formulário, agrupamento mensal e filtros, antes de implementar indicadores. | Gestão do serviço |
| <a id="q3"></a>Q3 | Ocorrências fora de Canoinhas são bloqueadas, aceitas ou encaminhadas? Qual base oficial define bairros e limites? | Define validação geográfica e filtros locais, antes de implementar mapas. | Município |
| <a id="q4"></a>Q4 | A quantidade do grupo inclui o cão descrito? Um evento pode envolver vários cães identificados? | Pode alterar cardinalidade entre ocorrência e animal, antes de consolidar o banco. | Gestão do serviço |
| <a id="q5"></a>Q5 | “Ataque” equivale a “mordedura”? Como enquadrar lambedura e arranhão? Lesões aceitam múltiplos valores? | Define taxonomia, campos e contagens, antes de implementar complementação. | Equipe municipal responsável |
| <a id="q6"></a>Q6 | “Vacinado” significa vacina antirrábica? É preciso data, validade ou comprovação? | Define cadastro sanitário do animal, antes da implementação. | Gestão do serviço |
| <a id="q7"></a>Q7 | A leitura é individual ou global? Quais perfis existem e qual autenticação municipal será usada? | Define permissões, card de não lidos e integração de acesso. | Gestão e TI municipal |
| <a id="q8"></a>Q8 | Qual modelo de PDF deve ser seguido? Deve conter fotos, mapas ou dados pessoais, e quem pode incluí-los? | Define exportação e acesso, antes da aprovação do relatório. | Gestão do serviço |
| <a id="q9"></a>Q9 | Há padrão municipal para protocolos e códigos dos animais? | Define identificadores apresentados aos usuários, antes de publicar. | Município |
| <a id="q10"></a>Q10 | Haverá consulta pública por protocolo, correção, exclusão ou classificação de relatos duplicados e indevidos? | Define ciclo de vida e eventual efeito nos indicadores. | Gestão do serviço |
| <a id="q11"></a>Q11 | Quem opera o sistema, onde será hospedado e quais são orçamento, volume esperado, prazos e metas de recuperação? | Define stack final, capacidade, backups e alertas, antes da implantação. | TI e gestão municipal |

    1- limite de 5 fotos, qualquer foramto mas devem ser convertidas para webp na hora de armazenar
    2- apenas data do envio, mas deve existir um campo que armazena isso
    3- bloqueadas, ocorrencias serao apenas na area pertencente a canoinhas
    4- 1 cao responsavel por ocorrencia, definicao de matilha serve apenas para gerenciamento
    5- devem existir essa distincao para o servido, e a possibilidade de alterar no registro, mas para o usuario somente os dois menus ja descritos
    6- vacinado, sim ou nao, somente.
    7- leitura global, serao criados usuarios e senha posteriormente que ficarao armazenados na aplicacao
    8- servidores poderao gerar, eles escolhem o que entra no relatorio e o periodo
    9- nao existe padrao, so eh necessario fazer esse controle, decida qual a melhor maneira de atribuir um numero de registro
    10- sem consulta publica, usuarios so podem registrar, o resto eh gerenciado pelos servidores
    11- funcionarias da vigilancia sanitaria, ainda a decidir os outros pontos citados

<a id="parking-lot"></a>
## 10. Possibilidades futuras

| ID | Possibilidade | Condição para reavaliar |
| --- | --- | --- |
| <a id="p1"></a>P1 | Sugestões automáticas de cães semelhantes em fotografias | A equipe comprovar necessidade e dispuser de registros revisados para avaliar a qualidade das sugestões. |
| <a id="p2"></a>P2 | Exportação PDF em fila com acompanhamento de geração | Medições indicarem que relatórios excedem a capacidade do processamento direto. |

<a id="glossary"></a>
## 11. Glossário

| Termo | Significado |
| --- | --- |
| Animal | Cadastro que reúne informações e histórico de um cão identificado pela equipe. |
| Avistamento | Relato enviado pela opção “Avistei um cão”. |
| Idempotência | Repetir a mesma tentativa de envio mantém um único resultado persistido. |
| Mapa de calor | Representação da concentração geográfica de ocorrências. |
| Mordedura | Tipo gerado pela opção “Fui mordido(a)”, sujeito à definição de Q5 para outros contatos. |
| Ocorrência | Relato individual com tipo, localização, dados, acompanhamento e protocolo próprio. |
| Protocolo | Identificador único de uma ocorrência, gerado pelo sistema. |
| Servidor | Pessoa autorizada do município que acessa a área interna. |
| Unificação | Associação de cadastros ao mesmo animal, preservando os relatos de origem. |

<a id="references"></a>
## 12. Referências

- Descrição funcional enviada pelo solicitante nesta conversa em 2026-11-28, fonte dos requisitos confirmados.
- Skill `architecture-design`, versão 1.1, aplicada com a apresentação Markdown solicitada.
- Referências visuais e operacionais oficiais do município pendentes de fornecimento e validação.

<a id="history"></a>
## 13. Histórico do documento

| Versão | Data | Status | Autoria | Alterações |
| --- | --- | --- | --- | --- |
| 0.1 | 2026-11-28 | Rascunho para validação | Elaboração técnica assistida por IA | Especificação inicial dos requisitos, propostas D1–D7, arquitetura, critérios de aceite, falhas e questões em aberto. |

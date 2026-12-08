# VigiRaiva — especificação funcional e arquitetura

Gerenciamento e georreferenciamento de cães errantes e ocorrências envolvendo cães em Canoinhas, Santa Catarina.

| Metadado | Valor |
| --- | --- |
| Status | Rascunho para validação |
| Versão | 0.4 |
| Data | 2026-12-02 |
| Fonte dos requisitos | Descrição fornecida pelo solicitante nesta conversa |
| Autoria | Elaboração técnica assistida por IA |
| Revisão | Responsável municipal a definir |

Para a próxima versão, consultar também o [plano integrado de requisitos e aceite](PLANO-DE-DESENVOLVIMENTO.md), que atualiza as decisões sobre perfis, alertas, indicadores de fechamento e implantação.

<a id="overview"></a>
## 1. Visão geral

O VigiRaiva recebe relatos de mordeduras e avistamentos de cães pela população e permite que servidores municipais organizem o atendimento e os cadastros dos animais. O sistema possui duas áreas de acesso, com páginas internas conforme cada tarefa. A área pública funciona em celular e computador. A área dos servidores reúne triagem, animais, indicadores, mapas e relatórios.

Os requisitos funcionais usam o spec.md indicado pelo solicitante, incluindo suas respostas Q1–Q11. O prd.md mencionado inicialmente não foi disponibilizado. A versão recebida foi preservada no primeiro commit Git. As definições técnicas abaixo incorporam a solicitação atual; propostas funcionais ainda não confirmadas permanecem identificadas.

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

A aplicação local foi implementada com HTML, CSS e JavaScript no frontend, PHP no backend e SQLite, com MVC e diretórios separados. Este documento conserva requisitos e propostas de desenho; o estado de testes e as instruções executáveis estão no [README](README.md) e em [agents.md](agents.md). Infraestrutura municipal, orçamento, prazo, volume e metas de desempenho continuam pendentes. As perguntas estão em [Questões em aberto](#questions).

<a id="decisions"></a>
## 3. Decisões

| ID | Status | Decisão e justificativa | Detalhamento |
| --- | --- | --- | --- |
| <a id="d1"></a>D1 | Requisito confirmado | Duas áreas de acesso, pública e de servidores, para os públicos descritos. | [Navegação](#navigation) |
| <a id="d2"></a>D2 | Proposta | Separar ocorrência de animal, mantendo protocolos mesmo após associação de relatos. Exige tratamento explícito de cadastros duplicados. | [Modelo de dados](#data-model), [A2](#a2) |
| <a id="d3"></a>D3 | Confirmada na 0.2 | Usar MVC com frontend HTML/CSS/JS, backend PHP e SQLite. Substitui a proposta inicial de banco geográfico dedicado. | [Componentes](#components), [A1](#a1) |
| <a id="d4"></a>D4 | Requisito confirmado | Solicitar GPS por padrão e oferecer marcação manual no mapa. | [Formulário](#public-form) |
| <a id="d5"></a>D5 | Confirmada na 0.2 | Leitura global da equipe, independente do andamento. Substitui a proposta de leitura individual da versão 0.1. | [Triagem](#workflow), [A3](#a3) |
| <a id="d6"></a>D6 | Proposta | Contar ocorrências por data de envio inicialmente e preservar seus pontos geográficos após unificação de animais. | [Indicadores](#analytics) |
| <a id="d7"></a>D7 | Proposta | Restringir dados pessoais, fotos e relatórios à área autenticada, com permissões verificadas no servidor. | [Acesso](#security) |
| <a id="d8"></a>D8 | Confirmada com convenção técnica | Imagens WebP no backend com nome formado pelo ID da ocorrência e número sequencial; banco guarda o caminho. | [Imagens](#images) |
| <a id="d9"></a>D9 | Decisão de implementação | Protocolos OC e códigos AN derivados de IDs inteiros gerados pelo SQLite. | [Dados](#data-model) |
| <a id="d10"></a>D10 | Definida pelo solicitante na 0.3; implementada localmente | Obter dados geográficos municipais do portal GeoCIGA Canoinhas. A base anterior foi substituída; homologação municipal e direitos de redistribuição permanecem pendentes. | [Fonte geográfica](#geographic-source) |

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
        API[Backend PHP MVC]
        Banco[(SQLite)]
        Fotos[(Pasta privada no backend)]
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

O envio público dispensa conta. A área pública recebe relatos e mostra o protocolo resultante. Toda consulta posterior e gestão pertencem aos servidores. Contas locais com usuário e senha serão cadastradas posteriormente por procedimento administrativo, sem cadastro público de servidores.

<a id="public-form"></a>
### 4.2. Formulário público

| Campo | Valores ou comportamento | Obrigatoriedade proposta |
| --- | --- | --- |
| Tipo | “Mordedura” para “Fui mordido(a)”; “Avistamento” para “Avistei um cão” | Definido pela entrada escolhida |
| Fotos | Até cinco por ocorrência, com captura ou seleção, prévia e remoção. Conversão para WebP no backend conforme D8 | Opcional, validar em [Q1](#q1) |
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

Bloquear pontos fora de Canoinhas no backend, usando teste de inclusão no polígono oficial municipal. Pontos sobre a borda são aceitos. O enquadramento do mapa não substitui a validação territorial. Rua e bairro podem auxiliar a busca, mas a coordenada é a referência persistida. A base oficial ainda precisa ser obtida conforme Q3.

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
| Vacinado | Campo do animal com sim ou não. Inicialmente sem informação até complementação. Sem data, validade ou comprovação. |
| Castrado | Campo do animal com sim, não ou em andamento. Inicialmente sem informação até complementação. |
| Andamento | Pendente ou concluído. Nova ocorrência inicia pendente, como proposta. |
| Descrição do andamento | Texto opcional associado à alteração, preservado no histórico. |
| Leitura | Abrir o detalhe registra a primeira leitura global, com autor e data, conforme D5. |

Permitir concluir e reabrir uma ocorrência, registrando autor, data, estado anterior e novo estado. A descrição pode ser complementada sem alterar o andamento. Conclusão representa encerramento administrativo da ocorrência.

“Já houve ataque” é uma avaliação editável do cadastro do animal. As ocorrências de mordedura permanecem como histórico factual dos relatos recebidos. Se o servidor marcar não para um cão com mordeduras vinculadas, exibir a divergência e registrar a alteração para revisão. Indicadores e mapas continuam usando o tipo das ocorrências.

#### Identificação do mesmo cão

1. Cada novo relato cria uma ocorrência e, inicialmente, um cadastro provisório para o cão descrito.
2. O servidor compara fotos, localização, datas e características dos registros selecionados.
3. A ação de unificação apresenta o cadastro que será mantido e os valores conflitantes de vacinação, castração e histórico de ataque.
4. O servidor resolve os conflitos e confirma a associação.
5. Uma transação transfere os vínculos para o cadastro escolhido e mantém os identificadores antigos como referências ao cadastro consolidado.
6. Registrar os vínculos anteriores para permitir correção de uma associação indevida por servidor autorizado.

Os relatos originais, fotos, locais, protocolos e andamento são preservados. Cada ocorrência tem exatamente um cão responsável. A informação de matilha serve ao gerenciamento e não cria outros animais.

<a id="data-model"></a>
### 4.4. Modelo de dados proposto

| Entidade | Dados principais | Relações e integridade |
| --- | --- | --- |
| Ocorrência | ID interno, protocolo único, tipo, data de envio, coordenada, origem e precisão da localização, porte relatado, agressividade relatada, saúde relatada, presença e quantidade do grupo, andamento | Vinculada a um animal principal. Os atributos relatados pertencem ao evento e permanecem após unificação. |
| Animal | ID interno, código público administrativo único, situação provisória ou consolidada, já houve ataque, vacinado, castrado, cadastro de destino quando unificado | Um animal possui várias ocorrências. Campos desconhecidos admitem valor nulo. |
| Contato da ocorrência | Nome, telefone, CPF, datas de criação e alteração | Registro opcional, exclusivo de mordedura. Acesso restrito. |
| Foto | ID, ocorrência, número da imagem e caminho relativo único | O conteúdo persistido da imagem é somente seu caminho, sem binário ou base64. Unicidade de ocorrência/número. Ver D8. |
| Lesão da ocorrência | Código da característica | Relação de múltiplas características por ocorrência, condicionada à confirmação de Q5. |
| Leitura | primeira_leitura_em e primeira_leitura_por na ocorrência | Primeira leitura global preenchida uma única vez de forma atômica. |
| Histórico de andamento | Ocorrência, autor, data, estado anterior, novo estado, descrição opcional | Registros ordenados sem substituição do histórico anterior. |
| Auditoria | Autor, ação, entidade, data e alterações relevantes | Inclui complementações, unificações e correções, com acesso restrito. |
| Servidor | Identificador, vínculo de autenticação, permissões, ativo | Sem compartilhamento de credenciais entre pessoas. |

Usar IDs SQLite INTEGER PRIMARY KEY AUTOINCREMENT e unicidade dos identificadores. Derivar protocolos como OC-000001 e códigos de animal como AN-000001, exemplos ilustrativos com preenchimento mínimo de seis dígitos, sem truncar números maiores. Nunca gerar números pela contagem de linhas. Preservar códigos após unificação. Persistir enviada_em gerada pelo backend em UTC e exibir no fuso America/Sao_Paulo. Somente a data do envio integra o cadastro temporal do relato.

<a id="analytics"></a>
### 4.5. Painel, mapas e relatórios

#### Painel inicial

| Indicador | Definição proposta |
| --- | --- |
| Total de ocorrências no mês | Quantidade de ocorrências enviadas no mês selecionado, incluindo pendentes e concluídas. |
| Mordeduras no mês | Ocorrências do tipo mordedura no mesmo intervalo. |
| Avistamentos no mês | Ocorrências do tipo avistamento no mesmo intervalo. |
| Não lidos | Todas as ocorrências ainda sem leitura global, independentemente do mês. O card abre a lista com esse filtro aplicado. |

O mês padrão é o atual no fuso municipal. O intervalo começa no primeiro instante do mês e termina antes do primeiro instante do mês seguinte, convertido para UTC nas consultas. Usar enviada_em. Enquanto os contatos forem mordeduras, o total corresponde a mordeduras mais avistamentos. Após classificações de outros contatos, exibir também ataques e seu subtotal de outros contatos para reconciliar o total, conforme [classificação](#classification).

#### Mapas de calor

- Disponibilizar modos exclusivos de ataques, avistamentos e ambos combinados.
- A camada de ataques reúne os contatos classificados como mordedura, arranhão ou lambedura, conforme a proposta detalhada em [classificação](#classification).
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

Servidores escolhem período e conteúdo do PDF, incluindo campos, fotos e mapas. Dados pessoais começam desmarcados e exigem autorização. O backend valida as opções e permissões mesmo em requisições manipuladas. Uma falha de geração apresenta erro e opção de tentar novamente.

<a id="components"></a>
### 4.6. Componentes e contratos propostos

Organizar a aplicação em módulos de ocorrências, animais, identidade e acesso, anexos, indicadores, relatórios e auditoria. Aplicar MVC com frontend HTML/CSS/JS e backend PHP usando PDO SQLite. Latitude e longitude são campos REAL com validação de faixa. Filtros retangulares usam SQL parametrizado; teste de inclusão em polígono é calculado no PHP. Biblioteca cartográfica, conversor e gerador PDF serão selecionados e versionados na implementação conforme a hospedagem.

| Operação da API | Acesso | Comportamento |
| --- | --- | --- |
| Criar ocorrência | Público, sujeito a controle de abuso | Validar campos e chave de idempotência; retornar protocolo após persistência. |
| Anexar foto | Público durante a submissão autorizada | Usar autorização limitada à submissão, validar conteúdo e vincular apenas arquivos finalizados. |
| Listar e consultar ocorrências | Servidor autenticado | Aplicar paginação, filtros e permissões sobre dados pessoais. |
| Complementar ocorrência ou animal | Servidor autorizado | Validar valores, registrar auditoria e detectar atualização concorrente. |
| Registrar leitura | Servidor autenticado | Atualização idempotente da primeira leitura global. |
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
| CA08 | Abrir uma ocorrência reduz o contador global de não lidos e preserva o primeiro autor mesmo em acessos simultâneos. |
| CA09 | Concluir e reabrir preserva o histórico e aceita descrição vazia. |
| CA10 | Total mensal corresponde à soma por tipo, inclusive em transições de mês no fuso definido. |
| CA11 | As três camadas de calor correspondem aos registros filtrados e permanecem consistentes após unificação. |
| CA12 | PDF contempla todos os resultados filtrados, com totais correspondentes e proteção dos dados pessoais. |
| CA13 | Reenvio da mesma submissão após interrupção retorna o protocolo já criado. |
| CA14 | Acesso sem autenticação a registros internos, fotos e PDFs é negado. |
| CA15 | Conflitos de edição simultânea são informados sem sobrescrever silenciosamente os dados de outro servidor. |
| CA16 | Interface funciona em celular e computador e sua identidade visual é validada pelo município. |

<a id="geographic-source"></a>
### Fonte dos dados geográficos municipais

A fonte determinada pelo solicitante é o [portal GeoCIGA de Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo). Limite municipal, bairros e demais dados territoriais usados pelo sistema devem ser obtidos das camadas ou serviços públicos disponibilizados por esse portal.

O Backend identificou o serviço WMS, as camadas, o sistema de coordenadas, a data de extração e as transformações, registrados em [backend/database/boundaries/README.md](backend/database/boundaries/README.md) e `ciga-metadata.json`. O endereço do visualizador não é usado como endpoint de dados. O limite municipal e 15 bairros foram importados; a API e os testes locais usam essa base.

A migração da base anterior foi executada e testada em banco novo e em atualização. A classificação valida primeiro o limite municipal e só atribui bairro quando há um único candidato. Sobreposições geram estado ambíguo, separado de ausência de cobertura. Security e QA verificaram migração, filtros de listagem, mapa e PDF com dados sintéticos. Os limites administrativos e a licença de redistribuição ainda precisam de confirmação municipal.

<a id="classification"></a>
### 4.9. Classificação revisada pelo servidor

Separar a entrada pública original, imutável, da classificação atual. Decisão técnica proposta para representar a distinção solicitada — categoria `avistamento` ou `ataque`; em ataque, contato `mordedura`, `arranhao` ou `lambedura`. O menu “Fui mordido(a)” inicia ataque/mordedura; “Avistei um cão” inicia avistamento sem contato. Lesões são características independentes, com seleção múltipla proposta.

O servidor pode corrigir categoria, contato e lesões, com auditoria. Ao corrigir para avistamento, limpar os campos específicos da classificação atual, preservando o histórico restrito. Dados pessoais já recebidos seguem a política de retenção e não são expostos em consultas incompatíveis com a nova classificação.

Total mensal equivale a ataques mais avistamentos. Mordeduras são um subconjunto dos ataques. Acrescentar ao painel total de ataques e subtotal de outros contatos, para explicar a diferença após revisões. Validar essa taxonomia com a equipe antes de finalizar os indicadores.

<a id="folders"></a>
### 4.10. MVC, estrutura e contratos de execução

| Camada | Responsabilidade |
| --- | --- |
| View | HTML no frontend, CSS e módulos JS para interação e fetch. |
| Controller | PHP interpreta requisições, aciona validadores e serviços e produz JSON ou arquivos. |
| Model | Entidades, regras de domínio e repositories de acesso ao SQLite. |
| Serviços | Coordenam casos de uso, transações, arquivos e relatórios. |
| Middleware | Autenticação, autorização, CSRF e tratamento de requisições. |

Controllers pequenos delegam regras aos serviços. SQL fica nos repositories. A validação frontend orienta o usuário; o backend garante integridade e permissões. Estrutura prevista, ainda a implementar nesta entrega documental.

```text
VigiRaiva/
├── spec.md
├── agents.md
├── README.md
├── .gitignore
├── frontend/
│   ├── index.html
│   ├── pages/
│   │   ├── ocorrencia.html
│   │   └── servidor/
│   │       ├── login.html
│   │       ├── painel.html
│   │       ├── ocorrencias.html
│   │       ├── detalhe.html
│   │       ├── animais.html
│   │       ├── mapas.html
│   │       └── relatorios.html
│   └── assets/
│       ├── css/
│       ├── js/
│       │   ├── api.js
│       │   ├── components/
│       │   └── pages/
│       └── images/                 # identidade visual pública
├── backend/
│   ├── public/index.php            # entrada HTTP da API
│   ├── bootstrap.php
│   ├── config/app.php
│   ├── routes/api.php
│   ├── src/
│   │   ├── Controllers/
│   │   ├── Models/
│   │   ├── Repositories/
│   │   ├── Services/
│   │   ├── Middleware/
│   │   ├── Validators/
│   │   └── Support/
│   ├── database/
│   │   ├── migrations/
│   │   └── boundaries/             # polígono e sua procedência
│   ├── bin/
│   │   ├── migrate.php
│   │   ├── create-user.php
│   │   └── reconcile-images.php
│   ├── resources/reports/          # templates do PDF
│   ├── storage/
│   │   ├── database/
│   │   ├── uploads/ocorrencias/
│   │   ├── tmp/
│   │   └── logs/
│   ├── composer.json
│   ├── composer.lock
│   └── .env.example
├── tools/dev-router.php
└── tests/
    ├── unit/
    └── integration/
```

Composer gerencia autoload e dependências PHP, com lock versionado. JavaScript usa módulos nativos. O roteador local serve somente arquivos permitidos de frontend e encaminha `/api/*` ao backend. Bloquear demais caminhos, inclusive traversal. A raiz do repositório, banco, configuração e storage nunca ficam públicos. Em produção, usar equivalente em Apache ou Nginx com PHP, HTTPS e frontend/API na mesma origem.

| Método e rota previstos | Finalidade |
| --- | --- |
| POST /api/ocorrencias | Multipart com dados e até cinco fotos; chave Idempotency-Key obrigatória. |
| POST /api/sessao e DELETE /api/sessao | Login e logout. |
| GET /api/ocorrencias e GET /api/ocorrencias/{id} | Lista filtrada e detalhe autenticados. |
| POST /api/ocorrencias/{id}/leitura | Marcação global idempotente ao abrir o detalhe. |
| PATCH /api/ocorrencias/{id} | Complementação e classificação com versão de edição. |
| POST /api/ocorrencias/{id}/andamentos | Mudança de estado e descrição opcional. |
| GET /api/animais e GET /api/animais/{id} | Consulta de animais. |
| PATCH /api/animais/{id} | Complementação sanitária. |
| POST /api/animais/unificacoes | Unificação com resolução explícita de conflitos. |
| POST /api/animais/unificacoes/{id}/correcoes | Correção auditada dos vínculos. |
| GET /api/imagens/{id} | Entrega autenticada de foto. |
| GET /api/indicadores e GET /api/mapa-calor | Indicadores e pontos filtrados. |
| POST /api/relatorios | PDF segundo filtros e conteúdo autorizado. |

Respostas usam JSON, exceto arquivos. Falhas têm código estável, mensagem e erros por campo. Usar estados HTTP coerentes para entrada inválida, autenticação, proibição, ausência, conflito e indisponibilidade. Edições enviam versão do registro; divergência retorna conflito sem sobrescrever mudanças recentes.

#### SQLite

Arquivo em `backend/storage/database/vigiraiva.sqlite`, em disco local persistente. Ativar foreign_keys em cada conexão PDO, usar consultas preparadas, transações curtas e espera por bloqueio configurável. Criar índices de data/categoria/status, animal, protocolo e leitura; validar enums e coordenadas. A estratégia inicial usa uma instância do backend. Configuração WAL depende de teste no ambiente alvo.

Adicionar tabela de migrações aplicadas e de submissões idempotentes, com chave única, resumo do conteúdo, estado e resultado. A mesma chave com conteúdo diferente gera conflito. A alocação de IDs e a confirmação da ocorrência são protegidas por transações. Backups usam mecanismo consistente do SQLite e incluem as imagens; copiar somente o arquivo principal durante escrita pode gerar cópia inconsistente.

<a id="images"></a>
### 4.11. Imagens e consistência entre arquivos e banco

Usar `backend/storage/uploads/ocorrencias/<id>-<numero>.webp`. O ID escolhido é o da ocorrência, que permanece estável quando animais são unificados. Preencher com pelo menos três dígitos. Exemplos ilustrativos para ocorrência 42 — `042-1.webp` e `042-2.webp`; para 1234 — `1234-1.webp`. Os parênteses do exemplo do solicitante não integram o nome.

Persistir `storage/uploads/ocorrencias/042-1.webp`, relativo à raiz do backend, junto das chaves de associação. A imagem não é salva como BLOB ou base64 no SQLite. O caminho é gerado no servidor. A sequência cresce por ocorrência sem reutilização após remoções; o limite de cinco se refere a imagens ativas.

1. Receber em diretório temporário privado. Validar quantidade, bytes, assinatura, dimensões e capacidade de decodificação antes de alocar imagens grandes.
2. Converter os formatos suportados pela instalação para WebP e remover metadados desnecessários. Formatos não decodificáveis devem retornar erro claro, preservando o formulário. A solicitação de qualquer formato exige uma matriz de conversores testados; mudar somente a extensão é inválido.
3. Reservar submissão, ID e sequência em transação, sem expor rascunhos nos indicadores.
4. Converter em nomes temporários e mover ao destino privado. Confirmar caminhos, ocorrência e resultado idempotente somente quando todos os arquivos aceitos estiverem disponíveis.
5. Retomar submissões interrompidas pela chave idempotente. Em falha, compensar referências incompletas; reconciliar órfãos e temporários respeitando submissões ativas e prazo configurado.
6. Servir arquivos por controller autenticado que consulta o caminho cadastrado e valida a raiz permitida. O cliente nunca escolhe um caminho de filesystem para leitura.

SQLite e filesystem não compartilham transação. Testar interrupções antes e depois da movimentação e confirmação. Reservar números sob bloqueio de escrita e impedir sobrescrita. Uma resposta de sucesso garante que todas as imagens aceitas estão disponíveis. A unificação de animais preserva nomes e caminhos.

<a id="code-quality"></a>
### 4.12. Clean Code, documentação e verificação

- Usar nomes descritivos, responsabilidades pequenas, constantes de domínio e funções com entradas e retornos claros.
- Reutilizar regras de negócio e evitar SQL nos controllers ou HTML dentro de regras de domínio.
- Aplicar tipagem PHP e strict_types. Usar PHPDoc para contratos públicos, coleções, exceções e efeitos relevantes.
- Usar JSDoc para módulos exportados e estruturas da API. Comentar motivos e invariantes de idempotência, polígono, unificação e arquivos.
- Evitar comentários que apenas repetem o código e abstrações sem necessidade concreta.
- Atualizar agents.md com progresso, decisões e verificações em cada etapa; revisar o diff e criar commit correspondente.
- Validar sintaxe PHP, migrações e fluxos críticos com fixtures sintéticas e diretórios temporários isolados.

Contas locais armazenam hash de senha com as funções nativas PHP. Sessões devem regenerar identificação no login, invalidar no logout e usar cookies HttpOnly, SameSite e Secure em HTTPS. Aplicar CSRF em mutações autenticadas. Parametrizar SQL, escapar saída HTML e usar textContent para textos fornecidos por usuários. Manter segredos, banco de execução, fotos e logs fora do Git.

| ID | Critério de aceite adicional |
| --- | --- |
| CA17 | Sexta foto rejeitada; arquivos aceitos são WebP reais com nomes conforme D8. |
| CA18 | Banco contém caminhos das fotos sem binários/base64; unificação preserva os arquivos. |
| CA19 | Falhas de conversão, movimentação ou commit são recuperáveis sem sucesso incompleto ou sobrescrita. |
| CA20 | Migrações e restauração conjunta de SQLite e imagens são verificadas. |
| CA21 | Caminhos fora do frontend permitido e da API são bloqueados pelo roteamento. |

<a id="tradeoffs"></a>
## 5. Vantagens e custos aceitos

| Efeito | Origem ou tratamento |
| --- | --- |
| Preservar cada evento permite manter os indicadores após identificar o mesmo cão. | [D2](#d2) |
| A aplicação única reduz a quantidade de componentes a implantar inicialmente, mas compartilha falhas e ciclos de implantação. | [D3](#d3), [F1](#f1) |
| Unificação manual permite revisão das evidências, mas exige tempo da equipe e correção de enganos. | [Triagem](#workflow), [F6](#f6) |
| Leitura global representa ciência da equipe, mas remove o relato da lista de não lidos dos demais. O andamento permanece independente. | [D5](#d5), [Q7](#q7) |
| Relatos opcionais e anônimos facilitam o envio, mas podem limitar o contato posterior e exigir moderação. | [Formulário](#public-form), [F7](#f7) |
| Mapas dependem da qualidade da localização e da cobertura dos relatos recebidos. | [D4](#d4), [F4](#f4) |

<a id="alternatives"></a>
## 6. Alternativas consideradas

| ID | Opções | Proposta atual e custo | Quando reconsiderar |
| --- | --- | --- | --- |
| <a id="a1"></a>A1 | Aplicação modular única ou serviços distribuídos | D3 propõe aplicação única pela implantação inicial mais simples. Exige disciplina nos limites dos módulos. | Equipes independentes ou necessidades de escala distintas justificarem operação distribuída. |
| <a id="a2"></a>A2 | Ocorrência e animal separados ou ficha única sobrescrita a cada relato | D2 propõe entidades separadas para preservar eventos, locais e protocolos. Exige conciliação de vínculos. | A regra de negócio deixar de exigir histórico individual de ocorrências. |
| <a id="a3"></a>A3 | Leitura por servidor ou leitura global da equipe | D5 adota leitura global conforme resposta do solicitante. Preservar autor e data da primeira leitura. | O município solicitar acompanhamento individual. |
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
| <a id="q11"></a>Q11 | Quem opera o sistema, onde será hospedado e quais são orçamento, volume esperado, prazos e metas de recuperação? | Define hospedagem, capacidade, backups e alertas, antes da implantação. | TI e gestão municipal |

### Respostas incorporadas na versão 0.2

As perguntas originais acima permanecem como histórico. As resoluções abaixo substituem as propostas correspondentes da versão 0.1.

| ID | Estado | Resolução e pendência residual |
| --- | --- | --- |
| Q1 | Parcialmente resolvida | Até cinco fotos, recebidas em formatos diversos e convertidas para WebP. Definir limites de bytes/pixels, obrigatoriedade e matriz de conversores disponíveis. |
| Q2 | Resolvida | Somente data de envio, persistida em enviada_em. |
| Q3 | Parcialmente resolvida | Bloquear fora de Canoinhas. Limite e bairros GeoCIGA foram extraídos e testados localmente; homologação dos limites administrativos e licença permanecem pendentes. |
| Q4 | Resolvida | Um cão por ocorrência. Matilha serve ao gerenciamento; confirmar no texto do formulário se a quantidade inclui o cão principal. |
| Q5 | Parcialmente resolvida | Servidor distingue e altera tipos de contato; público mantém os dois menus. Validar a taxonomia e os indicadores propostos. |
| Q6 | Resolvida | Vacinação somente sim ou não. |
| Q7 | Resolvida | Leitura global e credenciais locais com hash de senha. |
| Q8 | Resolvida | Servidores escolhem conteúdo e período do relatório. |
| Q9 | Resolvida | D9 define códigos derivados de IDs gerados pelo banco. |
| Q10 | Resolvida | Público apenas registra; gestão exclusiva dos servidores. |
| Q11 | Parcialmente resolvida | Operação pelas funcionárias da Vigilância Sanitária; demais condições de operação permanecem pendentes. |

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
- [Portal GeoCIGA Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo), fonte geográfica determinada pelo solicitante; serviços e camadas estão documentados em [backend/database/boundaries/README.md](backend/database/boundaries/README.md).
- Referências visuais e operacionais oficiais do município pendentes de fornecimento e validação.

<a id="history"></a>
## 13. Histórico do documento

| Versão | Data | Status | Autoria | Alterações |
| --- | --- | --- | --- | --- |
| 0.4 | 2026-12-02 | Rascunho para validação municipal | Elaboração técnica assistida por IA | Registrar implementação local GeoCIGA, testes e pendências de homologação. |
| 0.3 | 2026-11-28 | Rascunho para validação | Elaboração técnica assistida por IA | Definir D10 e atualizar Q3 com GeoCIGA Canoinhas como fonte geográfica. |
| 0.2 | 2026-11-28 | Rascunho para validação | Elaboração técnica assistida por IA | Incorporar respostas Q1–Q11, revisar D3/D5 e definir D8/D9, MVC, estrutura, imagens e qualidade de código. |
| 0.1 | 2026-11-28 | Rascunho para validação | Elaboração técnica assistida por IA | Especificação inicial dos requisitos, propostas D1–D7, arquitetura, critérios de aceite, falhas e questões em aberto. |

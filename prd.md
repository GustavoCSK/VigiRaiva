```markdown
# PRD - Projeto Vigiraiva

> **Documento de Requisitos de Produto**
> **Tipo:** Projeto de Extensão Universitária de Utilidade Pública (IFSC × Prefeitura Municipal de Canoinhas)
> **Versão:** 2.0, revisada com as respostas da Vigilância Sanitária (e-mail de 11/11/2026)

---

## 1. Visão Geral e Problema

O município apresenta elevada incidência de acidentes envolvendo cães errantes. Isso configura um importante problema de saúde pública, com risco de transmissão de raiva e outras zoonoses, além de agravos físicos e impactos sociais. Hoje faltam dados georreferenciados para identificar os focos críticos, priorizar ações preventivas e direcionar os recursos públicos de controle de animais errantes.

### Objetivo principal

Transformar os registros feitos pela população em um **mapa pontuado e georreferenciado**. Com a evolução dos registros, esse mapa deve revelar os **hotspots de agressões** no município.

### Objetivos do sistema

- **Georreferenciar cães errantes:** localização (GPS), fotos e características básicas de cada animal.
- **Registrar agressões/mordidas:** local, horário e características do animal; a avaliação das lesões fica a cargo da equipe de saúde.
- **Visualização para a vigilância:** mapa de pontos, mapa de calor, filtros, estatísticas e relatórios.
- **Participação comunitária:** registro anônimo, rápido e com poucos campos.

### Fora do escopo (decisão da Vigilância)

- Campo de "fêmea no cio".
- Priorização automática de castração.
- Classificação de "comportamento" (substituída apenas por "agressivo: sim/não").

---

## 2. Personas e Jornada do Usuário

### Persona A: Cidadão / População (usuário anônimo)

- **Perfil:** morador que avistou um cão errante ou presenciou/sofreu uma agressão.
- **Necessidade:** formulário curto, sem login e sem identificação.
- **Jornada:**
    1. Acessa a página pública (QR Code ou link da Prefeitura).
    2. Escolhe **"Avistei um cão"** ou **"Houve uma agressão/mordida"**.
    3. Informa o local (GPS do navegador ou ponto no mapa).
    4. Preenche os campos básicos (seção 3.1) e anexa fotos (opcional, várias).
    5. Envia e recebe um **número de protocolo**.

### Persona B: Agente de Saúde Animal (ACE / ACS)

- **Perfil:** profissional de campo que faz rondas e vistorias.
- **Necessidade:** cadastro rápido no celular, GPS automático, fotos.
- **Jornada:**
    1. Faz login no app web.
    2. Cadastra um animal ou valida uma denúncia em campo.
    3. Vincula registros da população a um animal já cadastrado.

### Persona C: Profissional de Saúde (equipe de vigilância / atendimento)

- **Perfil:** profissional que atende os casos de agressão.
- **Necessidade:** uma **aba própria** para completar o cadastro com os dados técnicos (seção 3.2).
- **Jornada:**
    1. Abre o registro de agressão na fila.
    2. Preenche as características das lesões, se já houve ataque, vacinação e castração.
    3. Salva; o registro passa a compor as estatísticas oficiais.

### Persona D: Gestor de Zoonoses / Vigilância Sanitária

- **Perfil:** coordenação municipal de saúde pública.
- **Necessidade:** painel com mapa, filtros, estatísticas e relatórios.
- **Jornada:**
    1. Visualiza o mapa de pontos e o mapa de calor de agressões.
    2. Acompanha a fila de triagem e os alertas.
    3. Gera relatórios para prestação de contas (CIB, vigilância estadual, Ministério Público, Câmara de Vereadores).

---

## 3. Campos de Cadastro

### 3.1 Formulário da população (aba pública — campos básicos)

| Campo | Tipo | Obrigatório |
| --- | --- | --- |
| Tipo de registro | Avistei um cão / Houve agressão ou mordida | Sim |
| Localização | GPS ou ponto no mapa | Sim |
| Data e horário | Data/hora (padrão: agora) | Sim |
| Fotos | Várias imagens | Não |
| Porte | Pequeno / Médio / Grande | Sim |
| Agressivo? | Sim / Não | Sim |
| Condição aparente | Aparentemente saudável / Emagrecido / Machucado | Sim |
| Estava em grupo? | Sim / Não | Sim |
| Quantos cães? | Número | Não |
| Ponto de referência / descrição | Texto curto | Não |

### 3.2 Aba do profissional de saúde (campos técnicos)

| Campo | Tipo |
| --- | --- |
| Já houve ataque? | Sim / Não |
| Características das lesões | Múltipla escolha: Profundo, Corte, Lacerado, Arranhão, Lambedura, Perfurante |
| Vacinado? | Sim / Não |
| Castrado? | Sim / Não / Em andamento |
| Observações | Texto |

> A avaliação da gravidade **não** é feita pelo cidadão. Ela é derivada das características das lesões registradas pelo profissional de saúde.

---

## 4. Regras de Negócio (RN)

- **RN01 - Triagem de registros anônimos:** todo registro da população entra com status `pendente`. Ele aparece no mapa da vigilância (com marcador diferenciado), mas só compõe **estatísticas e relatórios oficiais** após validação por agente ou profissional de saúde.
- **RN02 - Avaliação das lesões:** as características das lesões são marcadas exclusivamente pelo profissional de saúde, podendo haver mais de uma por agressão.
- **RN03 - Alerta de bairro:** o sistema sinaliza o bairro quando houver **3 ou mais agressões validadas no mesmo bairro em 15 dias**.
- **RN04 - Anonimato garantido:** registros da população não armazenam IP, cookies de identificação nem dados pessoais.
- **RN05 - Agrupamento por animal:** vários registros referentes ao mesmo cão podem ser vinculados a um único cadastro de animal pelo agente.
- **RN06 - Formulário mínimo:** o formulário público deve conter apenas os campos da seção 3.1, para não desestimular o registro.

---

## 5. Métricas de Sucesso

- Número de registros da população por mês.
- Tempo médio entre o registro e a validação (meta: até 7 dias).
- Percentual de registros validados vs. rejeitados.
- Número de animais cadastrados e percentual vacinados/castrados.
- Bairros com alerta ativo ao longo do tempo.
- Tempo médio de preenchimento do formulário público (meta: menos de 1 minuto).

---

## 6. Questões em aberto (levar à reunião)

1. Os alertas ficam visíveis para o cidadão ou só para a vigilância?
não tem alertas
2. Quais filtros a vigilância precisa no painel 
período, bairro, tipo, status, porte
3. O que deve conter o relatório automático e com que frequência ele é gerado?
sem relatorio automático
4. Haverá relatório manual por período? Com os mesmos campos ou campos escolhidos pelo agente?
checkbox com todas as informações disponiveis para o relatório, o relatório deve ser gerado somente quando o agente quiser.
5. Como registrar **recolhimentos** (a resposta 12 tratou só de vacina e castração)?
sim, não ou em andamento
6. Cães da mesma matilha devem ficar associados entre si?
sim
7. As UBS também registram agressões? Com qual perfil de acesso?
mesmo perfil do publico
8. O que torna uma agressão "urgente" na fila: qualquer agressão relatada pelo cidadão, ou só após a avaliação das lesões?
sem classificação de urgência
9. Confirmar a regra do alerta: 3 agressões em 15 dias por bairro (documento impresso) ou por raio de distância?
alerta toda vez que é registrada uma mordedura

alertas devem aparecer na tela inicial como lidos e não lidos.
status em cada registro
campo de cadastro de status, que serão vinculados ao registro
cada regsitro deve gerar um protocolo
```
# Documentação - Vigiraiva

Atualizações do sistema e decisões feitas a partir dos pedidos da Vigilância Sanitária de Canoinhas.

> Última atualização: 25/11/2026.

---

## 1. Atualização de 25/11/2026

Mudanças pedidas pela Vigilância Sanitária e apresentadas no Laboratório 12 em 25/11/2026.

### 1.1 Identidade visual e textos

- A cor de destaque passou a ser o **azul da Prefeitura de Canoinhas**, **`#0F5C99`**. Ela é usada em botões, links, foco e ícone. No tema escuro, a versão clara é **`#6CB4E8`**.
- No topo e no rodapé da página pública, "IFSC e Prefeitura de Canoinhas" foi trocado por **"Vigilância Sanitária de Canoinhas"**.
- A página inicial ganhou a orientação **"Inicie clicando em uma das opções abaixo."**
- Por segurança, os ícones são **SVG próprios** e a fonte é a **do sistema**, sem scripts nem fontes de terceiros. A política de conteúdo do site bloqueia esses recursos.
- O ícone do sistema é um escudo branco com "check" sobre o azul.

### 1.2 Relatórios com gráficos e PDF

- O relatório mostra **gráficos de barras** por **bairro**, **tipo de ocorrência** (agressão/mordida ou avistamento), **porte** e **status**.
- O botão "Baixar CSV" deu lugar a **"Baixar PDF"**. O CSV é difícil de ler e não foi pedido para integração com outro sistema, mas continua disponível pela API (`formato: "csv"`).
- O PDF, em A4 deitado, tem:
  - cabeçalho da Vigilância Sanitária;
  - filtros usados;
  - total de registros;
  - data e responsável pela geração;
  - os quatro gráficos;
  - a tabela com os campos marcados, com o cabeçalho repetido a cada página;
  - numeração "Página X de Y".
- O PDF é gerado no servidor, sem bibliotecas externas (`App\Core\Pdf` e `App\Services\RelatorioPdfService`).
- Só entram registros com status que conta nas estatísticas.

### 1.3 Tela "Fotos dos animais" (painel da equipe)

- Mostra lado a lado os registros que têm foto. Cada registro aparece com protocolo, tipo, porte, condição, data, bairro e status.
- Serve para reconhecer **denúncias repetidas do mesmo cão**: a equipe marca os registros e clica em **"Juntar no mesmo animal"**.
- Os registros vão para um animal já cadastrado, informando o código, ou para um **animal novo**, criado com os dados do primeiro registro.
- A junção é feita **toda de uma vez**: ou todos os registros são vinculados, ou nenhum. O limite é de **50 registros por vez**.
- Tem filtros de período, bairro, tipo, status e porte, e a opção "mostrar só registros sem animal vinculado".
- Acesso: perfis **Agente, Gestor e Administrador**.

### 1.4 Localização no formulário público

- O bloco "Onde foi?" orienta em destaque: **"Ative a localização do seu aparelho e toque em 'Usar minha localização', ou toque no mapa em cima do local onde aconteceu."**
- As mensagens de erro da localização seguem o mesmo texto.
- Nenhum site consegue a posição do aparelho sem que a pessoa ligue a localização e permita o acesso. Por isso o mapa continua sendo a alternativa.
  - **Computador:** é preciso ligar a localização do Windows (Configurações > Privacidade > Localização). Sem GPS, a posição é estimada pelo Wi-Fi e pode errar algumas centenas de metros.
  - **Celular:** a localização exige o site publicado com **HTTPS**.

### 1.5 Segurança: Cloudflare

- **Cloudflare Turnstile** ("Não sou um robô") no formulário público e no login da equipe, para barrar envios automáticos.
  - Fica desligado até as variáveis de ambiente `VIGIRAIVA_TURNSTILE_SITE_KEY` e `VIGIRAIVA_TURNSTILE_SECRET_KEY` serem configuradas no servidor.
  - A chave pública vai para o navegador por `GET /api/opcoes`. O token é conferido no servidor.
  - Se o Cloudflare não responder, o envio é recusado com um pedido para tentar de novo. A verificação não é pulada.
  - O endereço de internet do cidadão **não** é enviado ao Cloudflare. Quando a verificação está ligada, o rodapé do formulário avisa que o widget se conecta aos servidores do Cloudflare.
  - A política de conteúdo (CSP) libera só `https://challenges.cloudflare.com` em `script-src` e `frame-src`.
- O guia de publicação atrás do proxy do Cloudflare está no `INSTALACAO.md`, seção 7. Ele cobre HTTPS Full (strict), WAF, Bot Fight Mode, limite de requisições no login e no envio público, e API sem cache.

### 1.6 Abrir o sistema com dois cliques

- Na pasta do projeto, o atalho **Vigiraiva**, com ícone próprio, liga o servidor numa janela minimizada e abre o navegador em http://localhost:8000.
- Na primeira vez, rode o **`criar-atalho.cmd`** para gerar o atalho. Rode de novo se a pasta mudar de lugar. O `abrir-vigiraiva.cmd` faz a mesma coisa sem o atalho.
- Para desligar o sistema, feche a janela "Vigiraiva - servidor".

---

## 2. Rotas novas da API

| Método | Rota | Acesso | Descrição |
| --- | --- | --- | --- |
| POST | `/api/relatorios` com `formato: "pdf"` | Equipe | Relatório em PDF com gráficos e tabela |
| GET | `/api/registros/galeria` | Agente, Gestor, Admin | Registros com fotos (filtros de período, bairro, tipo, status e porte; `sem_animal=1`) |
| POST | `/api/animais/juntar-registros` | Agente, Gestor, Admin | Vincula vários registros ao mesmo animal: `{ registro_ids: [...], animal_id?: n }` |

---

## 3. Regras novas

- **Juntar denúncias pelas fotos:** vários registros podem ser vinculados ao mesmo animal, novo ou existente, numa única operação de até 50 registros. Ou todos são vinculados, ou nenhum.
- **Verificação anti-robô:** com o Turnstile ligado, o formulário público e o login só aceitam o envio com a verificação válida. O IP do cidadão não é enviado ao Cloudflare.

---

## 4. Testes

- Os 56 testes de segurança automáticos (`testes/seguranca.sh`) continuaram passando.
- Também foram testados:
  - a geração do PDF pela API, aberto num leitor de PDF;
  - a tela de fotos e a junção de registros, inclusive com lista vazia, animal inexistente e falta do token CSRF;
  - o Turnstile com as chaves de teste do Cloudflare: aprova com token e recusa sem token ou com a chave que sempre recusa.

---

## 5. Pendências

- O logotipo da Prefeitura ainda não está no cabeçalho do site.
- Criar as chaves do Cloudflare Turnstile para o domínio definitivo e configurá-las no servidor.
- Publicar em servidor com HTTPS e testar a localização num celular de verdade.

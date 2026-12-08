# Interface VigiRaiva

## Referências verificadas em 2026-11-28 e 2026-11-29

- [Portal do Cidadão de Canoinhas](https://canoinhas.atende.net/cidadao): usa identificação textual municipal, brasão, menu de serviços e recursos de acessibilidade. A tipografia observada no navegador é Rubik/Kanit; a interface do VigiRaiva mantém fontes do sistema para evitar dependência externa.
- [Portal de Transparência de Canoinhas](https://canoinhas.atende.net/transparencia/): referência para a organização de informação institucional em navegação e conteúdo.
- [CigaGEO público de Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo) e [WMS público](https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms?SERVICE=WMS&REQUEST=GetCapabilities): origem das camadas `canoinhas:limite_municipal` e `canoinhas:bairro`. Extração, CRS:84, normalização e metadados estão em `backend/database/boundaries/README.md` e `ciga-metadata.json`.
- [Crédito e política dos mapas do OpenStreetMap](https://www.openstreetmap.org/copyright): provedor da camada opcional de mapa-base, com atribuição visível após ativação.

## Decisões provisórias

A marca “V” e as cores azul/verde do VigiRaiva são uma proposta de interface; não representam brasão ou identidade oficial aprovada. A Prefeitura deve validar marca, paleta, tipografia e textos antes da publicação. Limite e 15 bairros são carregados de `GET /api/territorio` e desenhados sobre o mapa; a lista, o mapa de calor e o PDF aceitam os mesmos filtros de bairro e situação territorial. “Sem bairro atribuído” inclui área sem cobertura e sobreposição; o filtro de situação os distingue. O mapa inicial enquadra o limite municipal e recentra um ponto marcado. Os círculos de concentração têm peso igual. A entrada por coordenadas continua disponível quando GPS ou camada territorial falham. Os direitos de redistribuição das geometrias CigaGEO e a homologação municipal estão pendentes; não publicar. O aviso de privacidade municipal e o modelo visual do PDF também continuam pendentes.

Por decisão provisória SEC-07, o mapa-base externo inicia desligado em cada página. Contorno municipal, bairros, marcação por clique, GPS, pontos e calor continuam operando sem tiles. A pessoa pode ativar explicitamente os tiles do OpenStreetMap após ler o aviso de que o provedor receberá seu IP, a origem do site e a área visualizada; a escolha dura apenas até sair ou recarregar a página. A URL dos tiles contém apenas coordenadas da visualização, sem nomes, CPF, telefone ou detalhes de ocorrências. O navegador envia somente a origem do VigiRaiva no cabeçalho `Referer`, conforme a [política de uso de tiles do OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/). Não há prefetch ou preconnect ao provedor. Após a ativação, o crédito do OpenStreetMap aparece junto ao mapa. Esta opção não equivale à homologação municipal.

## Execução e testes

O frontend é servido por `php -S localhost:8000 -t frontend tools/dev-router.php`, na mesma origem da API. Execute os testes de regras com `node --test frontend/tests/*.test.mjs`. Os fluxos internos exigem conta criada pelo script do backend; não há conta padrão.

## Revisão local de acessibilidade — CA16 parcial

Em 2026-12-02, foram verificados localmente os fluxos público e interno em desktop e celular: idioma e viewport, rótulos de formulário, ordem de foco, foco visível, mensagens de erro, alvos de toque, ausência de rolagem horizontal, contraste dos controles principais e uso sem tiles externos. A validação corrigiu o foco do primeiro erro para seguir a ordem visual, associou mensagens de campo com `aria-describedby` e `aria-invalid`, e ampliou links tocáveis do fluxo. O painel e o mapa interno preservaram navegação por teclado, filtros e contorno municipal sem tiles até a escolha explícita.

Essa é evidência técnica local, não a aprovação integral de CA16. Leitor de tela com pessoas usuárias, combinações de navegador/dispositivo, GPS concedido e homologação visual municipal permanecem para a rodada de QA e homologação externa.

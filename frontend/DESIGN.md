# Interface VigiRaiva

## Referências verificadas em 2026-11-28 e 2026-11-29

- [Portal do Cidadão de Canoinhas](https://canoinhas.atende.net/cidadao): usa identificação textual municipal, brasão, menu de serviços e recursos de acessibilidade. A tipografia observada no navegador é Rubik/Kanit; a interface do VigiRaiva mantém fontes do sistema para evitar dependência externa.
- [Portal de Transparência de Canoinhas](https://canoinhas.atende.net/transparencia/): referência para a organização de informação institucional em navegação e conteúdo.
- [CigaGEO público de Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo) e [WMS público](https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms?SERVICE=WMS&REQUEST=GetCapabilities): origem das camadas `canoinhas:limite_municipal` e `canoinhas:bairro`. Extração, CRS:84, normalização e metadados estão em `backend/database/boundaries/README.md` e `ciga-metadata.json`.
- [Crédito e política dos mapas do OpenStreetMap](https://www.openstreetmap.org/copyright): provedor do mapa-base automático, com atribuição visível no mapa.

## Decisões provisórias

A marca “V” e as cores azul/verde do VigiRaiva são uma proposta de interface; não representam brasão ou identidade oficial aprovada. A Prefeitura deve validar marca, paleta, tipografia e textos antes da publicação. Limite e 15 bairros são carregados de `GET /api/territorio` e desenhados sobre o mapa; a lista, o mapa de calor e o PDF aceitam os mesmos filtros de bairro e situação territorial. “Sem bairro atribuído” inclui área sem cobertura e sobreposição; o filtro de situação os distingue. O mapa inicial enquadra o limite municipal e recentra um ponto marcado. Os círculos de concentração têm peso igual. A entrada por coordenadas continua disponível quando GPS ou camada territorial falham. Os direitos de redistribuição das geometrias CigaGEO e a homologação municipal estão pendentes; não publicar. O aviso de privacidade municipal e o modelo visual do PDF também continuam pendentes.

Em 2026-12-08, por solicitação do usuário, o mapa-base passou a carregar automaticamente. O OpenStreetMap recebe IP, origem do site e área visualizada; o aviso permanece visível. O navegador envia apenas a origem no Referer, usa o cache HTTP padrão e não faz prefetch. Os controles de zoom usam botões nativos e mantêm o centro do mapa. A atribuição fica no mapa. A decisão substitui a ativação opcional anterior e precisa ser refletida na política de privacidade de produção.

A busca sugere endereços após três caracteres e permite selecionar ou localizar com Enter/botão. Usa um extrato local OpenStreetMap de cobertura urbana parcial, com 379 registros, 41 com número. Sem número cadastrado, a posição é explicitamente aproximada. O texto digitado permanece no navegador. A fonte e a licença estão em `assets/data/README.md`. O mapa usa Leaflet 1.9.4 local com arraste, roda, teclado e gestos de pinça; mantém tiles OSM e atribuição.

## Estilo municipal — atualização 2026-12-08

Referência: `canoinhas.atende.net-DESIGN.md`. Adotados azul #4D7093, fundo #FBFBFB, textos #4F4F50/#646464, Rubik local (OFL), títulos compactos, componentes retos e superfícies sem sombra. Mantidos foco visível, rótulos persistentes e cores de validação para acessibilidade. Rótulos flutuantes não foram aplicados para evitar sobreposição nos formulários existentes. A conferência visual desta atualização ficou pendente por indisponibilidade do navegador; o mapa Leaflet anterior foi verificado com tiles reais, zoom e arraste.

## Execução e testes

O frontend é servido por `php -S localhost:8000 -t frontend tools/dev-router.php`, na mesma origem da API. Execute os testes de regras com `node --test frontend/tests/*.test.mjs`. Os fluxos internos exigem conta criada pelo script do backend; não há conta padrão.

## Revisão local de acessibilidade — CA16 parcial

Em 2026-12-02, foram verificados localmente os fluxos público e interno em desktop e celular: idioma e viewport, rótulos de formulário, ordem de foco, foco visível, mensagens de erro, alvos de toque, ausência de rolagem horizontal, contraste dos controles principais e uso sem tiles externos. A validação corrigiu o foco do primeiro erro para seguir a ordem visual, associou mensagens de campo com `aria-describedby` e `aria-invalid`, e ampliou links tocáveis do fluxo. O painel e o mapa interno preservaram navegação por teclado, filtros e contorno municipal sem tiles até a escolha explícita.

Essa é evidência técnica local, não a aprovação integral de CA16. Leitor de tela com pessoas usuárias, combinações de navegador/dispositivo, GPS concedido e homologação visual municipal permanecem para a rodada de QA e homologação externa.

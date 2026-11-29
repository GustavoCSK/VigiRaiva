# Interface VigiRaiva

## Referências verificadas em 2026-11-28 e 2026-11-29

- [Portal do Cidadão de Canoinhas](https://canoinhas.atende.net/cidadao): usa identificação textual municipal, brasão, menu de serviços e recursos de acessibilidade. A tipografia observada no navegador é Rubik/Kanit; a interface do VigiRaiva mantém fontes do sistema para evitar dependência externa.
- [Portal de Transparência de Canoinhas](https://canoinhas.atende.net/transparencia/): referência para a organização de informação institucional em navegação e conteúdo.
- [CigaGEO público de Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo) e [WMS público](https://maps.geo.ciga.sc.gov.br/portal/canoinhas/wms?SERVICE=WMS&REQUEST=GetCapabilities): origem das camadas `canoinhas:limite_municipal` e `canoinhas:bairro`. Extração, CRS:84, normalização e metadados estão em `backend/database/boundaries/README.md` e `ciga-metadata.json`.
- [Crédito e política dos mapas do OpenStreetMap](https://www.openstreetmap.org/copyright): base de mapa usada nesta implementação, com atribuição visível.

## Decisões provisórias

A marca “V” e as cores azul/verde do VigiRaiva são uma proposta de interface; não representam brasão ou identidade oficial aprovada. A Prefeitura deve validar marca, paleta, tipografia e textos antes da publicação. O mapa base usa tiles do OpenStreetMap com crédito visível. Limite e 15 bairros são carregados de `GET /api/territorio` e desenhados sobre o mapa; a lista, o mapa de calor e o PDF aceitam os mesmos filtros de bairro e situação territorial. “Sem bairro atribuído” inclui área sem cobertura e sobreposição; o filtro de situação os distingue. O mapa inicial enquadra o limite municipal e recentra um ponto marcado. Os círculos de concentração têm peso igual. A entrada por coordenadas continua disponível quando GPS, tiles ou camada territorial falham. Os direitos de redistribuição das geometrias CigaGEO e a homologação municipal estão pendentes; não publicar. O aviso de privacidade municipal e o modelo visual do PDF também continuam pendentes.

## Execução e testes

O frontend é servido por `php -S localhost:8000 -t frontend tools/dev-router.php`, na mesma origem da API. Execute os testes de regras com `node --test frontend/tests/*.test.mjs`. Os fluxos internos exigem conta criada pelo script do backend; não há conta padrão.

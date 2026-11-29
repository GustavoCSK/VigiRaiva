# Interface VigiRaiva

## Referências verificadas em 2026-11-28

- [Portal do Cidadão de Canoinhas](https://canoinhas.atende.net/cidadao): usa identificação textual municipal, brasão, menu de serviços e recursos de acessibilidade. A tipografia observada no navegador é Rubik/Kanit; a interface do VigiRaiva mantém fontes do sistema para evitar dependência externa.
- [Portal de Transparência de Canoinhas](https://canoinhas.atende.net/transparencia/): referência para a organização de informação institucional em navegação e conteúdo.
- [CigaGEO público de Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo): fonte municipal indicada para limite, bairros e demais dados territoriais. O portal expõe as camadas “Limite municipal” e “Bairro”; integração e procedência técnica dependem do contrato do backend.
- [Crédito e política dos mapas do OpenStreetMap](https://www.openstreetmap.org/copyright): base de mapa usada nesta implementação, com atribuição visível.

## Decisões provisórias

A marca “V” e as cores azul/verde do VigiRaiva são uma proposta de interface; não representam brasão ou identidade oficial aprovada. A Prefeitura deve validar marca, paleta, tipografia e textos antes da publicação. O mapa base usa tiles do OpenStreetMap e uma visualização de concentração por círculos sobrepostos. O enquadramento inicial está no centro de Canoinhas. A migração do polígono e dos bairros para dados CigaGEO está pendente de procedência e contrato HTTP confirmados pelo backend; a base anterior não atende à fonte municipal indicada. A entrada por coordenadas permite continuar quando GPS ou tiles falham. O aviso de privacidade municipal e o modelo visual do PDF continuam pendentes.

## Execução e testes

O frontend é servido por `php -S localhost:8000 -t frontend tools/dev-router.php`, na mesma origem da API. Execute os testes de regras com `node --test frontend/tests/*.test.mjs`. Os fluxos internos exigem conta criada pelo script do backend; não há conta padrão.

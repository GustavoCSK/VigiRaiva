# Busca local OpenStreetMap

`addresses.mjs` é um extrato derivado de dados OpenStreetMap, © colaboradores do OpenStreetMap, disponível sob [ODbL 1.0](https://opendatacommons.org/licenses/odbl/1-0/). Fonte: resposta Overpass obtida em 2026-12-08 de `https://overpass.private.coffee/api/interpreter`; timestamp da base informado na resposta: **2026-07-28T02:16:18Z**.

Cobertura parcial urbana de Canoinhas: vias nomeadas e endereços presentes no extrato, filtrados pelo polígono municipal CigaGEO. Não é um cadastro completo nem atualizado em tempo real. O identificador OSM de cada resultado está preservado. Endereços sem número são centros aproximados de vias; o usuário deve ajustar o ponto. A pesquisa ocorre no navegador, sem transmitir o texto digitado a serviços externos.

Para atualizar, extrair vias com `highway` e `name`, e objetos com `addr:street` e `addr:housenumber`, via Overpass; manter coordenadas/centros dentro do limite municipal, preservar IDs e data da fonte e substituir o módulo. Disponibilizar o módulo derivado sob ODbL junto à distribuição.

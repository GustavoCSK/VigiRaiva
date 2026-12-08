---
name: security-audit
description: Revisão defensiva de código e configuração do VigiRaiva e verificação de correções.
---

# Revisão defensiva do VigiRaiva

Use esta adaptação local ao revisar mudanças que afetam autenticação, permissões, dados pessoais, uploads, relatórios ou armazenamento. O projeto de referência é [Cloudflare Security Audit Skill](https://github.com/cloudflare/security-audit-skill). Consulte `LICENSE.upstream` para a licença da fonte.

1. Delimite o fluxo alterado. Identifique quem pode acioná-lo, quais dados entram, quais verificações ocorrem e o que pode sair pela API, pelo armazenamento ou por uma exportação.
2. Leia as rotas, os serviços e os testes existentes. Confira se as permissões são verificadas no backend e como o código protege dados pessoais e arquivos privados. Para uploads, confira tipos, cotas e localização dos arquivos. Para relatórios, confira filtros, limites e campos exportados.
3. Registre cada achado com arquivo, linha, condição observada no código e correção proposta. Identifique separadamente os pontos que ainda precisam de verificação.
4. Aplique as correções no escopo autorizado. Verifique com os testes existentes ou use dados sintéticos para cobrir uma regressão defensiva relevante.

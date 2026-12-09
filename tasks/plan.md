# Execução do plano integrado

Fonte: ../PLANO-DE-DESENVOLVIMENTO.md. Início: 08/12/2026.

## Base e entrega

- Repositório: https://github.com/GustavoCSK/VigiRaiva.
- Branch de integração e destino dos pushes: `v2-test`; base inicial `4317a42`.
- A autorização do solicitante cobre implementação e entrega por marcos. Não autoriza implantação em produção.
- Primeiro marco: M1 Fundação. M2–M6 seguem as dependências do plano aprovado.
- Backend mantém backend/, tools/ e CI. Frontend mantém frontend/. PO mantém este plano, checklist e documentação raiz. SEC revisa segurança; PO valida antes de marcar concluído e fazer commit/push.
- Durante trabalho compartilhado, implementadores não trocam branch nem fazem staging/commit/push. PO integra apenas arquivos revisados de cada marco.

## Decisões

Preservar aplicação existente e contratos compatíveis. Separar permissões de consulta pessoal das de exportação pessoal; o agente pode consultar contato, mas não exportá-lo. Migrações de usuários antigos não podem elevar privilégios implicitamente. Dados de demonstração ficam isolados de qualquer banco operacional. Nenhuma migração de acervo da main é necessária.

## Sequência

1. M1: matriz por ação, contratos de rotas, migrações incrementais, dados sintéticos, runtime e CI verificáveis.
2. M2: sessão pública sob demanda, orientação das fotos e fluxo A1 completo.
3. M3: contas, status, eventos, alertas individuais e repasse; A2/A5.
4. M4: saúde, matilhas, galeria e unificação com prévia integral; A3.
5. M5: registradas/fechadas e seleção comum em tela/PDF/mapa; A4.
6. M6: instalação Linux, carga, recuperação e candidata; A1–A6.

Checklist operacional: [todo.md](todo.md). Critérios de produto completos permanecem no plano original.

## Verificação inicial

Árvore limpa na leitura inicial. Os 16 testes Node passaram e `git diff --check` passou. PHP do sistema é 8.5.4, sem PDO SQLite e GD; não se executou a suíte PHP nessa configuração. Backend deve verificar o runtime alvo em fonte oficial, preparar execução reproduzível e registrar comandos e resultados. Relatos históricos de testes não contam como validação da nova entrega.

## Riscos e pendências

- Conferir a versão PHP estável mencionada no plano antes de fixar CI/runtime.
- Compatibilidade entre permissões antigas e novos perfis exige teste negativo de elevação.
- GPS em aparelho real, leitor de tela, homologação municipal e restauração no VPS exigem evidência específica; não presumir aprovação.
- Só marcar M1 concluído após revisão SEC, testes novos de migração/autorização e regressão da base.

## Continuação · 09/12/2026
M1 entregue em 8c448c0, com correção YAML 3872328; CI hospedada aprovada (run 48200647746). Árvore limpa antes da retomada. Usuário autorizou continuar todos os marcos restantes. M2 atribuído a Backend e Frontend; SEC e QA recebem a entrega concreta. A ordem M2–M6 e as responsabilidades permanecem. A cada retorno, PO encaminha correções, valida, entrega e inicia o marco seguinte sem reconfirmação. Produção continua fora do escopo autorizado.

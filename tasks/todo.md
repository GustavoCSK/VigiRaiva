# Execução rastreável

## M1 · Fundação (aceite local concluído; entrega remota pendente)

### T1 · Backend: matriz de perfis e contratos
- [x] Documentar rota, método, sessão, CSRF e permissão por ação.
- [x] Distinguir consulta pessoal, exportação pessoal e correção de unificação.
- [x] Preservar formato de sessão compatível e negar ações não autorizadas no servidor.
Verificação: testes positivos/negativos de permissões; visitante, três perfis e contas antigas. Dependência: nenhuma. Arquivos: AuthService, política de permissões/rotas, contrato API e testes, em fatias separadas.

### T2 · Backend: migração e demonstração isolada
- [x] Banco vazio e upgrade da versão 004 convergem para o esquema novo.
- [x] Reaplicar migrações preserva estado; usuários antigos não ganham privilégios.
- [x] Fixtures sintéticas cobrem perfis e não alteram banco operacional.
Verificação: comparação de esquema, integridade/chaves estrangeiras, repetição e permissões antes/depois. Dependência: T1. Arquivos: migração incremental, fixtures e teste dedicado.

### T3 · Backend: runtime e CI
- [x] Conferir PHP estável oficial, fixar versão testada e extensões necessárias.
- [x] Alinhar execução local reproduzível e CI.
- [x] Executar lint, PHP, Node, HTTP e concorrência e registrar falhas/limitações.
Verificação: comandos e saídas identificados por versão; primeira execução remota será verificada após push. Dependência: T1/T2 para suíte final. Arquivos: workflow, composer e documentação operacional.

### T4 · Frontend: compatibilidade de autorização
- [x] Conferir contrato com Backend e ajustar apenas controles afetados.
- [x] Exportação pessoal permanece desmarcada e indisponível sem permissão específica.
- [x] Testes Node e verificações pertinentes de teclado passam.
Verificação: cenários de agente/gestor/admin e contrato de sessão; registrar quando nenhuma mudança for necessária. Dependência: T1. Arquivos: cliente de sessão, controles afetados e testes.

### Checkpoint M1 · SEC e PO
- [x] SEC revisou entrega concreta; achados impeditivos corrigidos e retestados.
- [x] PO revisou diff e confirmou critérios e regressões.
- [x] Evidência e progresso atualizados em agents.md.
- [ ] Commit do marco e push para origin/v2-test; verificar CI remota.

## Próximos marcos
- [ ] M2: A1 e regressões do relato público.
- [ ] M3: A2/A5, fila, alertas, contas e repasse.
- [ ] M4: A3, saúde, matilhas e unificação.
- [ ] M5: A4, indicadores e PDF reconciliados.
- [ ] M6: A1–A6 e candidata instalável.

Detalhar cada próximo marco em tarefas pequenas antes de iniciá-lo. Não interpretar estes itens como implementados.

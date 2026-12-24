# Spec Delta

## ADDED Requirements

### Requirement: Fechamento de período
O admin com `financeiro.gerenciar` SHALL poder fechar uma competência (o mês atual ou um anterior) e
reabri-la com justificativa. As duas ações MUST gerar auditoria.

#### Scenario: Reabrir sem justificativa
- **WHEN** o admin tenta reabrir um mês fechado sem justificativa
- **THEN** o sistema recusa e o mês continua fechado

### Requirement: Trava de mês fechado
Num mês fechado, o sistema MUST recusar criar, editar, reclassificar ou excluir lançamentos
realizados cuja competência ou cujo mês da data de caixa seja esse mês. A trava vale para
lançamentos manuais e automáticos. A mensagem MUST orientar a fazer um lançamento de ajuste num mês
aberto. Contas previstas MUST continuar editáveis.

#### Scenario: Despesa retroativa
- **GIVEN** a competência 2036-03 fechada
- **WHEN** o admin lança uma despesa realizada na competência 2036-03
- **THEN** o sistema recusa e informa que a competência está fechada

#### Scenario: Excluir lançamento de mês fechado
- **GIVEN** uma despesa realizada de 2036-03, e o mês fechado depois disso
- **WHEN** o admin tenta excluí-la
- **THEN** o sistema recusa

#### Scenario: Baixa de conta de mês fechado
- **GIVEN** uma conta a pagar prevista com competência 2036-03 e o mês 2036-03 fechado
- **WHEN** o admin registra o pagamento em 2036-04
- **THEN** a baixa é registrada na competência 2036-04

### Requirement: Pacote mensal para o contador
O sistema SHALL gerar, para qualquer competência, um arquivo ZIP com:
- o CSV dos lançamentos por competência e o CSV por caixa;
- o CSV da DRE;
- os anexos dos lançamentos da competência;
- um índice que liga cada anexo ao seu lançamento.

#### Scenario: Pacote com anexo
- **GIVEN** uma despesa da competência com nota anexada
- **WHEN** o admin baixa o pacote dessa competência
- **THEN** o ZIP contém os dois CSVs, a DRE, a nota em `anexos/` e a linha dela em
  `anexos/indice.csv`

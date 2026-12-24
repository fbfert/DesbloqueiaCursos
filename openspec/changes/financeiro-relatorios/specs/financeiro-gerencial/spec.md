# Spec Delta

## ADDED Requirements

### Requirement: DRE gerencial
O sistema SHALL mostrar a DRE gerencial por competência, com até 12 meses em colunas e uma coluna
de total. A DRE MUST montar os grupos e os subtotais a partir do grupo da DRE de cada categoria e
MUST considerar só lançamentos realizados, sem transferências. A DRE SHALL poder ser baixada em
CSV.

#### Scenario: Subtotais
- **GIVEN** na competência:
  - receita de venda de R$ 1.000,00;
  - estorno de R$ 100,00;
  - taxa de R$ 30,00;
  - despesa operacional de R$ 200,00;
  - juros pagos de R$ 10,00
- **WHEN** o admin abre a DRE dessa competência
- **THEN** a receita líquida é R$ 900,00 e o lucro bruto é R$ 870,00
- **AND** o resultado operacional é R$ 670,00 e o resultado líquido é R$ 660,00

#### Scenario: Previsto fora da DRE
- **GIVEN** uma conta a pagar prevista na competência
- **WHEN** o admin abre a DRE
- **THEN** o valor não aparece

### Requirement: Fluxo de caixa previsto e realizado
O sistema SHALL mostrar, por mês:
- o saldo inicial;
- as entradas e saídas realizadas;
- as entradas e saídas previstas (contas em aberto pelo vencimento);
- o saldo final.

As contas vencidas e ainda em aberto MUST entrar no mês atual. O saldo final de um mês MUST ser o
saldo inicial do mês seguinte.

#### Scenario: Conta vencida no mês atual
- **GIVEN** uma conta a pagar em aberto que venceu no mês passado
- **WHEN** o admin abre o fluxo de caixa
- **THEN** o valor aparece nas saídas previstas do mês atual, e não do mês passado

#### Scenario: Encadeamento dos saldos
- **WHEN** o admin abre o fluxo de caixa de vários meses
- **THEN** o saldo inicial de cada mês é igual ao saldo final do mês anterior

### Requirement: Resultado por curso e por centro de custo
O sistema SHALL mostrar receitas, despesas e resultado por curso/evento, com abertura por turma, e
por centro de custo no período. Os lançamentos sem curso ou sem centro MUST aparecer numa linha
própria, para que o total feche com a DRE.

#### Scenario: Total fecha com a DRE
- **WHEN** o admin abre o resultado por curso de uma competência
- **THEN** a soma dos resultados, incluindo a linha "Sem curso", é igual ao resultado líquido da
  DRE da mesma competência

### Requirement: Gráfico do painel
O painel financeiro SHALL mostrar as receitas e as despesas realizadas dos últimos 6 meses num
gráfico de colunas. O gráfico MUST ter legenda, valor por barra ao passar o mouse e uma tabela com
os mesmos números.

#### Scenario: Tabela do gráfico
- **WHEN** o admin abre o painel financeiro
- **THEN** abaixo do gráfico há uma tabela com receitas, despesas e resultado de cada um dos 6 meses

# Spec Delta

## ADDED Requirements

### Requirement: Conta a pagar e a receber
O admin com `financeiro.gerenciar` SHALL lançar despesas e receitas como previstas, com vencimento.
Um lançamento previsto MUST NOT entrar no saldo das contas, no resultado nem na exportação para o
contador.

#### Scenario: Previsto fora do saldo
- **GIVEN** uma conta com saldo de R$ 1.000,00
- **WHEN** o admin lança uma despesa prevista de R$ 300,00 nessa conta
- **THEN** o saldo continua R$ 1.000,00
- **AND** a despesa aparece em "Contas a pagar" como em aberto

### Requirement: Parcelamento
Ao criar um lançamento previsto, o admin SHALL poder dividi-lo em até 60 parcelas mensais. A soma
das parcelas MUST ser igual ao valor informado, com o resto dos centavos na última parcela.

#### Scenario: Três parcelas
- **WHEN** o admin cria uma despesa prevista de R$ 100,00 em 3 parcelas com primeiro vencimento em
  31/01
- **THEN** são criadas 3 contas a pagar de R$ 33,33, R$ 33,33 e R$ 33,34
- **AND** os vencimentos são 31/01, o último dia de fevereiro e 31/03

### Requirement: Baixa de conta
O admin SHALL baixar uma conta prevista total ou parcialmente, informando data, conta, valor quitado,
juros/multa e desconto. A baixa MUST gerar um lançamento realizado com o valor quitado menos o
desconto. Juros e multa MUST gerar um lançamento realizado separado na categoria financeira do
sistema. Uma baixa MUST ser reversível com justificativa: ao desfazê-la, o valor volta a ficar em
aberto.

#### Scenario: Baixa parcial com juros
- **GIVEN** uma conta a pagar de R$ 500,00 em aberto
- **WHEN** o admin baixa R$ 200,00 com R$ 5,00 de juros
- **THEN** existe uma despesa realizada de R$ 200,00 na categoria da conta
- **AND** existe uma despesa realizada de R$ 5,00 em "Tarifas bancárias e juros"
- **AND** a conta a pagar continua em aberto com R$ 300,00

#### Scenario: Quitação com desconto
- **GIVEN** uma conta a pagar de R$ 300,00 em aberto
- **WHEN** o admin baixa os R$ 300,00 com R$ 30,00 de desconto
- **THEN** existe uma despesa realizada de R$ 270,00
- **AND** a conta a pagar fica quitada

#### Scenario: Desfazer baixa
- **GIVEN** uma conta quitada por uma baixa com juros
- **WHEN** o admin desfaz a baixa com justificativa
- **THEN** a despesa realizada e a de juros vão para a lixeira
- **AND** a conta volta a ficar em aberto com o valor quitado

#### Scenario: Valor acima do aberto
- **WHEN** o admin tenta baixar um valor maior que o valor em aberto
- **THEN** a baixa é recusada

### Requirement: Recorrência mensal
O admin SHALL cadastrar despesas e receitas recorrentes mensais. O sistema MUST gerar as contas
previstas até dois meses à frente sem duplicar.

#### Scenario: Geração sem duplicidade
- **GIVEN** uma recorrência ativa de R$ 1.200,00 com vencimento no dia 10, desde o mês atual
- **WHEN** a tela de contas é aberta duas vezes
- **THEN** existem exatamente três contas a pagar dessa recorrência, uma para cada um dos próximos
  três meses

### Requirement: Edição e desativação de recorrência
Ao editar uma recorrência, o sistema MUST atualizar as contas futuras em aberto e ainda não baixadas.
Ao desativá-la, essas contas MUST ser canceladas.

#### Scenario: Edição atualiza o futuro
- **WHEN** o admin muda o valor da recorrência para R$ 1.300,00
- **THEN** as contas futuras em aberto e não baixadas passam a R$ 1.300,00
- **AND** as já baixadas não mudam

### Requirement: Alerta de vencidos
O painel financeiro SHALL mostrar a quantidade e a soma das contas a pagar vencidas, das que vencem
nos próximos 7 dias e das contas a receber vencidas, com links para a lista filtrada.

#### Scenario: Conta vencida no painel
- **GIVEN** uma conta a pagar com vencimento ontem
- **WHEN** o admin abre o painel financeiro
- **THEN** o painel mostra 1 conta a pagar vencida, com o valor dela

# Spec Delta

## ADDED Requirements

### Requirement: Importação de extrato bancário
O admin com `financeiro.gerenciar` SHALL poder importar um extrato em OFX ou CSV numa conta
financeira. Reimportar o mesmo extrato MUST NOT duplicar linhas.

#### Scenario: Reimportar o mesmo OFX
- **GIVEN** um OFX com 3 transações já importado na conta
- **WHEN** o admin importa o mesmo arquivo de novo
- **THEN** nenhuma linha nova é criada e o resultado informa 3 linhas repetidas

#### Scenario: CSV com tarifas iguais no mesmo dia
- **WHEN** o admin importa um CSV com duas tarifas de R$ 5,00 no mesmo dia e com a mesma
  descrição
- **THEN** as duas viram linhas distintas

### Requirement: Conciliação de linhas do extrato
O sistema SHALL sugerir, para cada linha pendente, os lançamentos realizados da mesma conta e na
mesma direção, com data até 5 dias de diferença e ainda não conciliados. O admin SHALL poder
conciliar a linha com um ou mais lançamentos cuja soma seja igual ao valor da linha. A
conciliação automática SHALL conciliar só quando houver exatamente um candidato com valor igual e
data até 3 dias.

#### Scenario: Conciliação automática
- **GIVEN** uma linha de saída de R$ 89,90 em 10/03 e uma despesa de R$ 89,90 com data de caixa
  11/03 na mesma conta
- **WHEN** o admin executa a conciliação automática
- **THEN** a linha fica conciliada com essa despesa

#### Scenario: Soma diferente
- **WHEN** o admin tenta conciliar uma linha de R$ 100,00 com lançamentos que somam R$ 90,00
- **THEN** o sistema recusa e informa a diferença

#### Scenario: Lançamento já conciliado
- **GIVEN** uma despesa já conciliada com outra linha da conta
- **THEN** ela não aparece como sugestão nem pode ser conciliada de novo

### Requirement: Lançar a partir do extrato e regras
O admin SHALL poder criar um lançamento realizado a partir de uma linha pendente, que fica
conciliada com ele. Esse lançamento MUST respeitar o fechamento de período. Regras de
classificação por texto da descrição SHALL sugerir a categoria e permitir lançar em lote as
linhas pendentes que têm regra.

#### Scenario: Tarifa pela regra
- **GIVEN** a regra "TARIFA" → despesa "Tarifas bancárias"
- **AND** uma linha pendente "TARIFA PACOTE SERVICOS" de −R$ 39,90
- **WHEN** o admin usa "Lançar pelas regras"
- **THEN** é criada uma despesa de R$ 39,90 em "Tarifas bancárias", conciliada com a linha

#### Scenario: Linha de mês fechado
- **GIVEN** a competência da linha fechada
- **WHEN** o admin tenta lançar a partir dela
- **THEN** o sistema recusa com a mensagem do fechamento e a linha continua pendente

### Requirement: Ignorar e desfazer
O admin SHALL poder ignorar uma linha, informando o motivo, e desfazer a conciliação de uma linha,
que volta a ficar pendente. As duas ações MUST ficar na auditoria.

#### Scenario: Desfazer
- **WHEN** o admin desfaz a conciliação de uma linha
- **THEN** a linha volta a pendente e o lançamento volta a aparecer como sugestão

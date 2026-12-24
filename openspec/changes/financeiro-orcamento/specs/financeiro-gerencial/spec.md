# Spec Delta

## ADDED Requirements

### Requirement: Orçamento mensal por categoria
O admin com `financeiro.gerenciar` SHALL poder definir um valor orçado por categoria e por mês. Um
valor vazio ou zero MUST remover o orçamento. Um valor inválido MUST recusar o salvamento inteiro,
sem gravar nada.

#### Scenario: Repetir o valor no ano
- **WHEN** o admin salva R$ 500,00 em todos os meses de 2036 para "Marketing"
- **THEN** existem 12 orçamentos de R$ 500,00 para essa categoria em 2036

#### Scenario: Valor inválido
- **WHEN** o admin salva um valor negativo em uma das categorias
- **THEN** nada é gravado e o sistema indica a categoria com erro

### Requirement: Acompanhamento do orçamento
O sistema SHALL mostrar, para a competência escolhida, cada categoria orçada com:
- o orçado;
- o realizado (incluindo as subcategorias);
- o previsto em aberto;
- o percentual usado;
- a situação em texto.

Uma despesa MUST ficar "Estourado" acima de 100% e "Atenção" a partir de 80%.

#### Scenario: Categoria estourada
- **GIVEN** orçamento de R$ 1.000,00 para "Marketing" em março de 2036
- **AND** despesas realizadas de R$ 1.200,00 nessa categoria e competência
- **WHEN** o admin abre o acompanhamento de março de 2036
- **THEN** "Marketing" aparece como "Estourado", com 120%

#### Scenario: Subcategoria soma no pai
- **GIVEN** orçamento na categoria-pai e uma despesa realizada numa subcategoria dela
- **WHEN** o admin abre o acompanhamento
- **THEN** o realizado do pai inclui a despesa da subcategoria

### Requirement: Aviso de estouro
O painel financeiro SHALL mostrar quantas categorias de despesa estouraram o orçamento no mês
atual. Ao salvar uma despesa que faz a categoria (ou a categoria-pai) passar do orçado, somando o
realizado e o previsto, o sistema SHALL avisar na mensagem de sucesso. O aviso MUST NOT impedir o
salvamento.

#### Scenario: Aviso ao lançar
- **GIVEN** orçamento de R$ 100,00 e R$ 80,00 já realizados na categoria
- **WHEN** o admin lança uma despesa de R$ 50,00 na mesma categoria e competência
- **THEN** o lançamento é salvo e a mensagem avisa que a categoria passou do orçamento

# Spec Delta

## ADDED Requirements

### Requirement: Favorecidos
O admin com `financeiro.gerenciar` SHALL cadastrar favorecidos (fornecedores, prestadores e
clientes avulsos) como pessoa física ou jurídica. O cadastro MAY ter:
- CPF ou CNPJ;
- e-mail e telefone;
- chave PIX e dados bancários;
- categoria padrão;
- observações.

Quando informado, o CPF ou CNPJ MUST ter dígitos verificadores válidos e MUST ser único entre os
favorecidos não excluídos. Favorecido com lançamentos MUST NOT ser excluído, só desativado. A exclusão
MUST exigir justificativa e passar pela lixeira.

#### Scenario: CNPJ inválido
- **WHEN** o admin salva um favorecido PJ com CNPJ de dígito verificador errado
- **THEN** o cadastro é recusado com a mensagem de CNPJ inválido

#### Scenario: Documento repetido
- **GIVEN** um favorecido com o CNPJ 11.222.333/0001-81
- **WHEN** o admin cadastra outro favorecido com o mesmo CNPJ
- **THEN** o cadastro é recusado e a mensagem informa o nome do favorecido que já usa o documento

#### Scenario: Favorecido com lançamento
- **GIVEN** um favorecido ligado a um lançamento
- **WHEN** o admin tenta excluí-lo
- **THEN** o sistema recusa e orienta a desativá-lo

### Requirement: Lançamento com favorecido
O lançamento manual SHALL aceitar um favorecido opcional. Um favorecido desativado MUST NOT ser
escolhido num lançamento novo, mas MUST continuar num lançamento que já o tinha. A lista de
lançamentos SHALL filtrar por favorecido. A exportação para o contador MUST trazer, em cada linha,
o nome e o CPF/CNPJ do favorecido.

#### Scenario: Total por favorecido
- **GIVEN** duas despesas realizadas de R$ 100,00 e R$ 50,00 para o mesmo favorecido nos últimos
  12 meses
- **WHEN** o admin abre a lista de favorecidos
- **THEN** o favorecido mostra R$ 150,00 pagos

#### Scenario: Favorecido desativado
- **GIVEN** um favorecido desativado
- **WHEN** o admin tenta usá-lo num lançamento novo
- **THEN** o lançamento é recusado com a mensagem de favorecido desativado

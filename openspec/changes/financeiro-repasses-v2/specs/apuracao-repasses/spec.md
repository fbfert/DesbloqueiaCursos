# Spec Delta

## ADDED Requirements

### Requirement: Regra de repasse por curso ou turma
O admin com `financeiro.gerenciar` SHALL poder cadastrar uma regra de repasse por curso ou por turma,
dividindo igualmente ou com percentual por professor. O percentual total MUST NOT passar do teto
configurado, que é no máximo 75%. A apuração MUST aplicar a regra da turma, depois a regra do curso,
e sem regra MUST manter o teto dividido igualmente entre os professores vinculados.

#### Scenario: Regra com percentual por professor
- **GIVEN** uma regra do curso com o professor A em 40% e o professor B em 20%
- **WHEN** a competência é apurada com base líquida de R$ 1.000,00 nesse curso
- **THEN** A recebe R$ 400,00 brutos e B recebe R$ 200,00 brutos

#### Scenario: Regra acima do teto
- **WHEN** o admin salva uma regra com percentual total de 80%
- **THEN** o sistema recusa, informando o teto

#### Scenario: Turma antes do curso
- **GIVEN** uma regra do curso com 50% e uma regra da turma T com 30%
- **WHEN** a competência é apurada
- **THEN** o rateio da turma T usa 30%, e o das outras turmas usa 50%

#### Scenario: Sem regra
- **GIVEN** um curso sem regra, com dois professores vinculados e teto de 75%
- **WHEN** a competência é apurada
- **THEN** cada professor fica com 37,5%

### Requirement: Extrato do professor
O professor SHALL ver o extrato dos próprios repasses: cada repasse aberto por curso e turma, os
ajustes descontados, a situação em português e os ajustes pendentes. O professor MUST NOT ver o
extrato de outro professor. O admin com `financeiro.ver` SHALL ver o extrato de qualquer professor.

#### Scenario: Repasse com ajuste descontado
- **GIVEN** um repasse que descontou um ajuste de R$ 50,00
- **WHEN** o professor abre o extrato
- **THEN** o repasse mostra as participações por curso e o ajuste de R$ 50,00

### Requirement: Ajuste manual
O admin com `financeiro.gerenciar` SHALL poder criar um ajuste de débito avulso para um professor,
com descrição obrigatória e auditoria. O ajuste MUST ser descontado no próximo repasse, como o
ajuste de reembolso.

#### Scenario: Ajuste manual descontado
- **GIVEN** um ajuste manual de R$ 100,00 para o professor
- **WHEN** são gerados repasses em que ele teria R$ 300,00 líquidos
- **THEN** o repasse fica com R$ 200,00 líquidos

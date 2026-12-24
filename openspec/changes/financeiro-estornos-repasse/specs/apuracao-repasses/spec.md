# Spec Delta

## ADDED Requirements

### Requirement: Ajuste de repasse por reembolso
Quando um pedido é reembolsado depois que a apuração da competência dele gerou repasses, o sistema
MUST criar um ajuste pendente para cada professor que recebeu por item desse pedido. O valor MUST
ser a parte líquida do professor naquele item. A criação MUST ser idempotente. A soma dos ajustes
de um participante MUST NOT passar do valor líquido dele.

#### Scenario: Reembolso depois dos repasses
- **GIVEN** um pedido de R$ 100,00 incluído na apuração de setembro
- **AND** a apuração já gerou repasses, com um professor recebendo 50% líquido de um rateio de base
  R$ 100,00
- **WHEN** o pedido é reembolsado em outubro
- **THEN** é criado um ajuste pendente de R$ 50,00 para esse professor
- **AND** processar o mesmo reembolso de novo não cria outro ajuste

#### Scenario: Reembolso antes dos repasses
- **GIVEN** a apuração de setembro ainda sem repasses
- **WHEN** um pedido de setembro é reembolsado
- **THEN** nenhum ajuste é criado

### Requirement: Desconto do ajuste no próximo repasse
Ao gerar os repasses de uma apuração, o sistema MUST descontar os ajustes pendentes de cada
professor do valor líquido do repasse, do mais antigo para o mais novo. O valor líquido MUST NOT
ficar negativo. A parte de um ajuste que não couber MUST continuar pendente. O repasse MUST guardar
o total descontado.

#### Scenario: Desconto total
- **GIVEN** um ajuste pendente de R$ 50,00
- **WHEN** são gerados repasses em que o professor teria R$ 200,00 líquidos
- **THEN** o repasse fica com R$ 150,00 líquidos e R$ 50,00 de ajustes
- **AND** o ajuste fica "descontado", ligado ao repasse

#### Scenario: Desconto parcial
- **GIVEN** um ajuste pendente de R$ 50,00
- **WHEN** são gerados repasses em que o professor teria R$ 30,00 líquidos
- **THEN** o repasse fica com R$ 0,00 líquido e R$ 30,00 de ajustes
- **AND** um ajuste de R$ 20,00 continua pendente

### Requirement: Dispensa de ajuste
O admin com `financeiro.gerenciar` SHALL poder dispensar um ajuste pendente. A dispensa MUST exigir
justificativa e MUST gerar auditoria. Um ajuste dispensado MUST NOT ser descontado.

#### Scenario: Dispensar sem justificativa
- **WHEN** o admin tenta dispensar um ajuste sem justificativa
- **THEN** o sistema recusa e o ajuste continua pendente

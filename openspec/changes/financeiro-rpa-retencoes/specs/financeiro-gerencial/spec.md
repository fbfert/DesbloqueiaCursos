# Spec Delta

## ADDED Requirements

### Requirement: Retenções informativas do professor PF
O sistema SHALL calcular, para cada repasse de professor pessoa física:
- o INSS do contribuinte individual, limitado ao teto;
- a cota patronal;
- o IRRF pela tabela progressiva com a redução da Lei 15.270/2025, usando a dedução legal ou o
  desconto simplificado, o que for mais favorável;
- o ISS do perfil.

O cálculo usa a tabela vigente na competência. Ele é informativo e MUST NOT alterar o valor
pago nem o rateio.

#### Scenario: Rendimento isento pela redução
- **GIVEN** a tabela 2026 e um professor PF sem dependentes
- **WHEN** o repasse bruto é R$ 4.000,00
- **THEN** o INSS é R$ 440,00 e o IRRF é R$ 0,00

#### Scenario: Rendimento na faixa de transição
- **GIVEN** a tabela 2026 e um professor PF sem dependentes
- **WHEN** o repasse bruto é R$ 6.000,00
- **THEN** o INSS é R$ 660,00
- **AND** o IRRF é o imposto da tabela sobre R$ 5.340,00 menos a redução
  (978,62 − 0,133145 × 6.000)

#### Scenario: INSS no teto
- **WHEN** o repasse bruto é R$ 10.000,00
- **THEN** o INSS é 11% de R$ 8.475,55

#### Scenario: Professor PJ
- **WHEN** o professor é pessoa jurídica
- **THEN** não há cálculo e o espelho informa que as retenções de PJ ficam com o contador

### Requirement: Espelho de RPA com o cálculo
O espelho de RPA SHALL mostrar:
- o bruto;
- cada tributo estimado com o passo a passo;
- o líquido estimado;
- o valor efetivamente retido e pago;
- o aviso de que os valores são informativos.

O sistema SHALL permitir regerar os espelhos de uma competência.

#### Scenario: Regerar após mudar o perfil
- **GIVEN** um espelho gerado com 0 dependentes
- **WHEN** o admin informa 2 dependentes e regera os espelhos do mês
- **THEN** o IRRF estimado do espelho é recalculado com as deduções

### Requirement: Relatório mensal de retenções
O sistema SHALL listar, por competência e por professor, o bruto, o INSS, a cota patronal, o
IRRF, o ISS e o líquido estimado, com os totais e a exportação em CSV.

#### Scenario: Professor sem perfil fiscal
- **WHEN** um professor com repasse no mês não tem perfil fiscal
- **THEN** o relatório o lista sem cálculo e avisa para cadastrar o perfil

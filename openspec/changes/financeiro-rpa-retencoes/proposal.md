# Proposal

## Why

Os professores pessoa física recebem os repasses por RPA (recibo de pagamento autônomo). Hoje o
espelho de RPA traz só três valores: bruto, uma "retenção" de percentual fixo cadastrada no perfil
fiscal e o líquido.

Por isso o admin não sabe quanto seria o INSS e o IRRF de cada repasse, nem quanto a empresa paga
de cota patronal. O contador precisa desses números para a GPS/DCTFWeb e para o DARF.

Esta é a fase 9 do plano: calcular INSS e IRRF como **informativo**, a partir de uma tabela de
alíquotas versionada por vigência, e mostrar o cálculo no espelho e num relatório mensal de
retenções.

**Decisão em aberto: o RPA é mesmo necessário?** O padrão escolhido é que o cálculo seja só
informativo:
- o valor pago ao professor e o rateio não mudam;
- a retenção que de fato desconta continua sendo o percentual do perfil fiscal, como hoje.

Assim o responsável e o contador conferem os números antes de decidir se passam a reter de verdade.

## What Changes

- **Tabelas de retenção por vigência** (`/admin/financeiro/retencoes/tabelas`). Cada vigência tem:
  - **INSS:** a alíquota do contribuinte individual, o teto e a cota patronal;
  - **IRRF:** as faixas da tabela progressiva, a dedução por dependente, o desconto simplificado
    e a redução da Lei 15.270/2025;
  - a **fonte** dos valores.

  A migration já traz a vigência de 01/2026. O admin cadastra as próximas, e cada vigência vale a
  partir do mês de início.
- **Perfil fiscal do professor**, com campos novos:
  - NIT/PIS;
  - número de dependentes para o IRRF;
  - "já contribui pelo teto do INSS em outra fonte", que zera o INSS daqui;
  - alíquota de ISS retido, em geral 0%, porque depende do município.
- **Cálculo informativo** (`RetencaoService::calcular`), em ordem:
  - **INSS:** 11% do bruto, limitado ao teto;
  - **base do IRRF:** o bruto menos o INSS e os dependentes, ou o desconto simplificado, o que for
    melhor para o professor;
  - **IRRF:** a tabela progressiva menos a redução;
  - **ISS:** o percentual do perfil.

  O resultado traz o detalhamento passo a passo. Professor PJ não tem cálculo; o espelho diz que
  as retenções de PJ ficam com o contador.
- **Espelho de RPA** reformulado, com:
  - dados do prestador e da competência;
  - o bruto;
  - o cálculo informativo de cada tributo;
  - o líquido estimado;
  - o que de fato foi retido e pago;
  - o aviso "valores informativos — confira com o contador".

  Os campos calculados ficam gravados no espelho.
- **Relatório de retenções do mês** (`/admin/financeiro/retencoes?competencia=`):
  - uma linha por professor, com bruto, INSS, cota patronal, IRRF, ISS e líquido estimado;
  - os totais do mês e o CSV para o contador;
  - o botão "Regerar espelhos" do mês, para depois de mudar a tabela ou o perfil.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: retenções informativas e espelho de RPA.

## Impact

- **Migration `sql/092_financeiro_retencoes.sql`:**
  - tabela `fin_tabelas_retencao`, com a vigência 2026 já cadastrada;
  - colunas novas em `professores_fiscal` e em `rpa_espelhos`.
- **Código:**
  - `RetencaoService`, novo;
  - `RepasseProfessorService::gerarEspelhoRpa` e `renderRpaEspelho`;
  - o perfil fiscal, com o model, o formulário e o show;
  - as telas, as rotas, o menu e o smoke.

## Out of Scope

- Reter de verdade INSS/IRRF no pagamento, porque muda o valor do professor e depende da decisão
  do responsável.
- Gerar a GPS, o DARF, a DCTFWeb, o EFD-Reinf ou o eSocial.
- Retenções de PJ (IRRF de 1,5%, PIS/COFINS/CSLL de 4,65%).

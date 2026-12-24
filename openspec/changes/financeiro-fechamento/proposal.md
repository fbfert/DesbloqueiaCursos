# Proposal

## Why

Depois que o contador recebe os números de um mês, eles não podem mudar por baixo dele. Hoje
qualquer lançamento de qualquer mês pode ser criado, editado ou excluído a qualquer momento: um
ajuste feito em dezembro numa despesa de setembro muda a DRE de setembro, que já foi entregue.

O pacote do mês também é manual. O admin baixa o CSV e depois precisa juntar as notas anexadas uma
a uma.

O ERPNext e o Odoo resolvem isso com o fechamento de período ("period closing", "lock date"). Esta
é a fase 8 do plano: competência fechada não aceita lançamento retroativo, só estorno, e há um
pacote mensal para o contador (CSV e anexos em ZIP).

## What Changes

- **Fechar e reabrir mês** (`/admin/financeiro/fechamento`):
  - **Fechar** um mês exige `financeiro.gerenciar` e fica na auditoria.
  - **Reabrir** exige justificativa e também fica na auditoria.
  - A tela lista os últimos 12 meses, cada um com a situação, a quantidade de lançamentos
    realizados, o resultado e quem fechou e quando.
  - Antes de fechar, a tela avisa se há pedidos confirmados sem lançamento nesse mês.
- **Trava de mês fechado.** Num mês fechado, nenhum lançamento **realizado** pode ser criado,
  editado, reclassificado ou excluído. A trava vale para a competência ou para o mês da data de
  caixa. Ela cobre:
  - lançamentos manuais;
  - baixas;
  - desfazer baixa;
  - lançamentos automáticos.

  A mensagem orienta a fazer um lançamento de ajuste num mês aberto. As contas previstas, que não
  entram nos números, continuam editáveis.
- **Destino automático.** A baixa de uma conta cuja competência está fechada e o pagamento de um
  repasse de uma apuração de mês fechado entram na competência do mês do pagamento, sem erro.
- **Pacote do contador (ZIP)** de qualquer mês, fechado ou não, com:
  - `lancamentos-competencia-AAAA-MM.csv` e `lancamentos-caixa-AAAA-MM.csv`, o mesmo CSV da
    exportação;
  - `dre-AAAA-MM.csv`;
  - `anexos/`, com as notas e os comprovantes dos lançamentos da competência;
  - `anexos/indice.csv`, que liga cada arquivo ao seu lançamento.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: fechamento de período e pacote mensal.

## Impact

- **Migration `sql/091_financeiro_fechamento.sql`:** tabela `fin_periodos_fechados`.
- **Código:**
  - `FechamentoService` e `PeriodoFechadoException`, novos;
  - a trava no model `FinLancamento`;
  - verificações com mensagem em `FinanceiroGerencialService`;
  - a competência de destino na baixa e no pagamento de repasse;
  - tela, rotas, menu e smoke.

## Out of Scope

- Data limite global ("tudo antes de X está fechado"): o fechamento é mês a mês.
- Assinatura e envio automático do pacote para o contador.

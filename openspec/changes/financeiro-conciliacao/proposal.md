# Proposal

## Why

Hoje não há como saber se o financeiro do sistema bate com o banco. O saldo da conta é calculado a
partir dos lançamentos, mas nada confronta esse saldo com o extrato. Por isso não aparecem:
- a tarifa que ninguém lançou;
- o pagamento lançado com o valor errado;
- a venda que caiu na conta errada.

Firefly III, Akaunting, Odoo e Conta Azul resolvem isso com a conciliação bancária. O admin importa
o extrato (OFX ou CSV), o sistema sugere o lançamento correspondente a cada linha e o admin
confirma, lança o que falta ou ignora.

Esta é a fase 10, a última do plano.

## What Changes

- **Importar extrato** (`/admin/financeiro/conciliacao`):
  - em **OFX**, o padrão dos bancos brasileiros;
  - ou em **CSV** com as colunas data, descrição e valor (`;` ou `,`, data DD/MM/AAAA ou
    AAAA-MM-DD, valor com sinal);
  - numa conta financeira.

  Reimportar o mesmo extrato não duplica linhas, porque cada linha é identificada pelo `FITID` do
  OFX ou pela data, valor, descrição e ordem.
- **Conciliar cada linha** do extrato com um ou mais lançamentos realizados da mesma conta, cujos
  valores somados batem com a linha. Um caso típico é a baixa somada aos juros.
  - **Sugestões:** lançamentos com o mesmo valor e a mesma direção (entrada ou saída), com data
    até 5 dias de diferença e ainda não conciliados nessa conta.
  - **Conciliar automático:** concilia as linhas que têm exatamente uma sugestão com o mesmo valor
    e data até 3 dias.
- **Lançar a partir da linha:** quando o lançamento não existe, o admin cria um lançamento
  realizado com os dados da linha, escolhendo categoria e centro de custo, e a linha fica
  conciliada. O lançamento respeita o fechamento de período.
- **Ignorar a linha**, com motivo. Serve para movimentos que não entram no financeiro, como uma
  aplicação automática.
- **Regras de classificação** (`/admin/financeiro/conciliacao/regras`). Uma regra diz "quando a
  descrição contém X, é despesa ou receita da categoria Y, centro de custo Z e favorecido W". As
  linhas pendentes mostram a regra que se aplica, e o botão "Lançar pelas regras" cria os
  lançamentos dessas linhas de uma vez.
- **Resumo da conta no período do extrato:**
  - quantas linhas estão pendentes, conciliadas e ignoradas;
  - a soma do extrato e a soma do sistema;
  - os lançamentos do sistema que não estão no extrato.
- **Desfazer a conciliação** de uma linha, com auditoria.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: conciliação bancária.

## Impact

- **Migration `sql/093_financeiro_conciliacao.sql`:** tabelas `fin_extrato_importacoes`,
  `fin_extrato_linhas`, `fin_conciliacoes` e `fin_regras_conciliacao`.
- **Código:**
  - `ConciliacaoService`, novo, com o parser de OFX e CSV;
  - tela, rotas, menu, smoke e testes.

## Out of Scope

- Conexão direta com o banco (Open Finance).
- Conciliação de cartão de crédito por fatura.
- Importar extrato em PDF.

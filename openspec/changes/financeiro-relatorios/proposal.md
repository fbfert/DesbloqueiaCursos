# Proposal

## Why

Com as fases 1 a 3, o financeiro já registra o realizado e o previsto, mas só mostra listas e
totais por filtro. O responsável ainda não consegue responder perguntas como:

- a empresa teve lucro no trimestre?
- quanto sobra depois das taxas e dos repasses?
- quanto vai ter em caixa no fim do mês que vem?
- qual curso dá resultado?

Esta é a fase 6 do plano (relatórios), que vem antes das fases 4 e 5 na ordem combinada. Ela segue
os modelos de DRE gerencial do Conta Azul e do Omie e os relatórios de fluxo de caixa do Akaunting.

## What Changes

- **DRE gerencial** por competência, com uma coluna por mês (até 12 meses) e uma coluna de total. As
  linhas são:
  - Receita bruta;
  - (−) Deduções;
  - **Receita líquida**;
  - (−) Custos diretos;
  - **Lucro bruto**;
  - (−) Despesas operacionais;
  - **Resultado operacional**;
  - (±) Resultado financeiro;
  - **Resultado antes dos impostos**;
  - (−) Impostos sobre o lucro;
  - **Resultado líquido**.

  Cada grupo pode ser aberto por categoria. A DRE também mostra a margem líquida (%) e pode ser
  baixada em CSV.
- **Fluxo de caixa previsto x realizado** por mês, pela data de caixa:
  - saldo inicial;
  - entradas e saídas realizadas;
  - entradas e saídas previstas (as contas em aberto pelo vencimento);
  - saldo final projetado.

  O padrão são os 3 meses anteriores e os 3 seguintes. As contas vencidas e ainda em aberto entram
  no mês atual.
- **Resultado por curso e turma:** receitas, despesas e resultado de cada curso/evento no período,
  com a margem e a abertura por turma.
- **Resultado por centro de custo.**
- **Gráfico no painel `/admin/financeiro`:** receitas x despesas realizadas dos últimos 6 meses, com
  legenda, valor ao passar o mouse e uma tabela com os mesmos números.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: relatórios gerenciais (DRE, fluxo de caixa, por curso e por centro).

## Impact

- **Migration:** nenhuma. Os relatórios só leem `fin_lancamentos`, `fin_categorias` e
  `fin_contas`.
- **Código:**
  - `RelatorioFinanceiroService` e `FinRelatorio` (consultas agregadas), novos;
  - telas em `admin/financeiro/relatorios/`;
  - partial do gráfico;
  - item de menu e rotas.
- **Desempenho:** as consultas agregam por mês e categoria usando os índices `competencia`,
  `data_caixa` e `status, data_caixa`.

## Out of Scope

- Comparação com o orçamento: fica para a fase 7, que cria o orçamento.
- DRE contábil oficial e balanço patrimonial: são do contador.
- Exportação em PDF. Fica o CSV, e a tela pode ser impressa pelo navegador.
- Gráficos em cada relatório. Nesta fase, só o gráfico do painel.

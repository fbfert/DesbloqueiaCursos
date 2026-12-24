# Proposal

## Why

O financeiro já registra o que foi gasto (fases 1 a 3) e mostra o resultado (fase 6), mas não diz
se o gasto está dentro do planejado. Para controlar custos, o responsável precisa definir quanto
pode gastar por mês em cada categoria (marketing, ferramentas, pessoal) e ser avisado quando passar
do limite.

O Firefly III e o Akaunting oferecem orçamento por categoria com acompanhamento mensal. Esta é a
fase 7 do plano, e ela também cobre a "comparação com o orçamento" que a fase 6 deixou de fora.

## What Changes

- **Orçamento anual por categoria** (`/admin/financeiro/orcamento/editar?ano=`): uma grade com as
  categorias nas linhas e os 12 meses nas colunas.
  - Para cada mês, informe o valor orçado.
  - O botão "Repetir em todos os meses" copia o valor de uma linha para os 12 meses.
  - Um valor vazio remove o orçamento daquele mês.
  - Vale para despesas (limite) e receitas (meta).
- **Acompanhamento do mês** (`/admin/financeiro/orcamento?competencia=`): só as categorias orçadas.
  Cada uma mostra:
  - o orçado e o realizado;
  - o previsto em aberto (contas a pagar e a receber da competência);
  - o percentual usado e a situação, com texto e indicador visual.

  | Tipo | Situações |
  |---|---|
  | Despesa | "Dentro", "Atenção" (a partir de 80%) ou "Estourado" (acima de 100%) |
  | Receita | "Meta atingida" ou "Abaixo da meta" |

  O realizado de uma categoria-pai inclui o das subcategorias.
- **Avisos:**
  - o painel `/admin/financeiro` mostra quantas categorias de despesa já estouraram o orçamento no
    mês atual;
  - ao salvar uma despesa que faz a categoria passar do orçamento da competência, a mensagem de
    sucesso avisa o estouro.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: orçamento mensal por categoria, acompanhamento e avisos.

## Impact

- **Migration `sql/090_financeiro_orcamento.sql`:** tabela `fin_orcamentos`.
- **Código:**
  - `OrcamentoService` e `FinOrcamento`, novos;
  - duas telas;
  - aviso no painel e no salvamento do lançamento;
  - menu, rotas e smoke.

## Out of Scope

- Orçamento por centro de custo ou por curso.
- Bloquear um lançamento que estoura o orçamento. O sistema só avisa: o lançamento registra um fato
  que já aconteceu.
- Coluna de orçamento dentro da DRE. O acompanhamento cumpre esse papel.

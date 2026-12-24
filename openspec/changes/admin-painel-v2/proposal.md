# Proposal

## Why

O painel inicial do admin (`/admin/dashboard`) mostrava indicadores de vendas, atalhos fixos e
tabelas de receita e repasses, mas nada do financeiro gerencial novo (saldo em caixa, resultado
do mês, contas a vencer). Também mostrava números financeiros a qualquer usuário com acesso ao
admin, e as pendências ficavam espalhadas entre cards e atalhos. O responsável pediu que o painel
fosse refeito.

## What Changes

- **Precisa da sua atenção**: um bloco único com as pendências que pedem ação, só as que têm
  quantidade maior que zero, urgentes primeiro: comprovantes PIX, pedidos pendentes, avaliações a
  corrigir, certificados para emitir, contas a pagar e a receber vencidas, vendas sem lançamento,
  categorias acima do orçamento e linhas de extrato para conciliar.
- **Dinheiro da empresa** (só com `financeiro.ver`): saldo em caixa, receitas, despesas e
  resultado do mês, contas dos próximos 7 dias e gráfico de receitas × despesas de 12 meses, com
  dica ao passar o mouse e tabela alternativa.
- **Vendas** (só com `pedidos.ver`): vendas do dia, da semana e do mês, inscrições ativas,
  novos usuários e cursos mais vendidos no período escolhido.
- **Atalhos** filtrados pela permissão de cada área.
- Saem do painel: os filtros por curso, turma, categoria, cidade e UF, a lista de receita por
  período e a tabela de repasses por competência (essas informações continuam no financeiro).

## Impact

- Novo `PainelAdminService`; `DashboardController` e a view do painel reescritos; CSS próprio.
- Sem migration e sem permissão nova.

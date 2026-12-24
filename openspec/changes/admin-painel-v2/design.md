# Design

## D1. Blocos isolados

Cada bloco do `PainelAdminService` roda dentro de um try/catch: se falhar, some do painel e o erro
vai para o log (`admin.painel.bloco_falhou`). O painel é a primeira tela do admin e não pode cair
por causa de um número.

## D2. Permissão por área

`permissoes()` decide os blocos: financeiro (`financeiro.ver|gerenciar`), pedidos
(`pedidos.ver|gerenciar`), certificados, avaliações (`area_curso.gerenciar`, `conteudo.gerenciar`,
`academico.ver`) e conteúdo. O superadmin vê tudo.

## D3. Gráfico

SVG gerado no servidor, sem biblioteca. Barras agrupadas por mês com topo arredondado e base no
eixo, um eixo só (R$), grade discreta. Cores: slots 1 e 2 da paleta validada (azul `#257de0` para
receitas, laranja `#f47230` para despesas), aprovadas pelo validador em fundo branco; o aviso de
contraste do laranja é compensado pela legenda, pela dica e pela tabela. Teclado: cada mês recebe
foco e mostra a dica.

## D4. Dados

Reaproveita `FinanceiroGerencialService::listarContas`, `RelatorioFinanceiroService::serieResultado`,
`ContasPagarReceberService::alertas`, `OrcamentoService::estouradosNoMes` e
`LancamentoAutomaticoService::contarPedidosPendentes`. Pendências de vendas, certificados e
avaliações vêm dos cards que o `DashboardService` já calcula.

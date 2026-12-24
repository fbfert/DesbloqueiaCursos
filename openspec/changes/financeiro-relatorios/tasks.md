# Tasks

## 1. Consultas e regras

- [x] 1.1 Model `FinRelatorio` com as consultas agregadas (D1):
  - `dre`;
  - `fluxoMensal` e `saldoAntes`;
  - `porCurso` e `porCentro`.
- [x] 1.2 `RelatorioFinanceiroService`, com:
  - `dre`, com sinais, subtotais e margem (D2);
  - `fluxoCaixa`, com o encadeamento e as vencidas no mês atual (D3);
  - `resultadoPorCurso` e `resultadoPorCentro` (D4);
  - `serieResultado`, para o gráfico;
  - `dreCsv`.

## 2. Telas

- [x] 2.1 Rotas, ações do controller e item de menu "Relatórios".
- [x] 2.2 Views de DRE (com o CSV), fluxo de caixa, cursos e centros de custo, com abas e período.
- [x] 2.3 Gráfico SVG no painel, conforme D5:
  - legenda;
  - `<title>` por barra;
  - tabela com os mesmos números;
  - `aria-label`.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_relatorios.php` com os cenários da spec:
  - subtotais;
  - previsto fora da DRE;
  - vencida no mês atual;
  - encadeamento;
  - total por curso igual ao da DRE.
- [x] 3.2 Rotas no smoke (grupo `protegidas`) e smoke local.
- [x] 3.3 Rodar `php -l` nos PHP alterados (8.3 e 8.4) e revisar os textos de interface (PT-BR).
- [x] 3.4 Verificar as telas e o gráfico no Docker (porta 8010), olhando a renderização no navegador.
  Atualizar `docs/financeiro-gerencial.md`.

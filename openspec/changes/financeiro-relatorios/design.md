# Design

## Context

Cada categoria tem `grupo_dre` desde a fase 1:
- `receita_bruta`, `deducoes`, `custos_diretos`, `despesas_operacionais` e `impostos_lucro` têm um
  só tipo;
- `resultado_financeiro` aceita os dois: "Rendimentos financeiros" é receita, "Tarifas bancárias e
  juros" é despesa.

Os lançamentos realizados têm `competencia` (AAAA-MM) e `data_caixa`. As contas a pagar e a receber
(fase 3) são `status = previsto`, com `data_caixa` igual ao vencimento e `valor` igual ao valor em
aberto.

## Decisions

### D1. Uma consulta por relatório, agregada no banco

| Relatório | Consulta |
|---|---|
| DRE | `SUM(valor)` por `competencia` e categoria, com `status = realizado`, sem transferências e sem excluídos, no intervalo de competências |
| Fluxo | `SUM` por mês de `data_caixa`, tipo e status (`realizado` ou `previsto`) |
| Curso/turma | `SUM` por curso, turma e tipo, com `status = realizado`, por competência |
| Centro de custo | `SUM` por centro e tipo |

Tudo usa `DATE_FORMAT` e `GROUP BY` simples, compatíveis com MySQL 5.7. Não há window functions.

### D2. Sinais e subtotais da DRE no PHP

- Valor com sinal: receita é +, despesa é −.
- Cada grupo soma os valores com sinal das suas categorias, então "Deduções" aparece negativo.
- Subtotais:
  - Receita líquida = bruta + deduções;
  - Lucro bruto = líquida + custos diretos;
  - Resultado operacional = lucro bruto + despesas operacionais;
  - Antes dos impostos = operacional + financeiro;
  - Resultado líquido = antes dos impostos + impostos.
- Margem líquida = resultado líquido ÷ receita bruta, e só aparece quando a receita bruta é
  maior que 0.
- Subcategoria é somada na própria linha. Quando uma categoria tem filhas, a linha mostra o nome
  "Pai › Filha".

Um teste confere os subtotais com um conjunto conhecido de lançamentos.

### D3. Fluxo de caixa

**Saldo inicial do período:**
- soma dos saldos iniciais das contas não excluídas, incluindo as arquivadas;
- mais o efeito de todos os lançamentos realizados com `data_caixa` antes do primeiro dia:
  - receita soma;
  - despesa subtrai;
  - transferência é neutra no total.

**Cada mês M:**
- realizado de M;
- previsto em aberto com vencimento em M. As vencidas e ainda em aberto, com vencimento antes do
  mês atual, entram no mês atual, porque é quando ainda se espera pagar;
- saldo final = saldo inicial + entradas − saídas, somando o realizado e o previsto;
- o saldo final de M é o saldo inicial de M+1.

**Meses passados:** o previsto em aberto de um mês passado já foi levado para o mês atual. Um mês
passado mostra só o realizado.

### D4. Resultado por curso

Agrupa por `curso_evento_id`. Os lançamentos sem curso aparecem como "Sem curso (despesas
gerais)", para que o total feche com a DRE. Cada curso mostra:
- receitas e despesas (repasses, taxas e despesas ligadas);
- resultado e margem;
- a abertura por turma, num `<details>`.

### D5. Gráfico do painel

**Forma:**
- colunas agrupadas, receitas x despesas, nos últimos 6 meses;
- duas séries numa só escala, sem eixo duplo;
- SVG gerado no servidor, sem biblioteca de JS.

**Cores:** slots categóricos 1 (azul `#257de0`) e 2 (laranja `#f47230`) da paleta padrão, já
validados para daltonismo. O laranja tem contraste menor que 3:1 com o branco, e por isso há
legenda e tabela.

**Barras:**
- no máximo 24px de largura;
- topo arredondado de 4px e base reta;
- 2px de folga entre barras vizinhas;
- grade recessiva.

**Interação:** cada barra tem `<title>` com o nome da série, o mês e o valor, e uma área de toque
maior que a barra.

**Acessibilidade:**
- legenda com marcador de cor e nome, e o texto na cor de texto;
- tabela com os mesmos números logo abaixo, em `<details>` aberto, como visão em tabela;
- `role="img"` com `aria-label` resumindo o período.

### D6. Telas e rotas (`financeiro.ver`)

| Rota | Relatório |
|---|---|
| `/admin/financeiro/relatorios/dre` | DRE. Parâmetros `inicio` e `fim` (AAAA-MM, no máximo 12 meses); `formato=csv` baixa o CSV |
| `/admin/financeiro/relatorios/fluxo-caixa` | Fluxo de caixa. Parâmetros `inicio` e `fim` (AAAA-MM, no máximo 12 meses) |
| `/admin/financeiro/relatorios/cursos` | Resultado por curso. Parâmetros `inicio` e `fim` |
| `/admin/financeiro/relatorios/centros-custo` | Resultado por centro de custo. Parâmetros `inicio` e `fim` |

As telas compartilham um menu de abas e o formulário de período. O menu lateral ganha
"Relatórios".

### Arquivos

| Camada | Arquivo |
|---|---|
| Model | `app/Models/FinRelatorio.php`, novo, com as consultas agregadas |
| Service | `app/Services/RelatorioFinanceiroService.php`, novo |
| Controller | `FinanceiroGerencialController`, com as ações de relatórios, e `FinanceiroController`, com os dados do gráfico |
| Views | `admin/financeiro/relatorios/{_abas,dre,fluxo-caixa,cursos,centros-custo}.php` e `admin/financeiro/_grafico-resultado.php` |

## Risks / Trade-offs

- **Categorias sem grupo:** o grupo é obrigatório no cadastro, então não existem categorias sem
  grupo.
- **Vencidas no mês atual:** isso pode surpreender, mas é a leitura usada no fluxo de caixa
  gerencial. O texto da tela explica a regra.

## Migration Plan

Não há migration. Basta publicar o código. O rollback é reverter o código.

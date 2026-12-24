# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/088_financeiro_ajustes_repasse.sql`, idempotente, com a tabela
  `fin_ajustes_repasse` e a coluna `repasses_professores.valor_ajustes`. Aplicar duas vezes.
- [x] 1.2 Model `FinAjusteRepasse` e `RateioService::baseLiquidaDoItem` (D2).
- [x] 1.3 `AjusteRepasseService` com:
  - `gerarParaPedido` e `gerarParaPedidoComSeguranca` (D1, D2, D5);
  - `verificarReembolsos`;
  - `aplicarNoRepasse` (D3);
  - `dispensar` (D4);
  - `listar`.
- [x] 1.4 Integrar:
  - geração de repasses (desconto e `valor_ajustes`);
  - `PedidoService`, nos dois pontos de reembolso;
  - aviso do painel.

## 2. Telas

- [x] 2.1 Tela `/admin/financeiro/ajustes-repasse`, com rotas, menu, "Verificar reembolsos" e
  "Dispensar".
- [x] 2.2 Coluna "Ajustes" na lista de repasses.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_ajustes_repasse.php` com os cenários da spec:
  - reembolso depois dos repasses e idempotência;
  - reembolso antes dos repasses;
  - desconto total;
  - desconto parcial;
  - dispensa sem justificativa.

  Rodar também os testes de repasses e rateio.
- [x] 3.2 Rota no smoke, `php -l` (8.3 e 8.4) e revisão dos textos (PT-BR).
- [x] 3.3 Verificar no Docker e atualizar `docs/financeiro-gerencial.md`.

# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/092_financeiro_retencoes.sql`, idempotente e com a vigência 2026. Aplicar duas
  vezes.
- [x] 1.2 `RetencaoService`, com a tabela lida direto pelo service, sem model separado, e com:
  - `vigente`;
  - `calcular` (D2);
  - `relatorio` e `relatorioCsv` (D4);
  - `salvarTabela`.
- [x] 1.3 Campos novos no perfil fiscal: model, formulário e show.
- [x] 1.4 Espelho de RPA com o cálculo e `regerarEspelhosDaCompetencia` (D3).

## 2. Telas

- [x] 2.1 Relatório de retenções, CSV, regerar, tabelas, rotas, menu e smoke.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_retencoes.php` com os cenários da spec:
  - isento pela redução;
  - transição;
  - teto;
  - PJ;
  - regerar;
  - sem perfil.
- [x] 3.2 `php -l` (8.3 e 8.4), todos os testes do financeiro e revisão dos textos (PT-BR).
- [x] 3.3 Verificar no Docker e atualizar `docs/financeiro-gerencial.md`.

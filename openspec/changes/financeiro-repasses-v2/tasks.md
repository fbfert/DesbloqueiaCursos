# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/089_financeiro_regras_repasse.sql`, idempotente (D1). Aplicar duas vezes.
- [x] 1.2 Models `FinRegraRepasse` e `RegraRepasseService`, com:
  - listar e buscar;
  - salvar, com as validações de D2;
  - excluir, com `TrashService`;
  - `regraDoGrupo`;
  - `percentuaisDoGrupo` (D3).
- [x] 1.3 Aplicar a regra em `RateioService::apurarCompetencia` e gravar `regra_repasse_id`.
- [x] 1.4 `AjusteRepasseService::criarManual` (D5) e `extratoProfessor` (D4).

## 2. Telas

- [x] 2.1 Regras de repasse: lista e formulário (com a soma calculada na tela), rotas e menu.
- [x] 2.2 Partial do extrato e as duas telas que a usam:
  - `/professor/financeiro`, com rótulos em PT-BR;
  - `/admin/financeiro/extrato-professor`.
- [x] 2.3 Formulário de ajuste manual na tela de ajustes.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_regras_repasse.php` com os cenários da spec:
  - percentual por professor;
  - regra acima do teto;
  - turma antes do curso;
  - sem regra;
  - extrato com ajuste;
  - ajuste manual descontado.

  Rodar também os testes de rateio, repasses e ajustes.
- [x] 3.2 Rotas no smoke, `php -l` (8.3 e 8.4) e revisão dos textos (PT-BR).
- [x] 3.3 Verificar no Docker e atualizar `docs/financeiro-gerencial.md`.

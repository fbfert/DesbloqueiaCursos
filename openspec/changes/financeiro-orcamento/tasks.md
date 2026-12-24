# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/090_financeiro_orcamento.sql`, idempotente. Aplicar duas vezes.
- [x] 1.2 Model `FinOrcamento` e `OrcamentoService`, com:
  - `grade` e `salvarAno` (D2);
  - `acompanhamento` (D3);
  - `estouradosNoMes` e `avisoDeEstouro` (D4).

## 2. Telas

- [x] 2.1 Acompanhamento e grade do ano, com "Repetir em todos os meses", rotas e menu.
- [x] 2.2 Aviso no painel e na mensagem ao salvar uma despesa.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_orcamento.php` com os cenários da spec:
  - repetir no ano;
  - valor inválido;
  - estourado;
  - subcategoria;
  - aviso ao lançar.
- [x] 3.2 Rotas no smoke, `php -l` (8.3 e 8.4) e revisão dos textos (PT-BR).
- [x] 3.3 Verificar no Docker e atualizar `docs/financeiro-gerencial.md`.

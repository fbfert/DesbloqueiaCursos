# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/091_financeiro_fechamento.sql`, idempotente. Aplicar duas vezes.
- [x] 1.2 `FechamentoService` e `PeriodoFechadoException`, com:
  - `estaFechada`;
  - `exigirAberto`;
  - `competenciaDestino`;
  - `fechar`, `reabrir` e `listarMeses`;
  - `gerarPacote`.
- [x] 1.3 Trava em `FinLancamento` (D2) e mensagens antes de gravar nos serviços (D3).
- [x] 1.4 Destino automático na baixa e no pagamento de repasse (D4).

## 2. Telas

- [x] 2.1 Tela de fechamento, com fechar, reabrir e o pacote, mais rotas, menu e link na exportação.

## 3. Verificação

- [x] 3.1 Teste `tests/Unit/financeiro_fechamento.php` com os cenários da spec:
  - reabrir sem justificativa;
  - despesa retroativa;
  - excluir em mês fechado;
  - baixa de conta de mês fechado;
  - pacote com anexo;
  - automático barrado.

  Rodar também todos os testes do financeiro.
- [x] 3.2 Rota no smoke, `php -l` (8.3 e 8.4) e revisão dos textos (PT-BR).
- [x] 3.3 Verificar no Docker, baixando o ZIP e listando o conteúdo, e atualizar
  `docs/financeiro-gerencial.md`.

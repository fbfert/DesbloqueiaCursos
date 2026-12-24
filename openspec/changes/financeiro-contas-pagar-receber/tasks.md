# Tasks

## 1. Banco

- [x] 1.1 Criar `sql/087_financeiro_contas_pagar_receber.sql` com:
  - os ENUMs ampliados (`status`, `origem`);
  - as colunas novas em `fin_lancamentos`;
  - a tabela `fin_recorrencias`;
  - as chaves `juros_pagos` e `juros_recebidos`.

  A migration precisa ser idempotente. Aplicar duas vezes no banco local.

## 2. Model e regras

- [x] 2.1 `FinLancamento`:
  - colunas novas em `create` e `update`;
  - `lockForUpdate`;
  - `listarAgenda`, `totaisAgenda` e `baixasDe`.

  Criar o model `FinRecorrencia`.
- [x] 2.2 `FinanceiroGerencialService`:
  - situação `previsto` e parcelas na criação (D4);
  - travas de edição da obrigação com baixa (D3);
  - origem `baixa` tratada como protegida.
- [x] 2.3 `ContasPagarReceberService`:
  - `baixar`, com transação e `FOR UPDATE` (D2);
  - `desfazerBaixa` e `cancelar`;
  - `painelAgenda` e `alertas`.
- [x] 2.4 Recorrências (D5):
  - `salvarRecorrencia`, que atualiza as futuras em aberto e cancela ao desativar;
  - `excluirRecorrencia`;
  - `gerarRecorrencias`, idempotente.

## 3. Telas

- [x] 3.1 Agenda `/admin/financeiro/agenda`:
  - abas, filtros e totais;
  - tela de baixa;
  - desfazer e cancelar;
  - rotas e menu.
- [x] 3.2 Recorrências: lista e formulário, rotas e menu.
- [x] 3.3 Formulário de lançamento:
  - campos Situação e Parcelas;
  - rótulo "Vencimento" no previsto;
  - aviso de travas em obrigação com baixa.
- [x] 3.4 Alerta de vencidos no painel `/admin/financeiro` (D7).

## 4. Verificação

- [x] 4.1 Teste `tests/Unit/financeiro_contas_pagar.php` com os cenários da spec:
  - previsto fora do saldo;
  - 3 parcelas;
  - baixa parcial com juros;
  - quitação com desconto;
  - desfazer;
  - valor acima do aberto;
  - recorrência sem duplicidade;
  - edição e desativação;
  - alerta.

  Rodar também os testes das fases 1 e 2.
- [x] 4.2 Rotas `/admin/financeiro/agenda` e `/admin/financeiro/recorrencias` no smoke e smoke local.
- [x] 4.3 Rodar `php -l` nos PHP alterados (8.3 e 8.4) e revisar os textos de interface (PT-BR).
- [x] 4.4 Verificar no Docker (porta 8010) a criação, o parcelamento, a baixa, o desfazer e a
  recorrência. Atualizar `docs/financeiro-gerencial.md`.

# Tasks

## 1. Banco

- [x] 1.1 Criar `sql/086_financeiro_favorecidos.sql` com:
  - a tabela `fin_favorecidos`;
  - a coluna `fin_lancamentos.favorecido_id`, com índice e FK.

  A migration precisa ser idempotente. Aplicar duas vezes no banco local.

## 2. Cadastro

- [x] 2.1 `Validator::cnpj` com dígitos verificadores e o model `FinFavorecido`, com:
  - `all`, `findById` e `findByDocumento`;
  - `create`, `update` e `softDelete`;
  - `contarLancamentos` e `totaisUltimos12Meses`.
- [x] 2.2 `FinFavorecidoService`:
  - `salvar`, com validação de CPF/CNPJ, documento único e categoria padrão existente;
  - `excluir`, só sem lançamentos, com justificativa e lixeira;
  - `listar`, com busca e totais;
  - auditoria em cada operação.
- [x] 2.3 Telas de favorecidos (lista com busca e totais, formulário), rotas e item de menu.

## 3. Lançamentos

- [x] 3.1 `favorecido_id` no `FinLancamento`:
  - em `create` e `update`;
  - no join e no filtro.
- [x] 3.2 Validação do favorecido no `FinanceiroGerencialService`, mais o favorecido nas opções e no
  filtro.
- [x] 3.3 Formulário e lista de lançamentos:
  - campo favorecido;
  - sugestão da categoria padrão;
  - filtro por favorecido;
  - coluna favorecido na lista.
- [x] 3.4 Exportação para o contador com as colunas Favorecido e CPF/CNPJ.

## 4. Verificação

- [x] 4.1 Teste `tests/Unit/financeiro_favorecidos.php`, cobrindo:
  - CPF e CNPJ válidos e inválidos;
  - documento único;
  - exclusão bloqueada por lançamento;
  - favorecido desativado;
  - total de 12 meses;
  - colunas do CSV.

  Rodar também os testes da fase 1.
- [x] 4.2 Rota `/admin/financeiro/favorecidos` no smoke (grupo `protegidas`) e smoke local.
- [x] 4.3 Rodar `php -l` nos PHP alterados (8.3 e 8.4) e revisar os textos de interface (PT-BR).
- [x] 4.4 Verificar no Docker (porta 8010) a criação, a edição, a exclusão e o uso no lançamento.
  Atualizar `docs/financeiro-gerencial.md`.

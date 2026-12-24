# Tasks

## 1. Banco e regras

- [x] 1.1 Criar `sql/093_financeiro_conciliacao.sql`, idempotente. Aplicar duas vezes.
- [x] 1.2 Criar `ConciliacaoService`, com:
  - o parser de OFX e CSV (D2);
  - `importar`;
  - `candidatos` (D3) e `conciliar`, inclusive o automático (D3);
  - `lancarDaLinha` e `lancarPelasRegras` (D4);
  - `ignorar` e `desfazer`;
  - `resumo` (D5);
  - as regras, com `regraPara`, salvar e excluir.

## 2. Telas

- [x] 2.1 Fazer a tela de conciliação, com:
  - importar;
  - a lista de linhas com sugestões;
  - lançar, ignorar e desfazer;
  - o resumo.
- [x] 2.2 Fazer a tela de regras, as rotas, o menu e o smoke.

## 3. Verificação

- [x] 3.1 Criar o teste `tests/Unit/financeiro_conciliacao.php` com os cenários da spec:
  - reimportar o OFX;
  - tarifas iguais;
  - conciliação automática;
  - soma diferente;
  - já conciliado;
  - tarifa pela regra;
  - mês fechado;
  - desfazer.
- [x] 3.2 Rodar `php -l` (8.3 e 8.4) e todos os testes do financeiro, e revisar os textos (PT-BR).
- [x] 3.3 Verificar no Docker com um OFX de exemplo e atualizar `docs/financeiro-gerencial.md`.

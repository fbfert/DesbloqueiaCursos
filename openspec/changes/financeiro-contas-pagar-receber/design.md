# Design

## Context

`fin_lancamentos` (fase 1) já tem `status` (`realizado`/`cancelado`), e toda consulta de saldo,
resultado, totais e exportação filtra `status = 'realizado'`. Por isso dá para guardar a conta a
pagar na mesma tabela sem que ela vaze para os números: basta usar um status que nenhuma dessas
consultas lê. É o modelo de "bill" do Firefly III e de "contas a pagar" do Akaunting e do Conta
Azul, sem um segundo livro.

## Decisions

### D1. A obrigação e o pagamento são linhas diferentes

- **Obrigação (P):**
  - `status = previsto` enquanto houver saldo em aberto;
  - `quitado` quando zerar;
  - `cancelado` quando for cancelada.
- **Campos da obrigação:**
  - `data_caixa` é o **vencimento**;
  - `valor` é o **valor em aberto**;
  - `valor_original` é o total;
  - `competencia` é a do fato gerador.
- **Baixa:** cada baixa cria uma linha `realizado` **R** com:
  - `origem = 'baixa'`, `origem_tipo = 'baixa'` e `origem_id = P.id`;
  - `data_caixa` igual à data do pagamento;
  - a competência de P;
  - a categoria, o centro, o favorecido e o curso/turma de P.
- **Juros e multa:** viram uma terceira linha **J**, `realizado`, com:
  - a mesma conta e a mesma data;
  - `origem = 'baixa'`, `origem_tipo = 'baixa_juros'` e `origem_id = R.id`;
  - competência igual ao mês do pagamento;
  - categoria do sistema `juros_pagos` ("Tarifas bancárias e juros") quando P é despesa, ou
    `juros_recebidos` ("Rendimentos financeiros") quando P é receita.

Por que linhas separadas:
- O saldo e a DRE continuam usando só `realizado`, sem caso especial.
- O pagamento atrasado é visível: `R.data_caixa > P.data_caixa`.
- Desfazer uma baixa é simétrico. Para isso:
  1. R e J são excluídos logicamente (lixeira, com justificativa).
  2. O valor quitado volta para `P.valor`.
  3. P volta a `previsto`.

### D2. Valores da baixa

O usuário informa:
- o principal quitado X, com 0 < X ≤ `P.valor`;
- o desconto D, com 0 ≤ D ≤ X;
- os juros e a multa M, com M ≥ 0.

O sistema calcula:
- `R.valor = X − D`, gravando `R.desconto = D`;
- `J.valor = M`, criada só se M > 0;
- `P.valor = P.valor − X`. Se o resultado for 0, P fica `quitado`.

Se `X − D = 0` (desconto integral), R não é criada e o abatimento fica só na auditoria. O saque
efetivo, `X − D + M`, aparece no saldo pelas linhas R e J.

Tudo roda numa transação com `SELECT ... FOR UPDATE` em P, o que evita baixa dupla simultânea.

### D3. Lançamentos de baixa são protegidos

`origem = 'baixa'` entra em `ORIGENS` e segue a regra dos automáticos:
- só pode ser reclassificado (categoria e centro de custo);
- não pode ser editado nem excluído pela tela de lançamentos;
- o caminho de correção é "Desfazer baixa".

P continua `origem = 'manual'`. Ela é editável enquanto não tiver baixas. Depois da primeira baixa:
- valor, conta e tipo ficam travados;
- vencimento e descrição podem mudar.

P com baixa não pode ser excluída, mas pode ser cancelada. O cancelamento de P vale para o saldo em
aberto e mantém as baixas já feitas.

### D4. Parcelas

Ao criar um previsto com N > 1 parcelas:
- o sistema gera N linhas P;
- elas compartilham um `parcela_grupo` (`p` + `uniqid`) e têm `parcela_numero` 1..N e
  `parcela_total` N;
- o vencimento avança um mês por parcela a partir do primeiro. Se o dia não existir no mês (31 em
  fevereiro), vale o último dia do mês;
- o valor é dividido em partes iguais e o resto dos centavos vai para a última parcela;
- todas as parcelas recebem a competência informada, que por padrão é o mês do primeiro
  vencimento. Na visão gerencial, a compra parcelada pertence ao mês em que foi feita;
- a descrição ganha " (parcela i/N)";
- o anexo fica só na primeira parcela;
- o limite é de 60 parcelas.

### D5. Recorrência mensal (`fin_recorrencias`)

Colunas da tabela:
- `tipo`, `descricao` e `valor`;
- `conta_id`, `categoria_id`, `centro_custo_id` e `favorecido_id`;
- `dia_vencimento` (1–31);
- `inicio` e `fim` (AAAA-MM, `fim` nulo);
- `ativa` e `ultima_gerada` (AAAA-MM);
- timestamps e `deleted_at`.

**Geração** (`ContasPagarReceberService::gerarRecorrencias`):
- Para cada recorrência ativa, percorre os meses do máximo entre `inicio` e `ultima_gerada + 1` até
  o mínimo entre `fim` e o mês atual + 2.
- Cada mês vira uma P com:
  - `recorrencia_id`;
  - chave de idempotência `recorrencia:{id}:{AAAA-MM}`, o que impede duplicar mesmo com duas abas
    abertas;
  - competência igual ao mês;
  - vencimento no dia escolhido, limitado ao fim do mês.
- Ao terminar, grava `ultima_gerada`.
- Roda quando a tela de contas ou o painel é aberto. O custo é desprezível: poucas recorrências e um
  `INSERT` por mês novo.

**Edição:**
- atualiza as P **em aberto e sem baixa** (`valor = valor_original`) com vencimento ≥ hoje;
- copia para elas o valor, a conta, a categoria, o centro, o favorecido, a descrição e o novo dia.

**Desativação ou fim antecipado:** as P em aberto e sem baixa com competência posterior ao fim, ou
todas as futuras quando a recorrência é desativada, ficam `cancelado`. A auditoria registra quantas
foram canceladas.

**Exclusão:** é permitida só quando nenhuma P gerada foi baixada. Nesse caso, as em aberto são
canceladas.

### D6. Telas

- **`GET /admin/financeiro/agenda`** (`financeiro.ver`):
  - parâmetros `tipo` (`despesa` = a pagar, `receita` = a receber) e `situacao` (`vencidas`,
    `semana`, `abertas`, `quitadas`, `canceladas`), mais o período;
  - mostra a soma em aberto, a soma das vencidas e a lista;
  - cada item da lista mostra vencimento, descrição, favorecido, categoria, parcela, valor em aberto
    e valor original, e o selo "Vencida há N dias".
- **Baixa:** `GET/POST /admin/financeiro/agenda/baixar?id=` (`financeiro.gerenciar`).
- **Desfazer baixa:** `POST /admin/financeiro/agenda/desfazer-baixa`, com o id de R.
- **Cancelar:** `POST /admin/financeiro/agenda/cancelar`, com o id de P e a justificativa.
- **Recorrências:** `GET /admin/financeiro/recorrencias`, mais criar e editar (GET/POST) e excluir.
- **Formulário de lançamento:**
  - na criação, ganha "Situação" (Realizado / Previsto) e "Parcelas";
  - num previsto, a data aparece como "Vencimento";
  - transferência é sempre realizada.

### D7. Alerta no painel

`ContasPagarReceberService::alertas()` devolve, para despesas e receitas em aberto:
- quantidade e soma das vencidas (`data_caixa < hoje`);
- quantidade e soma das que vencem nos próximos 7 dias.

O painel `/admin/financeiro` mostra um cartão com links para a agenda filtrada.

### Arquivos

| Camada | Arquivo | Mudança |
|---|---|---|
| SQL | `sql/087_financeiro_contas_pagar_receber.sql` | ENUMs, colunas, `fin_recorrencias`, chaves de categoria |
| Model | `FinLancamento` | colunas novas, `lockForUpdate`, `listarAgenda`, `totaisAgenda` |
| Model | `FinRecorrencia` | novo |
| Service | `ContasPagarReceberService` | novo: baixa, desfazer, cancelar, parcelas, recorrências, alertas |
| Service | `FinanceiroGerencialService` | situação previsto e parcelas na criação, travas de edição de P, origem `baixa` |
| Controller | `FinanceiroGerencialController` e `FinanceiroController` | ações novas e alerta |
| Views | `agenda/{index,baixar}.php`, `recorrencias/{index,form}.php`, `lancamentos/form.php`, `financeiro/index.php` | novas/alteradas |

## Risks / Trade-offs

- **Status novos em consulta antiga:** toda consulta de número já filtra `realizado`. Os pontos que
  contam "qualquer status" (`contarLancamentos` de conta, categoria e favorecido) passam a contar
  também os previstos. É o comportamento desejado, porque impede excluir uma conta com contas a
  pagar.
- **Geração de recorrência em GET:** o GET faz escrita, mas a escrita é idempotente e acontece só no
  backoffice autenticado. Assim não é preciso ter cron, que o servidor não tem.
- **Competência das parcelas:** algumas empresas preferem uma competência por parcela. O campo
  continua editável parcela a parcela.

## Migration Plan

1. Aplicar a `087`. Ela é aditiva e repetível: os ENUMs são ampliados com MODIFY, e cada coluna só é
   criada se não existir.
2. Publicar o código.
3. Rollback: reverter o código. Os previstos e quitados ficam invisíveis, e o saldo não muda.

# Design

## Context

A fase 1 criou `fin_lancamentos` com conta, categoria, centro de custo, curso e turma. Esta fase
acrescenta **com quem** foi a transação, num cadastro único de favorecidos. O mesmo cadastro serve
para fornecedores (despesa) e clientes avulsos (receita), como no Akaunting ("vendors/customers") e
no Conta Azul ("pessoas").

## Decisions

### D1. Uma tabela só (`fin_favorecidos`)

Não separamos fornecedor de cliente. Quase todo favorecido é fornecedor, e um papel fixo atrapalharia
o caso raro de quem paga e recebe.

Colunas da tabela:
- `tipo_pessoa` (`pf`/`pj`), `nome`, `nome_fantasia`;
- `documento`: só os dígitos, `UNIQUE`, nulo quando não informado (no MySQL a UNIQUE aceita vários
  NULL);
- `email`, `telefone`;
- `chave_pix_tipo` (`cpf`, `cnpj`, `email`, `telefone`, `aleatoria`), `chave_pix`;
- `banco`, `agencia`, `conta`;
- `categoria_padrao_id`, que aponta para `fin_categorias`;
- `observacoes`, `ativo`, timestamps e `deleted_at`.

O documento é validado pelo dígito verificador: `Validator::cpf` para PF e o novo
`Validator::cnpj` para PJ.

### D2. `fin_lancamentos.favorecido_id`

A coluna é nula, com índice e FK `ON DELETE RESTRICT`. A exclusão do favorecido é lógica e só é
permitida sem lançamentos. Os lançamentos automáticos (vendas, taxas, repasses) não recebem
favorecido.

Como fica cada operação:
- **Formulário manual:** o favorecido é opcional. Um favorecido desativado não pode ser escolhido de
  novo, mas continua num lançamento que já o tinha (mesma regra de categoria e centro de custo).
- **Reclassificação de lançamento automático:** continua aceitando só categoria e centro de custo.
- **Lista e exportação:** fazem `LEFT JOIN fin_favorecidos`. O CSV ganha duas colunas depois de
  "Centro de custo": Favorecido e CPF/CNPJ (formatado).

### D3. Sugestão de categoria

A sugestão é feita no navegador e não muda regra no servidor. Cada `<option>` do favorecido leva
`data-categoria`. Ao trocar o favorecido, o JS inline do formulário preenche a categoria se ela
estiver vazia e for do mesmo tipo do lançamento.

### D4. Total por favorecido

`FinFavorecido::totaisUltimos12Meses()` faz um `GROUP BY favorecido_id, tipo` sobre lançamentos
realizados com `data_caixa >= hoje - 12 meses`. A lista mostra "Pago" (despesas) e "Recebido"
(receitas).

### Arquivos

| Camada | Arquivo | Mudança |
|---|---|---|
| SQL | `sql/086_financeiro_favorecidos.sql` | tabela e coluna, idempotente |
| Core | `app/Core/Validator.php` | `cnpj()` |
| Model | `app/Models/FinFavorecido.php` | novo |
| Model | `app/Models/FinLancamento.php` | coluna, join, filtro |
| Service | `app/Services/FinFavorecidoService.php` | novo |
| Service | `app/Services/FinanceiroGerencialService.php` | validação, opções, filtro, CSV |
| Controller | `app/Controllers/Admin/FinanceiroGerencialController.php` | ações de favorecidos |
| Views | `admin/financeiro/favorecidos/{index,form}.php`, `lancamentos/{index,form}.php` | novas/alteradas |
| Rotas/menu | `routes/web.php`, `admin/_shell.php` | novas rotas e item de menu |

## Risks / Trade-offs

- **CPF/CNPJ duplicado:** se o documento já existe, o cadastro é recusado e a mensagem dá o nome do
  favorecido que já o usa.
- **Sem documento:** dois favorecidos com o mesmo nome são aceitos. É o comportamento esperado para
  pequenos prestadores sem CNPJ.

## Migration Plan

1. Aplicar a `086`. Ela é aditiva e repetível.
2. Publicar o código.
3. Rollback: reverter o código. A tabela pode ser mantida.

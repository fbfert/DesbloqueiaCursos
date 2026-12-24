# Proposal

## Why

Na fase 1 (`financeiro-gerencial-base`) as despesas passaram a ser lançadas, mas sem dizer **para
quem** o dinheiro foi: hospedagem, contador, designer, gráfica e aluguel ficam só na descrição. Assim
não dá para saber quanto se pagou a cada fornecedor no ano. Também não há onde guardar a chave PIX ou
os dados bancários de quem recebe. A fase 3 (contas a pagar e a receber) precisa desse cadastro para
os vencimentos.

Esta é a fase 2 do plano do financeiro gerencial, aceito em 23/12/2026.

## What Changes

- **Cadastro de favorecidos** em Financeiro > Fornecedores e favorecidos. Serve para fornecedores,
  prestadores e também clientes de receitas avulsas. Cada favorecido tem:
  - pessoa física ou jurídica, com CPF ou CNPJ validado (opcional, mas único quando informado);
  - nome e nome fantasia;
  - e-mail e telefone;
  - chave PIX com o tipo, e banco, agência e conta;
  - uma **categoria padrão**, sugerida ao lançar;
  - observações;
  - situação: ativo ou desativado.
- Na lista, cada favorecido mostra o **total pago e recebido nos últimos 12 meses**, com um link para
  os lançamentos dele.
- **Lançamento com favorecido.** O formulário de lançamento ganha o campo favorecido. Ao escolher um
  favorecido, a categoria padrão dele é sugerida se a categoria ainda estiver vazia.
- A lista de lançamentos ganha o **filtro por favorecido**.
- A exportação para o contador ganha as colunas **Favorecido** e **CPF/CNPJ**.
- Um favorecido com lançamentos não é excluído, só desativado. A exclusão pede justificativa e vai
  para a lixeira.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: favorecidos e vínculo do lançamento com o favorecido.

## Impact

- **Migration nova:** `sql/086_financeiro_favorecidos.sql`. Ela cria `fin_favorecidos` e a coluna
  `fin_lancamentos.favorecido_id` (nula). É aditiva e pode ser aplicada antes do código.
- **Código:**
  - `App\Core\Validator::cnpj`;
  - model `FinFavorecido` e service `FinFavorecidoService`;
  - telas em `admin/financeiro/favorecidos/`;
  - mudanças em `FinLancamento`, `FinanceiroGerencialService` (validação e exportação) e no
    formulário e na lista de lançamentos.
- **Permissões:** as mesmas da fase 1. Ver exige `financeiro.ver`; alterar exige
  `financeiro.gerenciar`.
- **Rollback:** basta reverter o código. A tabela e a coluna nova ficam sem uso.

## Out of Scope

- Ligar o favorecido aos professores: os repasses continuam pelo cadastro de professores fiscais.
- Consultar o CNPJ na Receita ou importar o cadastro de outro sistema.
- Contas a pagar e a receber com vencimento: ficam para a fase 3.

# Proposal

## Why

Hoje o financeiro só registra o que **já** foi pago ou recebido. O aluguel do mês que vem, a
mensalidade das ferramentas, a parcela do equipamento e o boleto que vence sexta não aparecem em
lugar nenhum, então nada avisa quando uma conta vence. Também não dá para saber quanto ainda vai sair
do caixa no mês. Esta é a fase 3 do plano do financeiro gerencial (contas a pagar e a receber) e a
principal dor depois do cadastro de despesas.

## What Changes

- **Lançamento previsto.** Despesas e receitas passam a poder ser lançadas como **previstas** (a
  pagar ou a receber), com vencimento. Elas não mexem no saldo nem no resultado até serem baixadas.
- **Parcelamento.** Ao criar um previsto, você informa o número de parcelas e o sistema gera uma
  parcela por mês. A soma das parcelas fecha com o total.
- **Recorrência mensal** (aluguel, ferramentas, salários). Você cadastra uma vez com valor, dia de
  vencimento, conta, categoria e favorecido. O sistema gera as contas previstas até dois meses à
  frente, sem duplicar.
  - Ao editar a recorrência, as contas futuras ainda em aberto são atualizadas.
  - Ao desativá-la, essas contas são canceladas.
- **Baixa total ou parcial.**
  - Você informa data, conta, valor quitado, juros/multa e desconto, e pode anexar o comprovante.
  - A baixa gera o lançamento realizado. Os juros e as multas viram um lançamento separado, na
    categoria financeira, para não distorcer a DRE.
  - A baixa parcial deixa o restante em aberto.
  - Uma baixa feita por engano pode ser desfeita.
- **Tela "Contas a pagar e a receber".**
  - Abas a pagar e a receber.
  - Filtros: vencidas, próximos 7 dias, em aberto, quitadas e canceladas.
  - Totais em aberto e ações de baixar, editar e cancelar (com justificativa).
- **Alerta no painel** `/admin/financeiro` com as contas a pagar vencidas, as que vencem nos
  próximos 7 dias e as contas a receber vencidas.

## Capabilities

### Modified Capabilities

- `financeiro-gerencial`: lançamentos previstos, parcelas, recorrência, baixa e alerta de vencidos.

## Impact

- **Migration nova:** `sql/087_financeiro_contas_pagar_receber.sql`.
  - Amplia `fin_lancamentos.status` (`previsto`, `quitado`) e `origem` (`baixa`).
  - Cria as colunas `valor_original`, `desconto`, `parcela_grupo`, `parcela_numero`,
    `parcela_total` e `recorrencia_id`.
  - Cria a tabela `fin_recorrencias`.
  - Marca as categorias "Tarifas bancárias e juros" e "Rendimentos financeiros" com chave do
    sistema.
  - É aditiva. Os ENUMs só ganham valores, e o código da fase 2 continua funcionando com ela
    aplicada.
- **Código:**
  - `FinLancamento`;
  - `FinanceiroGerencialService` (situação, parcelas);
  - os novos `ContasPagarReceberService` e `FinRecorrencia`;
  - telas em `admin/financeiro/agenda/` e `admin/financeiro/recorrencias/`;
  - formulário de lançamento;
  - painel.
- **Saldo, resultado e exportação:** não mudam. Eles já consideram só os lançamentos `realizado`.
- **Rollback:** reverter o código. Os previstos ficam no banco sem aparecer em lugar algum.

## Out of Scope

- Boleto, débito automático, integração bancária e envio de lembrete por e-mail.
- Recorrência semanal, anual ou com valor variável. Só a mensal com valor fixo, que pode ser
  editado.
- Fluxo de caixa previsto x realizado: fica para a fase de relatórios.
- Transferência prevista entre contas.

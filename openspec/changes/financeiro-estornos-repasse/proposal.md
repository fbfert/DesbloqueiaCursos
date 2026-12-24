# Proposal

## Why

Quando um aluno é reembolsado, o sistema já faz três coisas (fases 0 e 1):
- o pedido vira "reembolsado", pelo gateway ou manualmente pelo admin;
- o estorno é lançado no caixa;
- o painel avisa "ajuste de repasse pendente" se a apuração daquela competência já gerou repasses.

O aviso não resolve nada. O professor já recebeu, ou vai receber, a parte dele de uma venda que
foi devolvida, e cabe ao admin lembrar de compensar isso à mão.

Esta é a fase 4 do plano: o reembolso do gateway refletido no caixa e no repasse do professor.

## What Changes

- **Ajuste de repasse automático.** Um pedido reembolsado depois de a apuração da competência dele
  ter gerado repasses passa a criar um ajuste para cada professor que recebeu por aquele item.
  - O valor do ajuste é a parte líquida do professor naquele item: o valor líquido do participante
    no rateio, na proporção da base do item sobre a base do rateio.
  - Gerar de novo não duplica.
- **Desconto no próximo repasse.**
  - Ao gerar os repasses de uma apuração, os ajustes pendentes de cada professor são descontados
    do valor líquido, do mais antigo para o mais novo, sem deixar o valor negativo.
  - Se o líquido não cobrir um ajuste inteiro, a parte que sobra continua pendente.
  - O repasse guarda o total descontado em "ajustes".
- **Dispensar ajuste.** O admin com `financeiro.gerenciar` pode dispensar um ajuste pendente com
  justificativa, por exemplo um valor pequeno ou um acordo com o professor. A ação fica na
  auditoria.
- **Tela "Ajustes de repasse"** (`/admin/financeiro/ajustes-repasse`):
  - lista com filtros por situação e por professor, e totais;
  - botão "Verificar reembolsos", que gera os ajustes dos pedidos reembolsados antigos (os
    reembolsos feitos antes desta fase).
- **Painel.** O aviso de pendência muda para "Ajuste de repasse de R$ X criado" ou continua
  "pendente" quando ainda não há ajuste. A coluna de ajustes aparece na lista de repasses.
- **Reembolso registrado pelo admin** (mudança de status para "reembolsado") e reembolso do
  gateway disparam os dois efeitos: o estorno no caixa (já existe) e o ajuste (novo).

## Capabilities

### Modified Capabilities

- `apuracao-repasses`: ajuste por reembolso após a apuração, com desconto no próximo repasse e
  dispensa.

## Impact

- **Migration `sql/088_financeiro_ajustes_repasse.sql`:**
  - tabela `fin_ajustes_repasse`;
  - coluna `repasses_professores.valor_ajustes`.
- **Código:**
  - `AjusteRepasseService` e `FinAjusteRepasse`, novos;
  - `RepasseProfessorService::gerarRepassesDaApuracao`, que passa a aplicar os ajustes;
  - `PedidoService`, nos dois pontos de reembolso;
  - `RateioService`, com o cálculo da base do item exposto;
  - `FinanceiroService`, no aviso de pendência;
  - telas e rotas.
- **Valores dos professores.** Esta fase muda o que o professor recebe quando há reembolso depois
  da apuração. É a regra de negócio esperada, e o admin pode dispensar o ajuste.

## Out of Scope

- **Reembolso parcial:** o gateway só informa o reembolso total.
- **Extrato do professor e ajuste manual avulso:** ficam para a fase 5 (repasses 2.0).
- **Descontar de um repasse já gerado e ainda não pago:** o desconto acontece só na geração. Assim
  nenhum valor muda depois que a nota fiscal do professor PJ já foi pedida.
- **Contestação (MED) ainda em andamento:** continua como aviso. Só vira ajuste se terminar em
  reembolso.

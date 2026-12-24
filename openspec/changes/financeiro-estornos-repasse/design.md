# Design

## Context

**Apuração.** A apuração da competência M (`RateioService::apurarCompetencia`) inclui os pedidos
aprovados ou pagos confirmados em M e cria um rateio (`cursos_rateio`) por curso e turma, com
participantes (`cursos_rateio_participantes`). Cada participante tem:
- `percentual`;
- `valor_base`;
- `valor_rateado`, que é o bruto;
- `valor_retenido`;
- `valor_liquido`.

**Repasses.** A geração (`RepasseProfessorService::gerarRepassesDaApuracao`) soma os participantes
por professor e cria um repasse por professor. Depois disso, o rateio fica travado.

**O problema.** Um pedido reembolsado antes da apuração já fica de fora, porque o status muda. O
caso que esta fase trata é o reembolso que chega depois que os repasses foram gerados.

## Decisions

### D1. Quando nasce um ajuste

O ajuste nasce para cada item do pedido reembolsado quando há:
- uma apuração não excluída da competência de confirmação do pedido (a mesma regra de data do
  painel), com repasses ativos;
- um rateio não excluído dessa apuração para o curso e a turma do item;
- participantes com `valor_liquido` maior que 0 nesse rateio.

Se a apuração ainda não gerou repasses, o rateio ainda pode ser editado, então nenhum ajuste é
criado. Uma competência já apurada não pode ser apurada de novo. Por isso o aviso do painel passa
a dizer "edite o rateio do curso para tirar o valor deste pedido da base antes de gerar".

**Chave de idempotência:** `pedido:{id}:item:{itemId}:participante:{crpId}`, com UNIQUE no banco.

### D2. Valor do ajuste

```
base_item = base líquida do item, calculada como na apuração
            (total do pedido × valor do item ÷ subtotal; com o líquido de taxas lançado,
             quando a competência desconta taxas)
valor = round(participante.valor_liquido × base_item ÷ rateio.base_liquida, 2)
```

O valor fica limitado ao `valor_liquido` do participante, menos os ajustes que já existem para o
mesmo participante, para que o total nunca passe do que ele recebeu. Se o rateio tem
`base_liquida` 0, nenhum ajuste é criado.

**Origem do cálculo.** `RateioService` passa a expor `baseLiquidaDoItem($pedidoId, $itemId,
$competencia)`. Ela reaproveita a regra que já existe e torna pública a verificação de
"desconta taxas".

### D3. Desconto na geração dos repasses

Dentro da transação que já existe, para cada professor:
1. calcular o líquido como hoje;
2. buscar os ajustes pendentes com `FOR UPDATE`, ordenados por `created_at`, `id`;
3. descontar os ajustes enquanto houver saldo:
   - um ajuste que cabe inteiro vira `descontado`, com `repasse_id`, `valor_descontado` igual ao
     valor e `descontado_em`;
   - um ajuste que não cabe vira `descontado` com o valor que coube, e é criado um ajuste novo
     `pendente` com o restante, com `ajuste_origem_id` apontando para ele. O restante herda o
     professor, o pedido e o motivo, e recebe a chave `{chave original}:resto:{repasseId}`;
4. gravar `valor_liquido` já descontado e `valor_ajustes` igual à soma descontada.

**Retenção e RPA.** A retenção e o espelho de RPA continuam sobre o bruto do serviço. O ajuste é
uma compensação de dívida, não muda a base de retenção. O pagamento continua exigindo o valor
igual ao líquido, e a despesa lançada no caixa é o que foi pago.

**Professor sem repasse.** Um professor que não participa da nova apuração não tem repasse criado
nela, e o ajuste continua pendente.

### D4. Dispensar

Só um ajuste `pendente` pode ser dispensado. A justificativa é obrigatória, com pelo menos 5
caracteres. O ajuste vira `dispensado`, com `dispensado_por_usuario_id` e `dispensado_em`, e a
ação fica na auditoria (`financeiro.ajuste_repasse.dispensado`). A dispensa não pode ser desfeita.
Se for preciso, o caminho é a fase 5 (ajuste manual).

### D5. Disparo

`AjusteRepasseService::gerarParaPedidoComSeguranca($pedidoId)` nunca lança exceção: uma falha vai
só para o log. A função é chamada:
- em `PedidoService::registrarReembolsoGateway`, depois do commit, junto da sincronização de
  lançamentos;
- em `PedidoService::atualizarStatus` quando o novo status é `reembolsado`.

O botão "Verificar reembolsos" (POST, `financeiro.gerenciar`) roda a geração para todos os pedidos
reembolsados (no máximo 500 por vez) e informa quantos ajustes criou.

### D6. Tabela

```sql
fin_ajustes_repasse (
  id, usuario_id, pedido_id, pedido_item_id, apuracao_origem_id, curso_rateio_participante_id,
  competencia_origem CHAR(7),
  motivo ENUM('reembolso') DEFAULT 'reembolso',
  valor DECIMAL(10,2),
  status ENUM('pendente','descontado','dispensado'),
  repasse_id, valor_descontado DECIMAL(10,2), descontado_em,
  justificativa TEXT, dispensado_por_usuario_id, dispensado_em,
  ajuste_origem_id, chave VARCHAR(190) UNIQUE,
  created_at, updated_at
)
```

A tabela tem índices em (`usuario_id`, `status`) e em `pedido_id`. Não há FKs para as tabelas
legadas, porque os tipos de id não são iguais (algumas são BIGINT com sinal). A integridade fica no
service.

A migration também acrescenta `repasses_professores.valor_ajustes DECIMAL(10,2) NOT NULL DEFAULT
0`.

### D7. Telas

| Tela | O que muda |
|---|---|
| `/admin/financeiro/ajustes-repasse` (`financeiro.ver`) | Nova. Filtros de situação (padrão: pendentes) e professor; totais; ações "Verificar reembolsos" e "Dispensar". As ações exigem `financeiro.gerenciar` |
| Lista de repasses do painel | A coluna "Ajustes" aparece quando é maior que 0 |
| Menu | Ganha "Ajustes de repasse" |

## Risks / Trade-offs

- **Reembolso parcial:** não existe hoje. Se aparecer, a fase 5 cria o ajuste manual.
- **Arredondamento:** o ajuste de cada participante é arredondado separadamente, e a diferença é
  de no máximo 1 centavo por participante.

## Migration Plan

1. Aplicar a 088.
2. Publicar o código.
3. Usar "Verificar reembolsos" uma vez, para criar os ajustes dos reembolsos antigos.

O rollback é reverter o código. A coluna e a tabela podem ficar.

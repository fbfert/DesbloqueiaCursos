# Design

## Decisions

### D1. Tabela

```sql
fin_periodos_fechados (
  id, competencia CHAR(7) UNIQUE, fechado_por_usuario_id, fechado_em, observacao VARCHAR(255)
)
```

- **Reabrir** apaga a linha. O histórico fica na auditoria: `financeiro.periodo.fechado` e
  `financeiro.periodo.reaberto`, esta com a justificativa.
- **Fechar de novo** cria a linha outra vez.

### D2. A trava no model

`FinLancamento` chama `FechamentoService::exigirAberto($linha)` em quatro pontos:
- `create` e `createIdempotente`, com os dados novos;
- `update`, com a linha atual e com a linha depois da mudança;
- `softDelete`, com a linha atual.

**Linha afetada.** A linha só é afetada quando o status é `realizado`. Contas `previsto`,
`quitado` e `cancelado` não entram nos números, então a baixa ainda pode atualizar a conta
prevista.

**Meses verificados.** Para uma linha afetada, são verificados a `competencia` e o mês de
`data_caixa`. Se algum dos dois estiver fechado, a operação lança `PeriodoFechadoException`, que
estende `\DomainException`, com a mensagem:

> A competência MM/AAAA está fechada. Para corrigir, faça um lançamento de ajuste num mês aberto ou
> reabra o mês em Financeiro > Fechamento.

**Desempenho.** O conjunto de meses fechados fica em cache estático por request. `fechar` e
`reabrir` limpam o cache.

**Rede de segurança.** A trava no model cobre qualquer caminho, inclusive os automáticos:
- `sincronizarPedidoComSeguranca` e a importação em lote já capturam a exceção por pedido;
- `ContasPagarReceberService` já devolve a mensagem de `DomainException`.

### D3. Mensagens antes de gravar

O model é a rede de segurança. Os pontos de tela verificam antes e devolvem um erro amigável, em
vez de deixar a exceção subir:
- `FinanceiroGerencialService::salvarLancamento`, para a linha atual e a nova, e a transferência;
- `reclassificarLancamento`;
- `excluirLancamento`;
- `salvarTransferencia`, se existir separada.

Como fallback, os pontos de tela também capturam `PeriodoFechadoException`.

### D4. Destino automático

`FechamentoService::competenciaDestino($preferida, $dataCaixa)` escolhe a competência:
- devolve `$preferida` se ela estiver aberta;
- senão, devolve o mês de `$dataCaixa`;
- se esse mês também estiver fechado, a trava do model barra a operação com a mensagem.

A função é usada:
- na baixa (`ContasPagarReceberService::baixar`): o lançamento realizado da baixa usa a competência
  da conta, ou o mês do pagamento;
- em `LancamentoAutomaticoService::lancarPagamentoRepasse`: a competência da apuração, ou o mês do
  pagamento. Assim o pagamento de um repasse de um mês já fechado não quebra.

### D5. Fechar

`FechamentoService::fechar($competencia, $actor)`:
- a competência deve estar no formato AAAA-MM e não pode ser do futuro (só o mês atual ou os
  anteriores);
- se a competência já estiver fechada, a operação é idempotente e devolve ok;
- o resumo usado no aviso vem de `LancamentoAutomaticoService::contarNaoSincronizadosNaCompetencia`.
  Esse resumo não bloqueia, porque a decisão é do admin.

`reabrir($competencia, $justificativa, $actor)` exige uma justificativa de pelo menos 5 caracteres.

### D6. Pacote ZIP

`FechamentoService::gerarPacote($competencia)` monta o ZIP em `storage/tmp` com `ZipArchive`.

**Conteúdo:**
- os dois CSVs, a partir do gerador de `exportarContador`;
- o CSV da DRE do mês (`RelatorioFinanceiroService::dre` e `dreCsv`);
- os anexos dos lançamentos não excluídos da competência, com qualquer status, que têm
  `anexo_caminho`. Eles entram como `anexos/{id}-{nome original saneado}`;
- `anexos/indice.csv`, com: arquivo, ID, data de caixa, tipo, valor, categoria e descrição.

**Arquivos com problema.** Um anexo que não existe no disco fica listado no índice como "arquivo
não encontrado".

**Entrega.** O controller envia o ZIP por um `StreamedResponse` em blocos de 64 KiB, com o nome
`contador-AAAA-MM.zip`, e apaga o arquivo temporário no fim.

**Sem ZipArchive.** Se a classe não existir, o controller mostra o erro "O servidor não tem a
extensão zip do PHP" e não monta nada.

### D7. Tela e rotas

| Rota | Permissão | Uso |
|---|---|---|
| `GET /admin/financeiro/fechamento` | `financeiro.ver` | Lista dos meses |
| `POST /admin/financeiro/fechamento/fechar` | `financeiro.gerenciar` | Fechar um mês |
| `POST /admin/financeiro/fechamento/reabrir` | `financeiro.gerenciar` | Reabrir um mês |
| `GET /admin/financeiro/fechamento/pacote?competencia=` | `financeiro.ver` | Baixar o ZIP |

O menu ganha "Fechamento". A tela de exportação passa a ter um link para o pacote.

# Design

## Decisions

### D1. Tabelas

**`fin_extrato_importacoes`**
- **Colunas:** `id`, `conta_id`, `arquivo_nome`, `formato` (`ofx` ou `csv`), `data_inicio`,
  `data_fim`, `linhas_novas`, `linhas_repetidas`, `criado_por_usuario_id`, `created_at`.

**`fin_extrato_linhas`**
- **Colunas:**
  - `id`, `importacao_id`, `conta_id`, `data` e `valor`, com sinal: negativo é saída;
  - `descricao`, `documento` e `chave CHAR(40)`, com `UNIQUE(conta_id, chave)`;
  - `status` (`pendente`, `conciliada` ou `ignorada`) e `motivo_ignorada`;
  - `conciliado_por_usuario_id`, `conciliado_em` e `created_at`.
- **Chave:**
  - quando o OFX tem `FITID`, a chave é `sha1('fitid|' . FITID)`;
  - senão, é `sha1(data|valor|descricao normalizada|n)`, em que `n` é a ordem da ocorrência
    repetida dentro do arquivo. Assim, duas tarifas iguais no mesmo dia continuam sendo duas
    linhas.

**`fin_conciliacoes`**
- **Colunas:** `id`, `linha_id`, `lancamento_id`, `conta_id` e `created_at`.
- **Índices:** `UNIQUE(lancamento_id, conta_id)` impede conciliar duas vezes o mesmo lançamento na
  mesma conta. Uma transferência pode ser conciliada uma vez em cada conta, na de origem e na de
  destino.

**`fin_regras_conciliacao`**
- **Colunas:**
  - `id`, `texto` (o trecho procurado na descrição, sem distinguir maiúsculas nem acentos) e
    `direcao` (`saida`, `entrada` ou `ambas`);
  - `tipo` (`despesa` ou `receita`), `categoria_id`, `centro_custo_id` e `favorecido_id`;
  - `ativa`, `prioridade`, `created_at`, `updated_at` e `deleted_at`.

### D2. Parser

**OFX (SGML 1.x ou XML 2.x).**
- Lê cada bloco `<STMTTRN>` com regex tolerante a tags sem fechamento.
- Extrai `DTPOSTED` (AAAAMMDD), `TRNAMT` (com ponto ou vírgula), `FITID`, `MEMO`/`NAME` e
  `CHECKNUM`/`REFNUM`.
- Converte o arquivo de ISO-8859-1 para UTF-8 quando ele não é UTF-8 válido.

**CSV.**
- Detecta o separador (`;` ou `,`) pela primeira linha.
- Pula o cabeçalho quando a primeira coluna não é data.
- Aceita:
  - 3 colunas: data, descrição e valor;
  - 4 colunas: data, descrição, crédito e débito. Neste caso, o valor é crédito − débito, com o
    débito tomado como positivo.
- Aceita valor como "1.234,56", "-1234.56" ou "R$ 1.234,56".

**Limites.**
- O arquivo pode ter até 5 MB e até 5.000 linhas.
- Uma linha inválida é contada e listada no resultado, mas não impede as outras.

### D3. Sugestões

Os candidatos para uma linha são os lançamentos que:
- têm `status = realizado` e não estão excluídos;
- não estão em `fin_conciliacoes` para essa conta;
- têm data de caixa a até 5 dias da linha.

A direção do lançamento precisa casar com a da linha:

| Linha | Lançamentos aceitos |
|---|---|
| Saída (valor < 0) | despesa da conta, ou transferência que sai da conta |
| Entrada | receita da conta, ou transferência que chega na conta |

**Ordem.** Os candidatos com valor exatamente igual vêm primeiro, ordenados pela diferença de
dias. Depois vêm os outros, até 20.

**Seleção de vários.** A tela mostra os candidatos com caixa de seleção. Conciliar exige que a soma
dos valores selecionados seja igual ao valor absoluto da linha, com tolerância de 0,01.

**Conciliação automática.** Para cada linha pendente, se houver exatamente um candidato com valor
igual e data até 3 dias, e esse candidato não for o único candidato de outra linha da mesma rodada,
a linha é conciliada com ele.

### D4. Lançar pela linha e regras

**Lançar pela linha.** `lancarDaLinha` cria o lançamento por
`FinanceiroGerencialService::salvarLancamento`, com:
- `tipo` despesa (saída) ou receita (entrada), e `valor = |valor|`;
- data de caixa igual à data da linha, e competência igual ao mês da data;
- a conta da linha;
- a descrição e o documento vindos da linha;
- a categoria, o centro de custo e o favorecido escolhidos.

Os erros do serviço, como a categoria obrigatória e o mês fechado, voltam para a tela. Depois de
criar o lançamento, a linha é conciliada com ele.

**Regras.**
- `regraPara(linha)` devolve a primeira regra ativa, por prioridade crescente e depois por id,
  cujo texto está contido na descrição da linha e cuja direção é compatível.
- A regra só sugere: a tela mostra a regra ao lado da linha.
- `lancarPelasRegras(conta, importacao)` aplica `lancarDaLinha` em todas as linhas pendentes que
  têm regra e sem sugestão de valor igual. A operação para em erro de mês fechado e informa
  quantas linhas lançou.

### D5. Resumo

O período do resumo é de `data_inicio` a `data_fim` das linhas do filtro (a importação, ou o mês
escolhido). O resumo traz:
- o total de entradas e de saídas do extrato;
- o total do sistema nessa conta e nesse período, pela data de caixa e só com lançamentos
  realizados;
- os lançamentos do sistema no período que não estão conciliados.

### D6. Tela e rotas

| Rota | Permissão | Uso |
|---|---|---|
| `GET /admin/financeiro/conciliacao` | `financeiro.ver` | Tela; filtros `conta_id`, `importacao_id`, `status`, `mes` |
| `POST /admin/financeiro/conciliacao/importar` | `financeiro.gerenciar` | Importar o extrato (upload) |
| `POST /admin/financeiro/conciliacao/acao` | `financeiro.gerenciar` | Campo `acao`: `conciliar` (`linha_id` e `lancamentos[]`), `automatico`, `lancar`, `lancar_regras`, `ignorar` ou `desfazer` |
| `GET /admin/financeiro/conciliacao/regras` | `financeiro.ver` | Lista e formulário das regras |
| `POST /admin/financeiro/conciliacao/regras` | `financeiro.gerenciar` | Salvar uma regra |
| `POST /admin/financeiro/conciliacao/regras/excluir` | `financeiro.gerenciar` | Excluir; `TrashService` com justificativa |

Todas as ações de escrita ficam na auditoria.

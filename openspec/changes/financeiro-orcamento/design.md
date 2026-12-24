# Design

## Decisions

### D1. Tabela

```sql
fin_orcamentos (
  id, categoria_id → fin_categorias ON DELETE CASCADE, competencia CHAR(7), valor DECIMAL(12,2),
  atualizado_por_usuario_id, created_at, updated_at,
  UNIQUE (categoria_id, competencia)
)
```

Um orçamento sem valor não fica gravado. Salvar com o campo vazio ou com 0 apaga a linha.

### D2. Salvar o ano

`OrcamentoService::salvarAno($ano, array $valores, $actor)` recebe `$valores[categoria_id][mes] =
"1.234,56"` e grava tudo numa transação, com `INSERT ... ON DUPLICATE KEY UPDATE` (compatível com
MySQL 5.7). As regras:
- o ano vai de 2000 a 2100;
- a categoria deve existir;
- o valor fica entre 0 e 10.000.000,00. Um valor inválido recusa tudo e lista as categorias com
  erro.

A ação fica na auditoria (`financeiro.orcamento.salvo`), com o ano e a quantidade de valores.

### D3. Realizado e previsto

Uma consulta por competência:

```sql
SELECT categoria_id, status, SUM(valor) FROM fin_lancamentos
WHERE deleted_at IS NULL AND competencia = :c AND tipo IN ('receita','despesa')
  AND status IN ('realizado','previsto') GROUP BY categoria_id, status
```

- O valor de uma categoria-pai é o dela mais o das filhas, somados no PHP com o mapa `parent_id`.
- **Despesa:**
  - `percentual = realizado ÷ orçado × 100`;
  - situação: `estourado` acima de 100, `atencao` a partir de 80, senão `dentro`;
  - `comprometido = realizado + previsto` aparece à parte, com o aviso "pode estourar" quando passa
    do orçado.
- **Receita:** situação `meta_atingida` com 100% ou mais, senão `abaixo_meta`.

A cor nunca é o único sinal. A situação aparece sempre em texto, com um ícone. O indicador visual é
um `<meter>` nativo (`low=80`, `high=100`), que já tem significado acessível.

### D4. Avisos

- **Painel:** `OrcamentoService::estouradosNoMes(date('Y-m'))` devolve a quantidade de categorias e
  um link para o acompanhamento.
- **Salvar lançamento:** depois de salvar uma despesa (realizada ou prevista), o controller chama
  `OrcamentoService::avisoDeEstouro($categoriaId, $competencia)`.
  - O aviso considera a categoria e a categoria-pai dela.
  - O total usado é o comprometido (realizado + previsto).
  - Se o total passar do orçado, a mensagem de sucesso ganha: "Atenção: a categoria X passou do
    orçamento de MM/AAAA (R$ a de R$ b)."
  - Uma falha no aviso vai só para o log e nunca impede o salvamento.

### D5. Telas e rotas

| Rota | Permissão | Uso |
|---|---|---|
| `GET /admin/financeiro/orcamento?competencia=AAAA-MM` | `financeiro.ver` | Acompanhamento, com navegação para o mês anterior e o seguinte |
| `GET /admin/financeiro/orcamento/editar?ano=AAAA` | `financeiro.gerenciar` | Grade do ano |
| `POST /admin/financeiro/orcamento/editar` | `financeiro.gerenciar` | Salvar a grade |

A grade lista as categorias ativas, primeiro despesas e depois receitas, como no plano de contas.
As categorias inativas que já têm orçamento no ano também aparecem.

O menu ganha "Orçamento".

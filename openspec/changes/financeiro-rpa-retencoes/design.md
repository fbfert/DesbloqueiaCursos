# Design

## Decisions

### D1. Tabela versionada

`fin_tabelas_retencao` tem uma linha por vigência:

| Coluna | Conteúdo |
|---|---|
| `vigencia_inicio` | `CHAR(7)` AAAA-MM, `UNIQUE` |
| `inss_aliquota`, `inss_teto`, `inss_patronal_aliquota` | Parâmetros do INSS |
| `irrf_faixas` | `TEXT` JSON: lista de `{ate, aliquota, deducao}`; a última faixa tem `ate: null` |
| `irrf_deducao_dependente`, `irrf_desconto_simplificado` | Deduções do IRRF |
| `reducao_isencao_ate`, `reducao_maxima`, `reducao_constante`, `reducao_fator`, `reducao_ate` | Redução da Lei 15.270/2025 |
| `fonte` | Origem dos valores |

A tabela vigente de uma competência é a de maior `vigencia_inicio` que seja menor ou igual à
competência.

**Valores da vigência 2026-01:**
- **INSS:** 11%, teto R$ 8.475,55, cota patronal 20%;
- **IRRF:**

  | Até | Alíquota | Dedução |
  |---|---|---|
  | R$ 2.428,80 | 0% | — |
  | R$ 2.826,65 | 7,5% | R$ 182,16 |
  | R$ 3.751,05 | 15% | R$ 394,16 |
  | R$ 4.664,68 | 22,5% | R$ 675,49 |
  | acima | 27,5% | R$ 908,73 |

- **deduções:** R$ 189,59 por dependente e desconto simplificado de R$ 607,20;
- **redução:** total até R$ 5.000,00 (máximo de R$ 312,89). De R$ 5.000,01 a R$ 7.350,00, a redução
  é 978,62 − 0,133145 × rendimento. Ela nunca passa do imposto.

**Edição.** O admin só cria e edita vigências. A vigência usada por um espelho já gerado fica
copiada no `calculo_json` do espelho.

### D2. Cálculo

`RetencaoService::calcular($bruto, ?array $fiscal, $competencia)`:

**Professor PJ ou sem perfil PF.** Devolve `aplicavel => false` com o motivo.

**INSS.**
- Se o perfil diz que o professor já contribui pelo teto em outra fonte, o INSS é 0.
- Senão, o INSS é `min(bruto, teto) × alíquota`.
- A cota patronal é `bruto × patronal` (custo da empresa, sem teto). O texto avisa: "no Simples
  Nacional (anexos I a III) a cota patronal em geral não se aplica; confirme com o contador".

**IRRF.**
- `deducoes_legais = INSS + dependentes × dedução por dependente`.
- A base é `bruto − max(deducoes_legais, desconto simplificado)`, nunca negativa.
- O imposto pela tabela é `base × alíquota da faixa − dedução da faixa`, nunca negativo.
- A redução usa o rendimento bruto tributável do mês:
  - até `reducao_isencao_ate`, é `min(imposto, reducao_maxima)`;
  - até `reducao_ate`, é `min(imposto, max(0, constante − fator × bruto))`;
  - acima disso, é 0.
- O IRRF é o imposto menos a redução, arredondado a 2 casas.

**ISS.** É `bruto × alíquota de ISS do perfil`.

**Líquido estimado.** É `bruto − INSS − IRRF − ISS`.

**Retorno.** Devolve cada número e `passos`, uma lista de textos que explicam o cálculo. Os passos
aparecem no espelho.

**Bruto usado.** É o `valor_bruto` do repasse, ou seja, o rateio antes da retenção do perfil.

### D3. Espelho

`gerarEspelhoRpa` calcula com a tabela da competência e grava nas colunas novas:
- `inss_estimado`, `irrf_estimado`, `iss_estimado`, `inss_patronal_estimado` e `liquido_estimado`;
- `calculo_json`, com os passos, a tabela usada e os dados do perfil.

O HTML é reescrito, sem CSS externo, com tabela simples e pronto para impressão. Os valores que de
fato valem (`valor_retenido` e `valor_liquido` do repasse) continuam em destaque como "valor pago".

`regerarEspelhosDaCompetencia($competencia)` atualiza o arquivo e as colunas dos espelhos existentes
dos repasses do mês e cria os que faltam. A operação fica na auditoria.

### D4. Relatório

`RetencaoService::relatorio($competencia)` calcula na hora a partir dos repasses do mês (status
diferente de cancelado), agrupados por professor. A soma é feita por professor porque o IRRF
incide sobre o total pago no mês.

Também devolve:
- os totais;
- o aviso de professores sem perfil fiscal.

O CSV usa `;` e UTF-8 com BOM.

### D5. Rotas e permissões

| Rota | Permissão | Uso |
|---|---|---|
| `GET /admin/financeiro/retencoes` | `financeiro.ver` | Relatório |
| `GET /admin/financeiro/retencoes?formato=csv` | `financeiro.ver` | CSV do relatório |
| `POST /admin/financeiro/retencoes/regerar` | `financeiro.gerenciar` | Regerar espelhos do mês |
| `GET /admin/financeiro/retencoes/tabelas` | `financeiro.ver` | Lista e formulário das vigências |
| `POST /admin/financeiro/retencoes/tabelas` | `financeiro.gerenciar` | Salvar uma vigência |

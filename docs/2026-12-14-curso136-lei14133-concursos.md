# Curso 136 — Nova Lei de Licitações para Concursos (2026-12-14)

Terceiro curso da categoria **Concursos** (id 16, ainda inativa), no formato do curso 135.
Spec: `docs/superpowers/specs/2026-12-14-curso-lei14133-concursos-design.md`; plano:
`docs/superpowers/plans/2026-12-14-curso-lei14133-concursos.md`.

- **Nome:** Nova Lei de Licitações para Concursos (Lei nº 14.133/2021)
- **Slug:** `concursos-lei-14133` · **turma** 86 (`LICCON01-2027A`, planejada) · **professor** Felipe Boeck Fert (id 7)
- **Situação:** rascunho, sem preço. Capa: `/assets/uploads/thumbnails/thumb-20261214170041-d24dd8174674.webp`
  (SVG de origem no scratch da sessão; layout igual ao das capas 134/135).
- **Carga:** 20 h/a = 6 módulos × 3 h/a (2 aulas + 1 revisão) + 2 h/a de avaliação.
- **Quiz final:** quiz 64 (item 2216), 30 por tentativa em 3 blocos de 10, banco de 90 (30/30/30, 6/18/6 por
  dificuldade), 3 tentativas sem repetição, 70%, obrigatório.

| Módulo | Aulas (obrigatórias) | Lei seca (complementar) | Bloco do quiz |
|---|---|---|---|
| 1 Fundamentos, agentes e fase preparatória | 2198, 2199, 2200 (revisão) | 2217 | `FUNDAMENTOS_MODALIDADES` |
| 2 Modalidades, critérios e regimes | 2201, 2202, 2203 (revisão) | 2218 | `FUNDAMENTOS_MODALIDADES` |
| 3 Fase externa | 2204, 2205, 2206 (revisão) | 2219 | `FASE_EXTERNA_DIRETA` |
| 4 Contratação direta | 2207, 2208, 2209 (revisão) | 2220 | `FASE_EXTERNA_DIRETA` |
| 5 Procedimentos auxiliares e contratos | 2210, 2211, 2212 (revisão) | 2221 | `CONTRATOS_SANCOES` |
| 6 Execução, sanções, controle e crimes | 2213, 2214, 2215 (revisão) | 2222 | `CONTRATOS_SANCOES` |

Estado final: 24 itens publicados, 36 figuras, 18 mapas mentais, 140 exercícios com gabarito.

## Fontes (`resources/templates/concursos/licitacoes/fontes/`)

Lei 14.133/2021 compilada (dez/2026; alterada pelas Leis 14.628/2023, 14.770/2023, 15.210/2025, 15.266/2025,
15.471/2026 e LC 198/2023), Decreto 12.807/2025 (valores de 2026), Decretos 11.246/2022 e 11.462/2023 (regra federal),
LC 123/2006 arts. 42–49, CP arts. 337-E a 337-P e CF arts. 22, XXVII; 37, XXI; 173, § 1º, III.

- **Valores:** a lei mostra os valores originais; os de 2026 são do Decreto 12.807/2025 (dispensa: R$ 130.984,20 e
  R$ 65.492,11). O curso ensina os dois e diz sempre qual é a base. **O art. 3º desse decreto delegou as atualizações
  seguintes à autoridade máxima do MGI**: os valores de 2027 devem sair por ato do ministério, não por decreto no
  Planalto. O monitor só vê isso se o Planalto anotar a lei; conferir em janeiro de 2027.
- **Conversão do HTML do Planalto:** o texto revogado nem sempre está em `<strike>`; também vem em `<s>` e em
  `style="text-decoration: line-through"` (LC 123; arts. 75, XVI, 79, 175 e 191 da 14.133; Decreto 11.246). As fontes
  foram geradas com um parser que ignora os três. Um dispositivo por linha, quebrando só em início de dispositivo.
- Do art. 178 em diante a lei reescreve outras leis ("Art. 37 ....", "Art. 337-E" etc.): não são artigos da 14.133.

## Produção

- `scripts/seed_curso_lei14133_concursos.php`; itens de lei seca criados à parte (2217–2222, ordem 4, não obrigatórios).
- Briefing: `resources/templates/concursos/licitacoes/briefing-producao-licitacoes.md`.
- 6 agentes Sonnet de aulas (um por módulo, com figuras, mapa mental e a lei seca do módulo), ~10–13 min cada.
  Depois, 3 agentes de questões **com as aulas já gravadas e os exercícios exportados em texto**: repetição medida
  0 questões ≥ 0,35 e 2 ≥ 0,2 (máx. 0,24), contra 27 ≥ 0,2 no curso 135 antes da correção.
- Custo aproximado: ~2,6M tokens em agentes (6 aulas ~1,32M; 3 questões ~0,59M; 4 revisores ~0,89M).

### Correções em scripts compartilhados (backups em `/home/desbloqueiacursos/backups/*.2026-12-14`)

- `gerar_lei_seca.py`: chaves `l14133`, `dec12807`, `dec11246`, `dec11462`, `lc123`, `cp`, `cflic`; numeral romano com
  L e C (XL, LX); `Subseção`; na 14.133, artigo repetido pega a **primeira** ocorrência (as seguintes são de outras leis)
  e descarta a redação de MP com "Vigência encerrada"; tira "(Vide ...)" (inclusive sem parêntese de fechamento),
  "(Promulgação partes vetadas)", aspas de fechamento órfãs, "Regulamento"/"Vigência" soltos no fim da linha e a
  rubrica do artigo seguinte colada no fim de um artigo do CP; quebra de linha depois de "de AAAA", "Regulamento" e
  "Produção de efeitos".
- `scripts/monitorar_fontes_legais.php`: `removerTachado()` (DOM) tira `<s>`, `<del>` e `line-through` antes de comparar.
  Com isso, os monitores dos cursos 134 e 135 passaram a acusar a redação revogada do art. 41-A do ECA Digital (MP
  1.319/2025) que estava no arquivo de fonte; a linha da MP foi removida de `lgpd/fontes/` e `eca-digital/fontes/`
  (as aulas já ensinavam 17/03/2026). Os três monitores estão limpos.

## Monitor

`resources/templates/concursos/licitacoes/monitor.json` (lei, Decreto 12.807, Decretos 11.246 e 11.462). Cron do root
às segundas 6h20 via runuser, e-mail para fbfert@gmail.com só quando muda. Estado em
`storage/app/monitor-fontes/curso-136-lei-14133/` (dono: usuário do site).

## Revisão independente

- **Aulas** (3 revisores Sonnet, só leitura): 2 altos, 4 médios, 23 baixos. Os altos: citações do art. 74, § 5º, e do
  art. 75, § 1º, que mostravam entre aspas os incisos do caput (o agente escolheu as linhas pelo número romano sem o
  parágrafo). Uma checagem automática passou a conferir, em todas as caixas `.lei`, se cada linha pertence ao parágrafo
  citado: só esses dois casos; corrigidos copiando da fonte. Médios: sanção do inciso I do art. 155 na revisão 2215;
  "concorrência" para bem comum (2209); nota sobre o art. 37, § 2º (2218); histórico do art. 75, XVI (2208).
- **Quiz** (1 revisor antes da importação): nenhum gabarito errado. Alto: questão que pedia o valor dobrado calculado
  pelo autor (R$ 130.984,22, a R$ 0,02 do valor oficial do inciso I). Médios: explicação que tornava defensável um
  distrator do art. 75, § 1º; "a última alternativa" numa explicação; 3 pistas de comprimento. Tudo corrigido no JSON
  antes de importar (backup dos lotes no scratch).

### Não tratado (baixo)
- Títulos das leis secas 2219 e 2220 não citam o art. 164, a LC 123 e as alienações.
- 7 questões com a correta 20% a 27% mais longa que o distrator mais curto.
- Anotações "(Redação dada...)" e "(Incluído...)" seguem na lei seca, como nos cursos 134/135.

## Pendências antes de publicar

Preço, ativação da categoria Concursos e, depois das primeiras turmas, `scripts/calibrar_questoes_quiz.php --quiz=64`.
Em janeiro de 2027: valores de 2027 (ato do MGI) — atualizar as aulas 2198, 2202, 2203, 2204, 2208, 2209, 2211, 2212,
as leis secas e as questões que citam valores de 2026.

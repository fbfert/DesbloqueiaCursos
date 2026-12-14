# Curso 137 — Regulamentos da ANPD para Concursos (2026-12-14)

Quarto curso da categoria **Concursos** (id 16, ainda inativa), no padrão do curso 134 (6 módulos × 3 aulas + 1
revisão). Foco: candidatos a concursos na área, em especial o concurso da própria Agência Nacional de Proteção de Dados
(cargo de Especialista em Regulação de Proteção de Dados; banca de itens certo/errado). O curso 134 (LGPD) é o
pré-requisito recomendado: este curso não reensina a LGPD.
Spec: `docs/superpowers/specs/2026-12-14-curso-regulamentos-anpd-concursos-design.md`; plano:
`docs/superpowers/plans/2026-12-14-curso-regulamentos-anpd-concursos.md`.

- **Slug:** `concursos-regulamentos-anpd` · **turma** 87 (`ANPDCON01-2027A`, planejada) · **professor** Felipe Boeck Fert (id 7)
- **Situação:** rascunho, sem preço. Capa: `/assets/uploads/thumbnails/thumb-20261214180822-36e264282963.webp`
  (layout das capas 134–136, com escudo e cadeado).
- **Carga:** 30 h/a = 6 módulos (4+4+5+5+6+4 h/a) + 2 h/a de avaliação.
- **Quiz final:** quiz 65 (item 2247), 30 por tentativa em 3 blocos de 10, banco de 90 (30/30/30, 6/18/6 por
  dificuldade), 70%, obrigatório.

| Módulo | Aulas (obrigatórias) | Lei seca (complementar) | Bloco do quiz |
|---|---|---|---|
| 1 A ANPD como agência reguladora | 2223, 2224, 2225, 2226 (revisão) | 2248 | `REGULACAO_FISCALIZACAO` |
| 2 Fiscalização | 2227, 2228, 2229, 2230 (revisão) | 2249 | `REGULACAO_FISCALIZACAO` |
| 3 Processo administrativo sancionador | 2231, 2232, 2233, 2234 (revisão) | 2250 | `SANCIONADOR_DOSIMETRIA` |
| 4 Sanções e dosimetria | 2235, 2236, 2237, 2238 (revisão) | 2251 | `SANCIONADOR_DOSIMETRIA` |
| 5 Incidente, encarregado e pequeno porte | 2239, 2240, 2241, 2242 (revisão) | 2252 | `AGENTES_TRANSFERENCIA` |
| 6 Transferência internacional | 2243, 2244, 2245, 2246 (revisão) | 2253 | `AGENTES_TRANSFERENCIA` |

Estado final: 30 itens HTML publicados, 48 figuras, 24 mapas mentais, 175 exercícios com gabarito (105 de certo ou
errado). Aulas com 4 exercícios (2 de certo ou errado); revisões com 12 (6 + 6, 50% Certo).

## Fontes (`resources/templates/concursos/anpd/fontes/`)

Res. CD/ANPD 1/2021 (consolidada com a Res. 4/2023), 2/2022 (com a Res. 15/2024), 4/2023 (com Apêndices I e II do
PDF; as 4 fórmulas, que são imagem no original, estão transcritas em linhas `[fórmula]`), 5/2023, 10/2023, 15/2024,
18/2024, 19/2024 (com a retificação de 18/08/2025), 23/2024, 30/2025, 31/2025, 32/2026; Enunciado CD/ANPD 1/2023;
LGPD compilada; Lei 13.848/2019; Lei 15.352/2026; Lei 10.871/2004, arts. 1º a 4º.

- O DOU (in.gov.br) é aplicação JavaScript: os textos vieram das páginas da ANPD no gov.br e da Biblioteca Digital do MJ.
- A Portaria ANPD 16/2021 (processo de regulamentação) não foi obtida: o processo normativo é ensinado pela Lei
  13.848/2019 e pelas Res. 5, 23 e 31; a portaria só é citada.
- **Mandato do Conselho Diretor:** a LGPD (art. 55-D, § 3º) diz 4 anos; a Lei 15.352/2026 manteve os mandatos em curso
  (art. 12) e mandou as nomeações seguintes observarem as Leis 9.986 e 13.848, com a transição do art. 50 desta (art. 17).
  O curso ensina a transição sem afirmar uma duração única, e nenhuma questão cobra a duração.
- **Fatos da norma que a aula avisa:** o Apêndice I da Res. 4/2023 remete ao "art. 13, parágrafo único, I" para o dobro
  da vantagem auferida, mas a regra está no art. 15, I; a Res. 2/2022 consolidada cita a Res. 15 uma vez como de
  25/04/2024 (a data oficial é 24/04/2024).
- **Revogados na Res. 1/2021:** art. 35, § 4º, e art. 36, § 3º (Res. 4/2023). O art. 35, § 3º (prorrogação uma única
  vez), está vigente. O arquivo de fonte tinha as anotações de revogação soltas; agora elas trazem o parágrafo.

## Produção

- `scripts/seed_curso_regulamentos_anpd_concursos.php` (curso, turma, 6 módulos, 24 aulas, 6 leis secas, quiz e blocos).
- Briefing: `resources/templates/concursos/anpd/briefing-producao-anpd.md` (travas conferidas contra a fonte antes do disparo).
- 6 agentes Sonnet de aulas (um por módulo, com figuras, mapa mental e lei seca), 8–11 min cada. Conferência
  automática das caixas `.lei` (cada linha pertence ao dispositivo da `<cite>`): 285 caixas, 0 problemas reais.
- 3 agentes de questões com os exercícios das aulas exportados: repetição 0 questões ≥ 0,35 e 2 ≥ 0,2 (máx. 0,25).
- Custo aproximado: ~2,7M tokens em agentes (6 aulas ~1,17M; 3 questões ~0,57M; 3 revisores de aulas ~0,69M;
  2 revisores de quiz ~0,3M).

### Correções em scripts compartilhados (backups em `/home/desbloqueiacursos/backups/`)

- `gerar_lei_seca.py`: chaves `res05`, `res10`, `res23`, `res30`, `res31`, `enun01`, `l13848` (primeira ocorrência),
  `l10871`; modo **`trecho`** para texto sem número de artigo (enunciado, tabelas e fórmulas dos apêndices, itens de
  anexo), com `rotulo` como citação; corte em ANEXO, APÊNDICE, CLÁUSULA e SEÇÃO em maiúsculas; tira a assinatura do
  Diretor-Presidente do último artigo; descarta as **rubricas** das resoluções em linha própria ("Termo de ajustamento de
  conduta", "Efeito suspensivo"), que colavam no fim do artigo anterior. As leis secas do curso 136 saem idênticas.

## Monitor

`resources/templates/concursos/anpd/monitor.json`: página de regulamentações da ANPD (resolução nova ou mudança de
status; todas as 13 atuais na base), LGPD e Lei 13.848. Cron do root às segundas 6h30 via runuser, e-mail para
fbfert@gmail.com só quando muda. Estado em `storage/app/monitor-fontes/curso-137-regulamentos-anpd/`.
**Atenção:** a revisão da Res. 1/2021 (consulta encerrada em 26/10/2026) e a da Res. 4/2023 estão na agenda
(Res. 31/2025, item 14). Quando saírem, os módulos 2 a 4 precisam de revisão.

## Revisão independente

- **Aulas** (3 revisores Sonnet, só leitura): 0 críticos, 10 importantes, 21 menores, todos aplicados e regravados.
  Importantes: rubricas coladas em 7 caixas da lei seca 2250 (defeito do gerador, corrigido); advertência "mesmo em
  infração grave" (2236); justificativa inventada para o art. 3º, § 5º, da Res. 4 (2235); exercício de cálculo sem
  dizer que a loja nunca faturou (2238); conceito de ARR sem base na fonte (2224, 2226, 2248); "aplicam-se
  diretamente" para selos e certificados (2243); "só a Seção I é preenchida" (2244); reconsideração do art. 34
  atribuída ao procedimento do art. 14 (2245); art. 8º, § 2º, da Res. 19 generalizado (2245); EduKids usada como
  pequeno porte beneficiado, contra a própria aula 2241 (2242). Dois exercícios de revisão que repetiam proposição
  foram trocados (2226 ex. 10; 2230 ex. 2).
- **Quiz** (2 revisores antes da importação, 90 questões): nenhum gabarito errado nem distrator defensável. Bloco 1:
  em 4 questões a correta era 30% a 56% mais longa que a segunda maior (pista); dois distratores de cada foram
  reescritos com o mesmo comprimento. Menores: 4 explicações e 1 enunciado. Medidas finais (correta mais longa / mais
  curta): 6/5, 8/4, 7/5. Importadas 30/30/30, cada uma com 4 alternativas e 1 correta.

### Não tratado (baixo)
- Anotações "(Redação dada...)" e "(Incluído...)" seguem na lei seca, como nos cursos 134–136: aqui elas mostram o
  que a Lei 15.352/2026 mudou, que é matéria do curso.

Correção posterior: o item 2228 passou a se chamar "Orientação, atuação preventiva e requerimentos" (o título antigo
citava monitoramento, que é tema da 2229); banco, seed, briefing, corpo e remissões da lei seca 2249 atualizados.

## Pendências antes de publicar

Preço, ativação da categoria Concursos, publicar o item do quiz (2247, em rascunho como o do curso 136) e conferir o edital do concurso da ANPD (previsto para até 24/12/2026, banca
Cebraspe, segundo sites de cursos preparatórios): o conteúdo programático pode pedir temas fora dos regulamentos
(LGPD, que está no curso 134, e outras matérias). Depois das primeiras turmas: `scripts/calibrar_questoes_quiz.php --quiz=65`.

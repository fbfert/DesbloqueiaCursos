# Curso Regulamentos da ANPD para Concursos — Plano de execução

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Produzir e gravar no banco o curso "Regulamentos da ANPD para Concursos" no padrão do curso 134.

**Architecture:** Pipeline do 136: fontes oficiais limpas → seed (curso, turma, módulos, itens, quiz) → briefing →
6 agentes Sonnet de aulas (com figuras, mapa mental e JSON da lei seca) → checagens automáticas → 3 agentes de
questões lendo os exercícios gravados → medições → revisores (aulas e quiz) → correções → importação → monitor,
capa, relatório, memória, commit.

**Tech Stack:** PHP 8.x (`scripts/`), MySQL 5.7, Python 3 (`gerar_lei_seca.py`, `medir_repeticao_quiz.py`), agentes Sonnet.

**Spec:** `docs/superpowers/specs/2026-12-14-curso-regulamentos-anpd-concursos-design.md`

## Global Constraints
- 30 h/a = 6 módulos × (3 aulas + 1 revisão) + avaliação; quiz 30/tentativa, 3 blocos de 10, banco 90 (30 por
  bloco), 3 tentativas, 70%, obrigatório. Lei seca: 1 item por módulo, não obrigatório.
- Categoria 16, professor id 7, rascunho, sem preço. Slug `concursos-regulamentos-anpd`; turma `ANPDCON01-2027A`.
- Pasta: `resources/templates/concursos/anpd/` (fontes em `fontes/`). Gravar aulas com
  `gravar_aula_tea.php --templates=concursos --slug=concursos-regulamentos-anpd`.
- Blocos: `REGULACAO_FISCALIZACAO` (M1–2), `SANCIONADOR_DOSIMETRIA` (M3–4), `AGENTES_TRANSFERENCIA` (M5–6).
- Todo Agent com `model: "sonnet"`. `\cp -f`. Gravar/importar como root a partir do scratchpad.
- Texto normativo só da fonte; corretores não editam `fontes/`. PT-BR com acentuação correta.

## Review Focus
1. Linha de caixa `.lei` que não pertence ao dispositivo citado (defeito do 136) → `checar_caixas.py` adaptado às
   resoluções, 0 casos antes da revisão.
2. Conteúdo de minuta/consulta pública ensinado como norma vigente → trava no briefing; grep "consulta pública",
   "minuta", "proposta" nas aulas.
3. Prazos e percentuais da Res. 1, Res. 4 (fórmula da multa) e Res. 15 (prazo de comunicação) errados → conferência
   no briefing (Task 3) e pelos revisores; nenhum número derivado sem estar na fonte.
4. Questão de quiz repetindo exercício → nenhuma ≥0,35, no máx. 10 ≥0,2.
5. Viés da correta mais longa/curta → por bloco ≤10/30 cada; item certo/errado com proporção C/E entre 40% e 60%.

---

### Task 1: Fontes oficiais
**Files:** Create `resources/templates/concursos/anpd/fontes/*.txt`
- [ ] Baixar texto oficial (DOU ou página da ANPD) das Res. 1/2021, 2/2022, 4/2023, 5/2023, 10/2023, 15/2024,
  18/2024, 19/2024, 23/2024, 30/2025, 31/2025, 32/2026, Enunciado 1/2023, Portaria 16/2021; LGPD compilada e Lei
  15.352/2026 do Planalto. Reaproveitar as da pasta `lgpd/fontes/` como conferência.
- [ ] Converter com parser que ignora texto revogado; um dispositivo por linha; aplicar retificações (Res. 1 pela
  Res. 4; Res. 2 pela Res. 15; Res. 19 de 18/08/2025) e anotar no cabeçalho.
- [ ] Conferir contagem de artigos por resolução e anexos (Res. 4: metodologia de cálculo; Res. 19: cláusulas).

### Task 2: Seed
**Files:** Create `scripts/seed_curso_regulamentos_anpd_concursos.php` (base: `seed_curso_lgpd_concursos.php`)
- [ ] 6 módulos do spec, 24 itens, quiz com os 3 blocos; `php -l`; rodar; conferir por SELECT; anotar ids.
- [ ] Criar os 6 itens de lei seca (ordem 4, não obrigatórios).

### Task 3: Briefing
**Files:** Create `resources/templates/concursos/anpd/briefing-producao-anpd.md` (estrutura do 136)
- [ ] Travas conferidas na fonte: prazos da Res. 1, cálculo da multa da Res. 4, prazo de comunicação de incidente
  (Res. 15), pequeno porte (Res. 2 com Res. 15), encarregado (Res. 18), mecanismos de transferência (Res. 19).
- [ ] Regras: minuta não é norma; itens certo/errado nas revisões; lições do 136; revisar o briefing contra a fonte.
- [ ] Adicionar as chaves das fontes no `gerar_lei_seca.py`.

### Task 4: Produção das aulas
- [ ] 6 agentes de aulas (um por módulo), Sonnet, em paralelo: gravam as aulas e deixam o JSON da lei seca.
- [ ] Gerar e gravar a lei seca; rodar `checar_caixas.py` adaptado; corrigir copiando da fonte.

### Task 5: Questões, medição e importação
- [ ] Exportar os exercícios das aulas; 3 agentes de questões (um por bloco) em lote JSON, só dry-run.
- [ ] Medir repetição e viés; revisor do quiz; aplicar correções; importar; conferir 90 (30/bloco), 1 correta cada.

### Task 6: Revisão independente das aulas
- [ ] 3 revisores Sonnet (M1–2, M3–4, M5–6) só apontam em .md; aplicar altas e médias e baixas de conteúdo;
  regravar.

### Task 7: Monitor, capa e relatório
- [ ] `anpd/monitor.json` (página de regulamentações da ANPD, LGPD, Lei 15.352); cron às segundas 6h30; testar.
- [ ] Capa; relatório `docs/2026-12-14-curso<ID>-regulamentos-anpd-concursos.md`; memória; commit só dos arquivos
  deste curso.

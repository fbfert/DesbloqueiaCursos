# Curso 136 (provável) — Lei 14.133/2021 para Concursos — Plano de execução

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Produzir e gravar no banco o curso "Nova Lei de Licitações para Concursos (Lei nº 14.133/2021)" no formato do curso 135.

**Architecture:** Clonar o pipeline do 135: fontes oficiais baixadas → seed (curso, turma, módulos, itens, quiz) → briefing → agentes Sonnet (6 de aulas com figuras e mapa mental, 3 de questões, lei seca pelo gerador) → medições → importação pelo coordenador → revisão independente → monitor.

**Tech Stack:** PHP 8.x scripts (`scripts/`), MySQL 5.7, Python 3 (`gerar_lei_seca.py`, `medir_repeticao_quiz.py`), agentes Sonnet.

**Spec:** `docs/superpowers/specs/2026-12-14-curso-lei14133-concursos-design.md`

## Global Constraints
- 20 h/a = 6 módulos × (2 aulas + 1 revisão) + 2 h/a avaliação; quiz 30/tentativa, 3 blocos de 10, banco 90 (30 por bloco), 3 tentativas, 70%, obrigatório.
- Categoria 16, professor id 7, rascunho, sem preço. Slug `concursos-lei-14133`.
- Pasta: `resources/templates/concursos/licitacoes/` (fontes em `fontes/`). Gravar aulas com `gravar_aula_tea.php --templates=concursos --slug=…`.
- Todo Agent com `model: "sonnet"` explícito. `\cp -f` (cp é alias de cp -i). Gravar/importar como root a partir do scratchpad.
- Texto legal nunca digitado: vem do arquivo de fonte. Corretores não editam `fontes/`.
- Valores de dispensa/limites: os de 2026, com o ano escrito no texto ("valores atualizados para 2026 pelo Decreto nº …").
- PT-BR com acentuação correta em todo texto visível.

## Review Focus
1. Valores monetários (art. 75 I/II, art. 6º, etc.) citados com o número da lei original em vez do valor atualizado de 2026 → todo valor deve trazer o decreto e o ano; gate: grep por "R$" nas aulas e questões conferido contra o decreto.
2. Artigo/inciso errado em rótulo de figura ou lei seca (defeito recorrente) → conferência dos artigos citados nas figuras contra a fonte.
3. Questão de quiz repetindo exercício de aula → `medir_repeticao_quiz.py` com nenhum ≥0,35 e no máx. 10 ≥0,2.
4. Viés "correta é a mais longa/curta" → por bloco, correta mais longa ≤10/30 e mais curta ≤10/30.
5. Regra federal apresentada como regra geral (decretos federais valem para a União) → trava no briefing e checagem na revisão.

---

### Task 1: Fontes oficiais
**Files:** Create `resources/templates/concursos/licitacoes/fontes/*.txt`
- [ ] Baixar pelo `http://` do Planalto com `curl --http1.1`: Lei 14.133/2021 compilada, LC 123/2006 (arts. 42–49), CF (arts. 22 e 37), CP (arts. 337-E a 337-P), decreto de atualização de valores vigente em 2026 e decretos federais regulamentadores mais cobrados (agente de contratação/fiscal, SRP). Tirar `<strike>`, converter para texto.
- [ ] Verificar: `grep -c '^Art\.' lei-14133-2021.txt` ≈ 194; confirmar redação vigente dos arts. 6º, 75 e 337-E; anotar alterações posteriores (leis que mudaram a 14.133) no cabeçalho do briefing.
- [ ] Registrar o valor exato de dispensa (art. 75 I e II) de 2026 tirado do decreto.

### Task 2: Seed
**Files:** Create `scripts/seed_curso_lei14133_concursos.php` (cópia de `seed_curso_eca_digital_concursos.php`)
- [ ] Trocar nome, slug, turma (`LICCON01-2027A`), 6 módulos do spec, 18 aulas + 6 lei seca, quiz com blocos `FUNDAMENTOS_MODALIDADES`, `FASE_EXTERNA_DIRETA`, `CONTRATOS_SANCOES`.
- [ ] `php -l`; rodar; conferir por SELECT: 24 itens, 1 quiz, 3 blocos, categoria 16, status rascunho. Anotar ids.

### Task 3: Briefing
**Files:** Create `resources/templates/concursos/licitacoes/briefing-producao-licitacoes.md` (mesma estrutura do 135: Fontes, Travas, Mapa do curso, Aulas, Gravação, Questões, Itens)
- [ ] Travas confirmadas na fonte (Task 1): valores 2026, prazos do art. 55, limites de alteração do art. 125 (25%/50%), sanções do art. 156, regra federal × geral.
- [ ] Incluir as lições: quiz não repete cenário/proposição de exercício; exemplos como frase final sem "…"; figuras e mapa mental já no agente de aulas.
- [ ] Revisar o briefing eu mesmo contra a fonte antes de disparar (o 134 tinha 3 erros no briefing).

### Task 4: Produção (agentes)
- [ ] Avisar custo (~1,3M tokens, 10–15 min). Backup do estado.
- [ ] 6 agentes de aulas (um por módulo) + 3 de questões (um por bloco), Sonnet, em paralelo; questões em lote JSON no scratchpad, não importadas.
- [ ] Lei seca: `gerar_lei_seca.py` com chaves novas para as fontes (lei14133, lc123, cp, cf) — conferir o pai de inciso.

### Task 5: Medição e importação
- [ ] Viés de tamanho da correta e repetição (`exportar_quiz_e_exercicios.php` | `medir_repeticao_quiz.py`) — metas do Review Focus 3 e 4; refazer o que falhar.
- [ ] Grep de "R$" e de rótulos de artigo nas figuras contra as fontes.
- [ ] Importar com `importar_questoes_tea.php`; conferir 90 questões, 30 por bloco.

### Task 6: Revisão independente
- [ ] 3 revisores Sonnet (M1–M2, M3–M4, M5–M6+quiz) só leem e apontam em .md (trecho exato + correção).
- [ ] Corretores aplicam (aulas regravadas; questões pelo script de edições em transação, sem mudar a correta), após backup em `/home/desbloqueiacursos/backups/`.

### Task 7: Monitor, capa e relatório
- [ ] `licitacoes/monitor.json` (lei, decreto de valores, decretos regulamentadores); cron às segundas 6h20; testar uma execução.
- [ ] Capa; relatório `docs/2026-12-14-curso<ID>-licitacoes-concursos.md`; atualizar memória `categoria-concursos-lgpd`.
- [ ] Commit dos scripts/templates/docs (só os arquivos deste curso).

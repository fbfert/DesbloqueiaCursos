# Curso 132 — Prepare-se para o estágio | Introdução à Educação Inclusiva

Terceiro curso da coleção (130 TEA, 131 TDAH). Criado em 2026-12-01, em **rascunho**, sem preço.

## Estrutura (decisões do usuário)
- 40 h/a: M1 Panorama (8 h/a, 4 aulas) · M2 Princípios (8, 4) · M3 Prática (14, 5) · M4 Recursos (8, 4) · avaliação (2).
- Itens 2100–2116 (aulas html, publicadas), 2117 (quiz 54, publicado). Turma 82 `INCEST01-2026A` (planejada, até 2027-06-30).
- Quiz: 20 questões por tentativa (7 EI, 7 AI, 6 conceitos), 70%, 3 tentativas; banco 60 (21/21/18), sem cota por dificuldade.
- Panorama internacional restrito a marcos documentados (sem comparação entre países nem estatística).
- Casos-âncora criados para o curso: Lara (4 anos, baixa visão, roda de história) e Gustavo (3º ano, deficiência intelectual, convite da turma).

## Produção
- Seed: `scripts/seed_curso_inclusiva_estagio.php`. Briefing: `resources/templates/tea/briefing-producao-inclusiva.md`
  (lista fechada de normas e datas permitidas na trava 3).
- 7 agentes Sonnet (4 de aulas já com 2 figuras SVG cada, 3 de questões). Capa 1280×720 no mesmo layout da coleção.

## Verificações
- Datas e normas das 17 aulas conferidas contra a lista da trava 3; nenhuma estatística ou comparação entre países.
- Linguagem: termos proibidos só aparecem como "evite", citação do texto antigo da CF ou distrator.
- Questões: lote EI tinha a correta como a mais curta em 10/21 → refeito para 4/21. Finais: mais longa 5/5/4, mais curta 4/0/4.
  Explicações sem letra. `verificar_banco_questoes` OK (1 aviso leve). Simulação de 3 tentativas: 60 distintas.
- 34 figuras revisadas em prancha; aula 2112 conferida renderizada.

## Correção que afetou os três cursos
O componente `.checklist` do design system usa `display:flex` no `<li>`; itens com `<strong>` quebravam
em colunas ("Reconhecer a | barreira numa…"). Afetava 62 listas nos cursos 130, 131 e 132.
Override em `tea-extensao.css` (li em bloco, caixinha posicionada) e as 67 aulas regravadas com o corpo
idêntico (conferido: 0 corpos diferentes). Outros cursos que usam `design-system.css` com checklist e
`<strong>` dentro do item podem ter o mesmo defeito — não verificado.

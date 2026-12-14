# Curso Lei 14.133/2021 para Concursos — design (aprovado em 2026-12-14)

## Intenção
Terceiro curso da categoria Concursos (id 16), mesmo formato do curso 135 (ECA Digital), sobre a Nova Lei de Licitações.

## Decidido pelo usuário
- Tema: Lei 14.133/2021. Formato do 135: 20 h/a, 6 módulos × (2 aulas + 1 revisão com questões de banca) + 2 h/a avaliação.
- Quiz final: 30 questões/tentativa em 3 blocos de 10, banco 90, 3 tentativas, 70%, obrigatório.
- Lei seca anotada por módulo (complementar). Rascunho, sem preço, professor Felipe Boeck Fert (id 7).

## Abordagens
1. **Clonar o pipeline do 135** (seed, briefing, gerador de lei seca, medições, monitor) — escolhida: testado duas vezes, defeitos já corrigidos.
2. Pipeline novo — descartado: mais caro e reabre defeitos resolvidos.
3. 30 h/a cobrindo a lei toda (molde 134) — descartado pelo usuário (fica 20 h/a).

## Módulos (proposta aceita)
1. Fundamentos, agentes e fase preparatória (arts. 1–27)
2. Modalidades e critérios de julgamento (arts. 28–39)
3. Fase externa: edital, prazos, habilitação e recursos (arts. 53–71, 165–168)
4. Contratação direta: dispensa e inexigibilidade (arts. 72–76)
5. Procedimentos auxiliares e formalização dos contratos (arts. 78–114)
6. Alteração, extinção, sanções, controle e crimes (arts. 115–178; CP 337-E a 337-P)

Blocos do quiz: módulos 1–2, 3–4, 5–6.

## Restrições
- Seleção por incidência em prova; trechos de baixa incidência só na lei seca.
- Fontes: lei compilada do Planalto (sem `<strike>`), decreto anual de atualização de valores (valores de 2026 com o ano dito no texto), LC 123 arts. 42–49, CF arts. 22 XXVII e 37 XXI, decretos federais regulamentadores marcados como regra federal.
- Monitor inclui o decreto de valores (o de 2027 sai até 01/01/2027).
- Lições do 135: quiz não repete cenário/proposição de exercício de aula (medir com `medir_repeticao_quiz.py`); exemplo do briefing como frase final, nunca com "…"; medir viés da correta mais longa/curta; corretor não edita fontes.
- Agentes Sonnet com `model` explícito; estimativa ~1,3M tokens + ~400k revisão.

## Fica com o construtor
Títulos das aulas, divisão fina de artigos entre as 2 aulas de cada módulo, personagens fictícios (consistentes entre aulas e questões).

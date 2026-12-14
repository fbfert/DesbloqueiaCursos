# Curso Regulamentos da ANPD para Concursos — design (aprovado em 2026-12-14)

## Intenção
Quarto curso da categoria Concursos (id 16). Público: quem vai prestar concurso na área de proteção de dados,
com foco no concurso da própria ANPD (Especialista em Regulação de Proteção de Dados; banca Cebraspe; edital
previsto até 24/12/2026, segundo cursinhos — ainda não oficial). O curso trata **só dos regulamentos** da ANPD;
a LGPD em si é o curso 134, que funciona como pré-requisito.

## Decidido pelo usuário
- Começar já pelos regulamentos, sem esperar o edital.
- Padrão do curso 134: 30 h/a, 6 módulos × (3 aulas + 1 revisão), quiz final de 30 questões/tentativa em 3 blocos
  de 10, banco de 90, 3 tentativas, 70%, obrigatório; lei seca anotada por módulo (complementar).
- Rascunho, sem preço, professor Felipe Boeck Fert (id 7).
- Aprovou os 6 módulos abaixo e as revisões com itens certo/errado.

## Abordagens
1. **Clonar o pipeline do 134/136** (seed, briefing, gerador de lei seca, medições, revisores, monitor) — escolhida.
2. Esperar o edital (~10 dias) — descartada pelo usuário.
3. Curso só de quiz certo/errado (2 alternativas) — descartada: mudaria o sistema de quiz; o certo/errado entra
   nas revisões das aulas.

## Módulos
1. **A ANPD como agência reguladora** — Lei 15.352/2026 e LGPD arts. 55-A ss.; Portaria 16/2021 (processo de
   regulamentação); agenda regulatória (Res. 23/2024 alterada pela Res. 31/2025); Res. 5/2023 (avaliação de
   resultado regulatório); Enunciado CD/ANPD 1/2023.
2. **Fiscalização** — Res. 1/2021 (monitoramento, orientação, prevenção; ciclo de monitoramento); mapas de temas
   prioritários (Res. 10/2023 e Res. 30/2025).
3. **Processo administrativo sancionador** — Res. 1/2021 (instauração, instrução, decisão, recursos, prazos).
4. **Sanções e dosimetria** — Res. 4/2023 (cálculo da multa, agravantes e atenuantes, demais sanções).
5. **Obrigações dos agentes** — Res. 15/2024 (incidente), Res. 18/2024 (encarregado), Res. 2/2022 (pequeno porte,
   com as alterações da Res. 15/2024): uma aula cada.
6. **Transferência internacional** — Res. 19/2024 (regulamento e cláusulas-padrão, com a retificação de
   18/08/2025) e Res. 32/2026 (adequação da União Europeia).

Blocos do quiz: módulos 1–2, 3–4, 5–6.

## Restrições
- Fontes: texto oficial (DOU / página da ANPD / Planalto) convertido para um dispositivo por linha, sem texto
  revogado (`<strike>`, `<s>`, `line-through`), com retificações aplicadas e anotadas no cabeçalho.
  Texto normativo nunca digitado.
- O curso diz qual texto ensina: a revisão da Res. 1/2021 (consulta pública encerrada em 26/10/2026) e a da
  Res. 4/2023 ainda não são norma; mencionar só como "em revisão", sem antecipar conteúdo.
- Revisões de módulo: além das questões de múltipla escolha, itens certo/errado no estilo Cebraspe.
- Lições do 136: checagem automática "cada linha de caixa `.lei` pertence ao dispositivo citado"; questões só
  depois das aulas gravadas, lendo os exercícios exportados; revisor do quiz antes da importação; nenhum número
  derivado que a fonte não traz; exemplos do briefing como frase final, nunca com "…".
- Monitor vigia a página de regulamentações da ANPD e a Lei 15.352/2026 / LGPD.
- Agentes Sonnet com `model` explícito; estimativa 2,5–3M tokens com revisões.

## Fica com o construtor
Títulos das aulas, divisão fina de dispositivos entre as 3 aulas de cada módulo, personagens fictícios
(consistentes entre aulas e questões), escolha das linhas da lei seca.

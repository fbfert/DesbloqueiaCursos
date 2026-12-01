# Curso 131 — Prepare-se para o estágio | TDAH na Educação Infantil e nos Anos Iniciais

Data: 2026-11-30
Curso: 131 — slug `estagio-tdah-educacao-infantil-anos-iniciais`, **rascunho**
Modelo: curso 130 (TEA no estágio), o primeiro desta coleção
Scripts: `scripts/seed_curso_tdah_estagio.php`; gravador e importador do 130 com
`--slug=estagio-tdah-educacao-infantil-anos-iniciais`
Briefing: `resources/templates/tea/briefing-producao-tdah.md`

Segundo curso da coleção "Prepare-se para o estágio". Ementa, módulos, carga, casos e
critério de avaliação vieram prontos do responsável.

## O que foi construído

| | |
|---|---|
| Categoria / professora | 3 — Cursos Formativos / 46 — NORMA RODRIGUES DOS SANTOS |
| Carga | 60 h/a, EAD integralmente escrito e visual, sem vídeos |
| Módulos | 6 de conteúdo + avaliação final |
| Aulas (`tipo=html`) | **25**, publicadas, corpo de 24 a 26 KB (37–39 KB com CSS) |
| Quiz final (53, item 2099) | 30 por tentativa: 12 EI + 12 AI + 6 fundamentos, 70%, 3 tentativas |
| Banco | **90** (36 + 36 + 18), 7/22/7 e 4/10/4 por dificuldade |
| 3 tentativas | **90 distintas, zero repetição** (simulado com `QuizSorteioService`) |
| Turma | 81 · TDAHEST01-2026A, **planejada**, até 30/06/2027 |
| Preço | **não definido** (`valor = 0`) |

As aulas de aplicação desenvolvem os dois casos do responsável: o jogo de percurso
("quando é a minha vez?", item 2090) e a aluna do 3º ano cuja folha fica em branco
(item 2095). A lente que atravessa o curso são os momentos da atividade: receber a
instrução, esperar, organizar o material, iniciar, acompanhar a sequência, retomar e
concluir.

## As travas desta área

Ficam no briefing. As que mudam em relação ao TEA:

- **Nada clínico, e em especial nada sobre medicação.** "Tomou o remédio hoje?" é
  sempre erro.
- **Sem economia de fichas, pontos, prêmio, castigo, nome no quadro ou perda do
  recreio.** A devolutiva específica é apoio pedagógico e entra no curso; o prêmio por
  comportamento não entra.
- **Dificuldade não é má vontade, e nem tudo é TDAH.** A criança quieta que se perde é
  conteúdo recorrente.
- **O apoio promove autonomia.** Um bom apoio é algo que a criança consulta sozinha;
  o estagiário ditando ou sentado ao lado o tempo todo cria dependência.
- **Normas:** só a Lei 14.254/2021, sem número de artigo, e o Ministério da Saúde como
  referência conceitual genérica, sem título inventado.

A varredura automática não achou violação. Todas as ocorrências de termos vigiados são
o curso proibindo ou corrigindo a prática.

## Defeitos pegos, e corrigidos também no curso 130

1. **Viés de comprimento sem margem.** A correta era a alternativa mais longa em **50%**
   das questões, contra 25% do acaso. O 130 tinha o mesmo problema: 43 de 90. Os dois
   importadores aceitavam, porque só mediam diferenças acima de 15 caracteres, e aqui a
   correta passava do maior distrator por poucos caracteres, sistematicamente.
   O `importar_questoes_tea.php` agora tem teto de 40% de "a correta é a mais longa"
   por lote e **piso de 1**. O piso existe porque, ao corrigir, um agente passou para
   0 em 36, que é o viés inverso. Os distratores foram alongados com conteúdo
   plausível, sem tocar na correta. O banco do 130, sem nenhuma tentativa, foi retirado
   e reimportado.
2. **Jargão interno visível ao aluno.** As devolutivas das aulas 2082 a 2085 citavam
   "trava 5", "trava 6" etc., que são os números do briefing. Foram trocados pelo
   princípio escrito por extenso ("dificuldade não é má vontade"). A aula 2065, do
   curso 130, tinha uma ocorrência e também foi corrigida.

## Execução

Os 9 agentes rodaram em paralelo, todos no Sonnet: 6 de aulas e 3 de questões. Depois,
6 retomadas curtas corrigiram o comprimento nos dois cursos. Foram cerca de
**1,0 milhão de tokens** para a produção e 0,6 milhão para as correções (contexto
recarregado), em uns 8 minutos de relógio para a produção.

## Pendências

- **Preço**, datas da turma e status. A duração da hora-aula ainda está a definir.
- **Thumbnail.**
- **Revisão por profissional de educação inclusiva antes de divulgar**, com prioridade
  para os módulos 2 (observação × avaliação clínica) e 3 (devolutiva × recompensa).

## Adendo 2026-12-01 — figuras e capas (cursos 130 e 131)

- Backup anterior às mudanças: `/home/desbloqueiacursos/backups/cursos-130-131-20261201-1357/cursos-130-131.sql`
  (linhas de curso, turma, módulos, itens, aulas e quizzes dos dois cursos; restaurável por `mysql`).
- 100 figuras SVG inline (2 por aula, nas 50 aulas), desenhadas por 10 agentes Sonnet + piloto,
  seguindo `resources/templates/tea/guia-figuras.md`. Componente `.figura` em `tea-extensao.css`.
- Verificação: texto das aulas idêntico ao backup (comparação do corpo sem as `<figure>`), exceto a
  correção da aula 2096 ("primeira da fila" → "terceira da fila", contradizia o registro da mesma aula);
  nenhum `<script>`/`<image>`/`on*`/href externo; todas com `aria-label` e legenda; ids sem colisão;
  revisão visual das 100 em pranchas.
- Capas 1280×720 aplicadas como thumbnail dos dois cursos (WebP ~30 KB, via `OtimizadorImagem`).
- `gravar_aula_tea.php --exportar=` exporta o corpo atual do banco para edição.

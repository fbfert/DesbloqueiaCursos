# Curso 130 — Prepare-se para o estágio | Autismo na Educação Infantil e nos Anos Iniciais

Data: 2026-11-30
Curso: 130 — slug `estagio-autismo-educacao-infantil-anos-iniciais`, **rascunho**
Scripts: `scripts/seed_curso_tea_estagio.php`, `scripts/gravar_aula_tea.php`,
`scripts/importar_questoes_tea.php`
Templates e briefing: `resources/templates/tea/`

Curso de formação para licenciandos que vão iniciar o estágio na Educação Infantil
ou do 1º ao 5º ano. Ementa, módulos, carga e critério de avaliação vieram prontos do
responsável; a produção seguiu o padrão dos cursos 118 a 125.

## O que foi construído

| | |
|---|---|
| Categoria | 3 — Cursos Formativos |
| Professora | 46 — NORMA RODRIGUES DOS SANTOS (a mesma do curso 116) |
| Carga | 60 h/a (duração da hora-aula ainda a definir) |
| Módulos | 6 de conteúdo + avaliação final |
| Aulas (`tipo=html`) | **25**, publicadas, corpo de 21,5 a 26,5 KB (35–40 KB com CSS) |
| Quiz final (52, item 2073) | 30 por tentativa: 12 EI + 12 AI + 6 conceitos, 70%, 3 tentativas |
| Banco | **90** (36 + 36 + 18), 7/22/7 e 4/10/4 por dificuldade |
| 3 tentativas | **90 questões distintas, zero repetição** (simulado com `QuizSorteioService`) |
| Turma | 80 · TEAEST01-2026A, **planejada**, até 30/06/2027 |
| Preço | **não definido** (`valor = 0`), por isso o curso ficou em rascunho |

Aulas por módulo, proporcionais às horas-aula: 6 h/a → 3, 10 h/a → 4, 12 h/a → 5. A
última aula de cada módulo é a atividade de aplicação da ementa. Os dois casos-âncora
(roda musical e leitura em dupla) são as aulas 2064 e 2069.

## Exercícios com devolutiva: dentro da aula

Decisão do responsável: os exercícios ficam **dentro da aula**, com devolutiva comentada
em `<details class="devolutiva">`. Não têm nota, não exigem correção humana e funcionam
sem script dentro do iframe. O `gravar_aula_tea.php` reprova a aula que não tiver pelo
menos um exercício desse tipo, e também reprova qualquer `<script>` ou atributo `on*`.
São de 3 a 4 exercícios por aula.

A extensão de CSS `tea-extensao.css` acrescenta `.cena`, `.registro` (com as variantes
`vago` e `descritivo`), `.observado`/`.hipotese`, `.exercicio` e `.pergunta`, sem
alterar o design system compartilhado.

## As travas desta área

Estão em `resources/templates/tea/briefing-producao.md` e valem para aulas e questões:

1. o estagiário **não diagnostica nem rotula**;
2. **nada clínico**: sem terapia, medicação, recompensa ou punição, nem contenção;
3. **não inventar dado nem norma**: as únicas normas citadas são a LBI (arts. 27 e 28)
   e a Lei 12.764/2012;
4. linguagem "criança autista" e "necessidades de apoio", sem "portador", "leve/grave"
   ou "birra";
5. **nenhum gesto tem significado único**, e autorregulação não é algo a suprimir;
6. a criança é consultada e recebe escolhas, sem ser forçada nem excluída;
7. **o ajuste preserva o objetivo de aprendizagem**;
8. o estagiário propõe ao regente e não decide sozinho;
9. o cenário é a escola pública brasileira.

A varredura automática nas 25 aulas e nas 90 questões não encontrou violação. Todas as
ocorrências de termos vigiados ("recompensa", "contenção", "medicação", "birra") são o
próprio curso proibindo ou corrigindo a prática, por exemplo "Faz birra." numa tabela
de palavras que escondem interpretação.

## Dois defeitos pegos antes de ir para o aluno

**1. Explicação citando alternativa por letra.** As 36 questões de Anos Iniciais
explicavam os distratores por letra ("B transforma…, C exclui…"). Com
`embaralhar_alternativas` ligado, a letra que o aluno vê é outra. Em uma questão, as
letras nem batiam com a ordem gravada. As explicações foram reescritas citando cada
alternativa pelo conteúdo, e o `importar_questoes_tea.php` agora **reprova** explicação
que cite letra.

Nas aulas, as devolutivas podem citar letras, porque ali as opções não são embaralhadas.

**2. Repetição na 3ª tentativa.** Com banco igual a exatamente 3 vezes o sorteio e cota
20/60/20 por tentativa, as cotas arredondadas (3/7/2 em 12) não fecham com o banco
(7/22/7). O `QuizSorteioService` completa a faixa com questões já usadas antes de
recorrer a outra faixa, e a 3ª tentativa **repetia 6 questões**. O verificador
oficial não pega isso, porque simula uma única tentativa. A correção foi tirar a cota
por dificuldade dos 3 blocos (`distribuicao_dificuldade_json = NULL`): o sorteio passa
a usar o bloco inteiro, priorizando questões inéditas, e as 3 tentativas cobrem as 90.
O equilíbrio de dificuldade fica garantido no banco, não em cada tentativa.

**Lição para o próximo curso:** banco de exatamente 3 vezes o sorteio só funciona sem
cota por dificuldade, ou com o banco dimensionado para as cotas arredondadas. Simule
as 3 tentativas, não só uma.

## Execução

Os 9 agentes rodaram em paralelo, todos no Sonnet: 6 de aulas (um por módulo) e 3 de
questões (um por bloco). Somaram cerca de **1,0 milhão de tokens** de subagente,
já incluída a correção das explicações, em uns 8 minutos de relógio para a fila inteira.
Foi bem abaixo da estimativa de 3 milhões, porque as aulas são menores que as da OAB e
cada agente produziu um módulo inteiro, sem relançar contexto a cada aula. A coordenação, a conferência de gabaritos, a varredura, a
importação e a conferência visual foram feitas na conversa principal.

## Pendências

- **Preço** e liberação: o curso está em rascunho, com `valor = 0`, e a turma 80 está
  planejada. Antes de ativar, definir o preço, as datas da turma e mudar o status.
- **Duração da hora-aula**: a carga está gravada como 60, sem definir os minutos de
  cada hora-aula.
- **Thumbnail**: sem imagem.
- **Revisão por profissional da educação inclusiva antes de divulgar**, com prioridade
  para os módulos 2 (sobrecarga) e 6 (papel do estagiário).
- As aulas ficaram perto do piso de 22 KB do briefing, que é o padrão desta coleção e
  menor que o das aulas OAB/PND (45–70 KB). Se o responsável quiser mais densidade, dá
  para regravar com `gravar_aula_tea.php`.

## Adendo (mesmo dia): viés de comprimento e jargão, achados na produção do curso 131

- **A correta era a mais longa em 43 de 90 questões** (acaso: 25%), quase sempre por
  poucos caracteres, abaixo da margem de 15 que o importador media. Os distratores
  foram alongados com conteúdo plausível, sem tocar na correta. O banco, ainda sem
  tentativas, foi retirado e reimportado, e agora fica em **16 de 90**. Um dos lotes
  chegou a passar para 0 de 36, que é o viés inverso. Por isso o importador ganhou
  teto de 40% e piso de 1 por lote. As 3 tentativas continuam com 90 questões
  distintas.
- A aula 2065 citava a "trava do objetivo", jargão do briefing. O trecho foi trocado
  pelo princípio por extenso.
Ver `docs/2026-11-30-curso131-tdah-estagio.md`.

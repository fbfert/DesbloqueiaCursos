# Quizzes, simulados e avaliações

Este capítulo explica como criar quizzes de múltipla escolha, montar simulados com banco de questões e sorteio por blocos, acompanhar os resultados dos alunos e corrigir as respostas discursivas.

## Para que serve

O portal tem duas formas de avaliar o aluno dentro do curso:

- **Quiz**: questões de múltipla escolha com correção automática. Pode ser um exercício curto ou um **simulado** longo, com tempo de prova, banco de questões e sorteio por blocos. Um simulado pode ter também uma questão **discursiva**.
- **Avaliação textual**: uma pergunta que o aluno responde por escrito e que alguém da equipe corrige, com nota e feedback.

Os dois são conteúdos de um módulo e são criados na **Área interna do curso**, aba **Conteúdo**. Veja como criar módulos e conteúdos no capítulo "Área do curso, conteúdo e revisões".

## Quem tem acesso

Todas as telas deste capítulo exigem a permissão de gerenciar a área do curso, a mesma da [Área interna do curso](/admin/area-curso). Os professores corrigem as avaliações dos cursos atribuídos a eles pela área do professor.

## Quiz

### Como criar um quiz

1. Na [Área interna do curso](/admin/area-curso), abra o curso, vá à aba **Conteúdo**, entre no módulo e clique em **Novo conteúdo**.
2. Em **Tipo**, escolha **Quiz (múltipla escolha)**.
3. Preencha o **Título** e marque **Obrigatório**, se for o caso.
4. Em **Configurações do Quiz**, preencha os campos (veja a tabela abaixo).
5. Deixe o **Status** em **Rascunho** por enquanto e clique em **Salvar**.
6. Na edição do conteúdo aparecem os botões **Editar perguntas**, **Blocos de sorteio**, **Corrigir discursivas**, **Pré-visualizar** e **Ver resultados**. Clique em **Editar perguntas** e cadastre as questões.
7. Quando o quiz estiver completo e validado, volte à edição do conteúdo e mude o **Status** para **Publicado**.

O quiz nasce sem perguntas; elas são cadastradas depois de salvar.

### Configurações do quiz

| Campo | O que faz |
|---|---|
| Instruções | Texto exibido ao aluno antes de começar. |
| Máximo de tentativas | Quantas vezes o aluno pode fazer. Em branco, tentativas ilimitadas. |
| Percentual mínimo para aprovação (%) | De 0 a 100. |
| Exigir aprovação para concluir o item | Sem atingir o mínimo, o item não conta como concluído. |
| Exibir resultado após envio | Mostra percentual e acertos ao terminar. |
| Exibir gabarito após envio | Mostra qual era a alternativa correta. |
| Exibir comentários/explicações após envio | Mostra a explicação de cada pergunta. |
| Embaralhar ordem das perguntas | Cada tentativa vem numa ordem diferente. |
| Embaralhar alternativas de cada pergunta | As alternativas mudam de posição. |

O quiz é concluído automaticamente quando o aluno envia as respostas; não há como marcá-lo como concluído à mão.

### Como cadastrar perguntas

1. Na edição do quiz, clique em **Editar perguntas**. A tela **Perguntas do Quiz** se abre.
2. Vá até **Nova pergunta** (ou clique em **Adicionar pergunta**).
3. Escreva o **Enunciado**.
4. Em **Configurações da pergunta**, defina **Peso**, **Ordem** e se é **Pergunta obrigatória**.
5. Escreva a **Explicação / Comentário**, que o aluno vê depois do envio se a opção estiver ligada.
6. Em **Alternativas**, escreva o **Texto da alternativa** de cada opção e marque **Correta** em exatamente uma. Use **Adicionar alternativa** para incluir mais opções e **Remover** para tirar.
7. Clique em **Salvar pergunta**.

Cada pergunta precisa de **pelo menos duas alternativas** e de **exatamente uma correta**. Se não, o sistema recusa com "Cada pergunta deve ter pelo menos duas alternativas." ou "Cada pergunta deve ter exatamente uma alternativa correta."

### Como editar, reordenar e excluir perguntas

Em **Perguntas cadastradas**, cada pergunta tem os botões **Editar**, **Mover para cima** e **Mover para baixo**. Dentro da edição de uma pergunta fica o botão **Excluir pergunta**.

> **Atenção:** não é possível excluir uma pergunta que já tem respostas de alunos. Se ela estiver errada, corrija o texto ou, num simulado, mude a **Situação no banco** para **Inativa (fora do sorteio)**.

### Validação do quiz

O topo da tela de perguntas mostra a situação do quiz:

- **Quiz válido para aplicação aos alunos.**: tudo certo.
- **Quiz com pendências.**: falta pergunta ou alguma pergunta está incompleta. A tela lista o que corrigir.

A etiqueta **Validação** mostra **OK**, **Pendente** ou **Sem perguntas**. Corrija todas as pendências antes de publicar.

### Pré-visualizar

O botão **Pré-visualizar** mostra o quiz como o aluno verá, com as instruções, as perguntas e as alternativas. Nenhuma tentativa é criada, e o botão de envio fica desativado.

## Simulados e banco de questões

### O que é um simulado

Um simulado é um quiz com regras de prova: tempo limite, sorteio de questões a partir de um banco e, opcionalmente, uma questão discursiva. Cada aluno recebe um conjunto de questões sorteado, e o sorteio pode equilibrar fáceis, médias e difíceis.

### Como configurar um simulado

1. Crie um conteúdo do tipo **Quiz** e preencha as configurações comuns.
2. Na seção **Simulado (tempo e banco de questões)**, siga os passos 3 a 7.
3. Preencha **Duração da prova (minutos)**, por exemplo `330` para cinco horas e meia. Em branco, sem limite de tempo.
4. Em **Modo de seleção das questões**, escolha **Sortear por blocos (banco de questões)**.
5. Em **Ao esgotar o tempo**, escolha **Enviar automaticamente o que estiver salvo** ou **Encerrar a tentativa sem corrigir**.
6. Ajuste o **Limite de caracteres da discursiva**, se precisar: padrão de 50.000, mínimo de 100.
7. Deixe marcado **Evitar repetir questões entre as tentativas do mesmo aluno**.
8. Salve e clique em **Blocos de sorteio** para criar os blocos.
9. Clique em **Editar perguntas** (no simulado, a tela também é chamada **Banco de questões**) e cadastre as questões em cada bloco.
10. Confira se a tela de blocos não mostra erro de composição e só então publique.

> **Dica:** para um quiz curto comum, deixe a duração em branco e o modo em **Todas as perguntas cadastradas**. Nada do simulado entra em ação.

### Blocos de sorteio

Um bloco é uma parte da prova, como "Formação Geral" ou "Conhecimentos Específicos". Na tela **Blocos de sorteio**, use o formulário **Novo bloco**:

| Campo | O que faz |
|---|---|
| Código | Identificação curta, com letras maiúsculas, números, hífen ou sublinhado. Ex.: `FGD`, `PEDAGOGIA`, `DISCURSIVA`. |
| Título | Nome do bloco. Ex.: `Formação Geral Docente`. |
| Descrição | Opcional. |
| Tipo de questão | **Múltipla escolha** ou **Discursiva**. As questões do bloco precisam ser do mesmo tipo. |
| Quantidade a sortear | Quantas questões deste bloco entram em cada tentativa. |
| Ordem | Posição do bloco na prova. Em branco, é automática. |
| Status | **Ativo** ou **Inativo**. |
| Conta para o percentual de aprovação | Desmarque em blocos informativos, como o da discursiva. |
| Obrigatório para o envio da prova | O aluno precisa responder esse bloco para enviar a prova. |
| Distribuir o sorteio por dificuldade | Abre os campos **Fácil (%)**, **Média (%)** e **Difícil (%)**, que precisam somar 100%. |

Com 30 questões e distribuição 20/60/20, o sorteio traz 6 fáceis, 18 médias e 6 difíceis. O arredondamento é sempre o mesmo, nunca depende de sorte.

A tabela **Blocos cadastrados** mostra, para cada bloco, quanto ele sorteia, quantas questões há no banco e a distribuição. Os botões **Editar**, **Desativar** (ou **Ativar**) e **Excluir** ficam na coluna **Ações**.

Para excluir um bloco, o sistema pede uma justificativa de pelo menos 5 caracteres. Um bloco com questões vinculadas não pode ser excluído: mova ou exclua as questões antes.

### Composição do simulado

A tela de blocos confere se o banco tem questões suficientes para o que foi configurado:

- Em vermelho, **A composição atual impede publicar o simulado:** seguido da lista de problemas, como bloco sem questões suficientes numa faixa de dificuldade.
- Em amarelo, **Atenção:** com alertas que não impedem o uso.

Se o banco não comportar o sorteio, o aluno não consegue começar a prova e vê "Este quiz ainda não tem questões suficientes para iniciar uma tentativa."

A opção **Permitir publicar mesmo com banco insuficiente (exceção consciente)**, nas configurações do quiz, transforma o erro em alerta. Use só quando souber o que está fazendo, por exemplo numa prova de teste.

> **Dica:** tenha no banco bem mais questões do que o sorteio pede, em cada faixa de dificuldade, para que as tentativas não repitam questões. Num bloco que sorteia 30 em 20/60/20, um banco de 90 questões (18 fáceis, 54 médias e 18 difíceis) atende três tentativas sem repetição. Cadastre também mais de uma discursiva.

### Campos das questões no banco

Num simulado, cada pergunta tem, além do enunciado e das alternativas, o quadro **Banco de questões**:

- **Bloco**: a que parte da prova pertence. **Sem bloco (questão avulsa)** não entra no sorteio por blocos.
- **Tipo**: **Múltipla escolha** ou **Discursiva**.
- **Dificuldade**: **Fácil**, **Média** ou **Difícil**.
- **Tema / objeto de conhecimento**: assunto da questão, usado nos filtros.
- **Situação no banco**: **Ativa (entra no sorteio)** ou **Inativa (fora do sorteio)**.
- **Referência / fonte**: de onde veio a questão.
- **Nota máxima da discursiva** e **Rubrica / critérios de correção (não aparece para o aluno)**, só nas discursivas. A nota máxima precisa ser maior que zero.

Para achar questões num banco grande, use os filtros **Bloco**, **Dificuldade**, **Tema**, **Tipo**, **Situação** e **Buscar no enunciado**.

> **Importante:** o cadastro é feito uma questão por vez, nesta tela. Não há importação de planilha pelo admin; cargas grandes de questões são feitas pela equipe técnica.

### Como o sorteio funciona

- As questões são sorteadas **uma vez**, quando o aluno começa a tentativa. Se ele sair e voltar, recebe exatamente as mesmas questões.
- O sorteio prefere questões que o aluno ainda não viu. Se faltarem inéditas, completa com questões já usadas e registra o reaproveitamento.
- Uma prova já iniciada não muda se você alterar o banco depois.

### Como a prova funciona para o aluno

- O aluno vê uma questão por vez, com um índice agrupado por bloco, e pode pular, voltar e marcar questões para revisão.
- Cada resposta é salva automaticamente. Fechar a aba ou perder a conexão não apaga o que ele já respondeu.
- O tempo é controlado pelo servidor, não pelo relógio do computador do aluno.
- Antes de enviar, ele vê quais questões ficaram sem resposta e quais marcou para revisão.
- A discursiva em branco impede o envio manual. No envio automático por tempo, vai o que estiver salvo.

### Como a nota é calculada

- O percentual considera **apenas as questões objetivas sorteadas** dos blocos que contam para o percentual.
- A nota da discursiva é **informativa**: não muda o percentual, a aprovação nem a aptidão ao certificado.
- Vale a **melhor tentativa**. Uma tentativa pior depois de uma aprovação não tira a aprovação do aluno.

## Resultados

Clique em **Ver resultados** (ou **Resultados**) para abrir **Resultados do Quiz**.

A primeira tabela mostra um aluno por linha: **Aluno**, **E-mail**, **Tentativas**, **Melhor %**, **Último %**, **Situação** (**Aprovado** ou **Não aprovado**) e **Última em**.

Em **Tentativas em detalhe** aparece cada tentativa: situação, acertos nas objetivas, **Nota geral**, **Desempenho por bloco**, **Tempo**, situação da **Discursiva** (**Pendente** ou **Corrigida**) e **Sorteio**. A marca **Melhor tentativa** indica a que vale, **Encerrada por tempo** indica que o tempo acabou e **Com reaproveitamento** indica que o banco não tinha questões inéditas suficientes.

Use os filtros **Aluno ID**, **Status** (**Em andamento**, **Enviada**, **Corrigida** ou **Cancelada**) e **Aprovação** para encontrar uma tentativa.

### Redefinir o progresso de um aluno

O botão **Redefinir**, na linha do aluno, volta o quiz para "em andamento" no progresso dele. O histórico de tentativas é preservado.

> **Atenção:** redefinir **não** devolve tentativas. As tentativas já feitas continuam contando para o **Máximo de tentativas**. Para dar mais chances, aumente o máximo nas configurações do quiz.

## Correção das discursivas do simulado

1. Na edição do quiz, clique em **Corrigir discursivas**. O botão **Discursivas** da tela de perguntas mostra entre parênteses quantas estão pendentes.
2. A tela **Correção das discursivas** mostra quantas aguardam correção. Filtre a **Situação** por **Pendentes**, **Corrigidas** ou **Todas**.
3. Para cada resposta, leia o **Enunciado** e a **Resposta do aluno**.
4. Informe a **Nota**, de 0 até a nota máxima da questão (obrigatória).
5. Registre a **Rubrica / critério aplicado** e o **Feedback para o aluno**.
6. Clique em **Registrar correção**. Para alterar depois, use **Atualizar correção**; a tela mostra quando e por quem foi corrigida.

As alterações de correção ficam guardadas no histórico.

## Avaliação textual

### Como criar

Crie um conteúdo do tipo **Avaliação textual** e preencha **Enunciado**, **Orientações (opcional)**, **Nota máxima (opcional)**, **Nota mínima para aprovação (opcional)**, **Peso**, **Prazo (opcional)**, **Permitir reenvio** e **Reenvio livre até o prazo**. Os detalhes estão no capítulo "Área do curso, conteúdo e revisões".

O aluno responde por escrito e pode anexar imagens.

### Como corrigir

1. Abra [Avaliações textuais pendentes](/admin/area-curso/conteudo/avaliacoes/pendentes). A tabela mostra **Entrega**, **Curso**, **Turma**, **Aluno**, **Avaliação**, **Tentativa**, **Enviado em** e **Status**.
2. Clique em **Corrigir** na entrega.
3. Leia o enunciado, as orientações, a **Resposta** e as **Imagens anexadas**. Clique numa imagem para vê-la em tamanho real.
4. Informe a **Nota**.
5. Escolha o **Status** (veja a tabela abaixo).
6. Escreva o **Feedback** para o aluno.
7. Clique em **Salvar correção**.

| Status | Quando usar |
|---|---|
| Automático | O sistema decide: com nota mínima configurada, fica **Aprovada** se a nota alcançar o mínimo e **Reprovada** se não alcançar; sem nota mínima, fica **Corrigida**. |
| Corrigida | Correção registrada, sem aprovação ou reprovação. |
| Aprovada | O aluno atingiu o esperado. |
| Reprovada | O aluno não atingiu o esperado. |
| Devolvida | A resposta volta para o aluno refazer. Pode ser salva sem nota. |

A nota não pode ser negativa nem maior que a nota máxima. Se a avaliação tiver nota máxima, a nota é obrigatória, exceto ao devolver.

Com **Corrigida** ou **Aprovada**, o conteúdo fica concluído para o aluno. Com **Reprovada**, fica como reprovado.

### Como liberar um novo prazo

Se o prazo venceu e você quer deixar o aluno reenviar, na mesma tela de correção preencha **Novo prazo para reenvio** e clique em **Liberar novo prazo**.

### Notas e exportação

Na aba **Avaliações / Notas** da área do curso você vê todas as notas das avaliações textuais: aluno, módulo, avaliação, status, tentativa, nota, nota máxima e mínima, peso, **Média aluno** (média ponderada pelos pesos), feedback e datas de envio e correção. Filtre por **Aluno ID**, **Status**, **Módulo ID** e **Avaliação ID** e clique em **Aplicar filtros**. O link **Exportar CSV do conteúdo** baixa a planilha com os filtros aplicados.

A aba **Relatórios** também traz **Exportar conteúdo textual CSV**.

## Regras e cuidados

- Teste todo quiz e todo simulado em **Pré-visualizar** antes de publicar.
- Evite mudar a resposta correta de uma pergunta que já teve tentativas. Se precisar mudar, avise a coordenação e confira os resultados afetados.
- Para tirar uma questão errada do sorteio, marque-a como **Inativa (fora do sorteio)** em vez de tentar excluí-la.
- A aprovação no quiz e a nota da avaliação textual entram no cálculo de aptidão ao certificado conforme os **Critérios de conclusão** do curso. O certificado em si é emitido em **Certificados > Emissão**.

## Problemas comuns

| Situação | O que fazer |
|---|---|
| "Cada pergunta deve ter exatamente uma alternativa correta." | Marque **Correta** em uma, e só uma, alternativa. |
| "Não é possível excluir uma pergunta que já tem respostas de alunos." | Corrija o texto ou inative a questão no banco. |
| "O tipo da questão não corresponde ao tipo do bloco…" | Ponha a questão num bloco do mesmo tipo (múltipla escolha ou discursiva). |
| O aluno não consegue começar o simulado | Veja a tela **Blocos de sorteio**: o banco provavelmente não tem questões suficientes. |
| "Você atingiu o número máximo de tentativas para este quiz." | Aumente o **Máximo de tentativas** se quiser liberar mais uma. Redefinir o progresso não devolve tentativas. |
| "Informe a nota da correção." | A avaliação tem nota máxima; preencha a nota ou use o status **Devolvida**. |
| "A nota não pode ser maior que a nota máxima." | Confira a nota máxima definida na avaliação. |

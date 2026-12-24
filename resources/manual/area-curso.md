# Área do curso, conteúdo e revisões

Este capítulo mostra como montar o que o aluno estuda dentro do curso (módulos e conteúdos), como usar o editor de texto, como tratar os apontamentos dos revisores e como usar a área acadêmica.

## Para que servem estas telas

O cadastro do curso (em **Cursos**) cuida da página de venda. O que o aluno acessa depois de matriculado é montado na **Área interna do curso**: módulos, textos, arquivos, vídeos, links, avaliações e quizzes.

As telas ficam no grupo **Cursos** do menu lateral:

- [Área interna do curso](/admin/area-curso): conteúdo, turmas, notas, relatórios e critérios de conclusão de cada curso.
- [Revisões](/admin/revisoes): fila dos apontamentos feitos pelos revisores de conteúdo.
- [Área acadêmica](/admin/academico): presença, avaliações, notas manuais e aptidão por curso ou turma.

## Quem tem acesso

- **Área interna do curso**: exige a permissão de gerenciar a área do curso. Na configuração padrão, só o superadministrador a tem.
- **Revisões**: exige a permissão de gerenciar conteúdo. O perfil Revisor não tem acesso a esta tela; ele só registra apontamentos, na área própria dele.
- **Área acadêmica**: ver exige a permissão de visualizar a área acadêmica; salvar exige a de gerenciá-la.

Os professores montam o conteúdo dos cursos atribuídos a eles pela área do professor, com as mesmas regras descritas aqui.

## Área interna do curso

### Como escolher o curso

1. Abra [Área interna do curso](/admin/area-curso).
2. Use os filtros **Busca**, **Categoria**, **Status**, **Tipo** e **Modalidade** e clique em **Filtrar**, se precisar.
3. Clique no nome do curso. A lista separa os cursos ativos, os em rascunho e os inativos.

O topo da área mostra o nome do curso, o número, o status, o tipo, a modalidade e a categoria. Para ir para outro curso, clique em **Trocar curso**.

### As abas do curso

| Aba | Para que serve |
|---|---|
| Visão geral | Resumo com turmas, módulos, aulas, materiais, atividades, alunos inscritos e certificados. |
| Turmas | Turmas do curso, com o botão **Nova turma**. |
| Conteúdo | Módulos e conteúdos que o aluno vê. É a aba principal. |
| Avaliações / Notas | Notas das avaliações textuais, com filtros e **Exportar CSV do conteúdo**. |
| Relatórios | Progresso por aluno, atividades, avaliações textuais, aptos para certificado e situações de atenção, com exportações em CSV. |
| Configurações | **Critérios de conclusão** do curso. |
| Aptos para certificado | Lista de quem cumpriu os critérios. |

As abas **Participantes**, **Presença** e **Certificados** ainda mostram o aviso "Esta área será implementada em etapa posterior." Para presença, use a **Área acadêmica**; para certificados, use **Certificados > Emissão**.

No celular, as abas ficam escondidas atrás do botão **Menu do curso**.

## Módulos

O conteúdo é organizado em **módulos** (por exemplo, "1. Introdução") e, dentro de cada módulo, em **conteúdos** (textos, vídeos, quizzes etc.).

### Como criar um módulo

1. Na aba **Conteúdo**, clique em **Novo módulo**.
2. Preencha o **Título** (obrigatório).
3. Escreva a **Descrição**, se quiser. O campo usa o editor de texto.
4. Escolha o **Status**.
5. Clique em **Salvar**.

### Status de módulos e conteúdos

| Status | Para o aluno |
|---|---|
| Publicado | Aparece e pode ser acessado. |
| Rascunho | Não aparece. Use enquanto prepara. |
| Oculto | Não aparece, mas continua na lista ativa do admin. |
| Arquivado | Sai da lista ativa e vai para a seção de arquivados. |

> **Dica:** monte o módulo inteiro em **Rascunho** e só mude para **Publicado** quando todos os conteúdos estiverem revisados.

### A lista de módulos

A aba **Conteúdo** mostra uma tabela com **Ordem**, **Módulo**, **Conteúdos**, **Status** e **Ações**. Os botões de ação são ícones; passe o mouse para ver o nome:

- **Ver conteúdos**: entra no módulo.
- **Editar módulo**.
- **Arquivar módulo**: pede confirmação.
- **Mover para cima** e **Mover para baixo**: mudam a ordem.

Os módulos arquivados ficam em **Módulos arquivados**, recolhido no fim da página.

## Conteúdos

### Como criar um conteúdo

1. Na aba **Conteúdo**, entre no módulo (clique no nome ou em **Ver conteúdos**).
2. Clique em **Novo conteúdo**.
3. Escolha o **Módulo** e o **Tipo** (veja a tabela abaixo).
4. Preencha o **Título** (obrigatório) e, se quiser, a **Descrição curta (opcional)**.
5. Marque **Obrigatório** se o aluno precisar concluir este conteúdo para terminar o curso.
6. Escolha o **Status**.
7. Preencha os campos do tipo escolhido, que aparecem logo abaixo.
8. Clique em **Salvar**.

Se o curso ainda não tiver módulos, a tela avisa "Você ainda não tem módulos cadastrados." e oferece o botão **Novo módulo**.

### Tipos de conteúdo

| Tipo | O que é | Campos próprios |
|---|---|---|
| Etiqueta | Bloco curto de orientação ou aviso. | **Conteúdo**, com o editor. |
| Texto | Página de leitura. | **Conteúdo**, com o editor. |
| Arquivo | Material para download. | **Arquivo** e **Permitir download**. |
| Link | Endereço externo. | **URL** e **Modo de abertura**: **Nova aba**, **Embed** (dentro da página) ou **Botão**. |
| Avaliação textual | Pergunta discursiva com nota e correção. | Veja a seção própria abaixo. |
| Vídeo | Vídeo a partir de um endereço. | **URL** e **Duração (segundos, opcional)**. |
| Quiz | Questões de múltipla escolha, com correção automática, ou simulado. | Veja o capítulo "Quizzes, simulados e avaliações". |
| HTML | Página própria em HTML, CSS e JavaScript. | **Código HTML** e **Pré-visualizar em nova aba**. |
| Vídeo incorporado | Código de incorporação de um provedor de vídeo. | **Código de incorporação (embed)** e **Pré-visualizar em nova aba**. |

### Arquivo

O arquivo pode ter até 10 MB, nos formatos pdf, jpg, jpeg, png, webp, doc, docx, odt, xls, xlsx, ods, ppt, pptx, odp, txt e csv. Na edição, a tela mostra "Arquivo atual: …"; enviar um arquivo novo substitui o anterior. Os arquivos ficam guardados fora da área pública do site, e o aluno só os acessa se estiver matriculado.

### HTML e vídeo incorporado

Nestes dois tipos você cola um código pronto. Ele é gravado **exatamente como está**, sem passar pelo editor, e é exibido ao aluno dentro de uma área isolada do restante da página. O vídeo incorporado é mostrado num player de proporção 16:9.

Use **Pré-visualizar em nova aba** para conferir o resultado antes de salvar.

> **Atenção:** cole nesses campos apenas código de fonte confiável, feito pela sua equipe ou copiado do provedor de vídeo (YouTube, Vimeo, Panda, Wistia etc.). Ao contrário do editor de texto, aqui o código não é filtrado.

### Avaliação textual

É uma pergunta que o aluno responde por escrito e que alguém da equipe corrige. Campos:

- **Enunciado** e **Orientações (opcional)**, com o editor.
- **Nota máxima (opcional)** e **Nota mínima para aprovação (opcional)**.
- **Peso**: usado na média do aluno. O padrão é `1.00`.
- **Prazo (opcional)**: data e hora limite de envio.
- **Permitir reenvio**: deixa o aluno mandar outra resposta.
- **Reenvio livre até o prazo**: o aluno pode reenviar sozinho enquanto o prazo não vence.

O aluno só conclui este conteúdo depois da correção. A correção é explicada no capítulo "Quizzes, simulados e avaliações".

### A lista de conteúdos do módulo

Dentro do módulo, **Conteúdos ativos** mostra **Ordem**, **Título**, **Tipo** (com a marca **Obrigatório** ou **Opcional**), **Status** e **Ações**:

- **Editar conteúdo**.
- **Duplicar conteúdo**: cria uma cópia no mesmo módulo; pede confirmação.
- **Arquivar conteúdo**: pede confirmação.
- **Mover para**: escolha outro módulo na lista e clique no ícone **Mover conteúdo**.
- **Mover para cima** e **Mover para baixo**.

Os conteúdos arquivados ficam em **Conteúdos arquivados**, recolhido abaixo da lista. Não é possível duplicar nem mover conteúdos arquivados.

Para trazer de volta um conteúdo arquivado, abra-o em **Editar conteúdo** e mude o **Status** para **Publicado**.

### Excluir definitivamente

Arquivar é a forma normal de tirar algo do ar. A exclusão definitiva existe só para limpar itens arquivados:

1. Abra **Módulos arquivados** ou **Conteúdos arquivados**.
2. Clique no ícone **Excluir definitivamente** da linha.
3. Preencha **Justificativa da lixeira**.
4. Confirme. A ação não pode ser desfeita.

> **Importante:** só o superadministrador pode excluir definitivamente, e só itens já arquivados. A exclusão é bloqueada quando o conteúdo (ou algum conteúdo do módulo) tem arquivo enviado, para não perder arquivos por engano.

## Editor de texto

Os campos **Conteúdo** de Etiqueta e Texto, o **Enunciado** e as **Orientações** da avaliação textual e a **Descrição** do módulo usam um editor de texto com estes botões:

- títulos e parágrafo;
- negrito e itálico;
- link;
- lista com marcadores e lista numerada;
- citação;
- tabela;
- desfazer e refazer.

Por segurança, ao salvar o sistema remove do texto tudo o que poderia executar código: scripts, iframes, formulários e links do tipo `javascript:`. O resto da formatação é mantido.

> **Dica:** ao colar texto do Word ou de um site, confira o resultado. Formatações que o editor não aceita são descartadas. Para um layout mais elaborado, use o tipo **HTML**.

> **Atenção:** o editor não tem botão de imagem. Para mostrar uma imagem ao aluno, use o tipo **Arquivo** ou monte um conteúdo **HTML**.

## Critérios de conclusão

Na aba **Configurações**, o quadro **Critérios de conclusão** define o que o aluno precisa cumprir para ser considerado apto:

- **Exigir conclusão de aulas** e **Percentual mínimo de progresso**.
- **Exigir atividades** e **Critério de atividades**: **Nenhuma exigência**, **Todas enviadas**, **Todas corrigidas** ou **Média mínima**, com a **Nota mínima nas atividades**.
- **Exigir presença** e **Percentual mínimo de presença**.
- **Exigir avaliação** e **Nota mínima de avaliação**.

> **Importante:** esses critérios só calculam quem está apto. Nenhum certificado é emitido automaticamente; a emissão é feita em **Certificados > Emissão**.

## Revisões

### Como funciona

Os revisores leem o conteúdo dos cursos e registram **apontamentos** sobre um módulo, um conteúdo, uma pergunta de quiz ou uma alternativa. Cada apontamento tem uma severidade:

| Severidade | Significado |
|---|---|
| Erro | Informação errada. Precisa ser corrigida. |
| Impreciso | Correto, mas mal formulado ou incompleto. |
| Dúvida | O revisor não tem certeza e pede confirmação. |
| Sugestão | Melhoria opcional. |

A [fila de revisões](/admin/revisoes) mostra os apontamentos de todos os cursos: os **Em aberto** primeiro e, entre eles, os mais graves no topo.

### Como filtrar a fila

Use **Curso**, **Severidade** e **Situação** (Em aberto, Aceito, Recusado ou Resolvido) e clique em **Filtrar**. A coluna **Curso e alvo** diz onde está o problema: o curso, o tipo do alvo e o título do conteúdo ou módulo, ou o começo do enunciado da pergunta. Se o alvo foi apagado depois, aparece "Alvo removido".

### Como fazer a triagem

1. Leia o apontamento.
2. Corrija o conteúdo na **Área interna do curso**, se for o caso.
3. Volte à fila e, na coluna **Triagem**, clique em um dos botões descritos abaixo.

| Botão | Quando usar |
|---|---|
| Aceitar | O apontamento procede. |
| Marcar como resolvido | A correção já foi feita. |
| Recusar | O apontamento não procede. Preencha antes a **Resposta ao revisor** explicando o motivo; ela é obrigatória para recusar. |

A **Resposta ao revisor** é opcional nos outros dois casos. A resposta aparece para o revisor na área dele. Um apontamento já triado não pode ser triado de novo; se outra pessoa tiver feito antes, a tela avisa "Este apontamento já foi triado."

> **Dica:** quando há erros em aberto, a edição e o detalhe do curso mostram o aviso "Há N erros apontados pela revisão aguardando triagem neste curso", com link direto para a fila já filtrada.

A fila mostra até 200 apontamentos por vez. Se houver mais, use os filtros.

## Área acadêmica

### Para que serve

A [Área acadêmica](/admin/academico) registra presença, avaliações e notas lançadas à mão, e calcula se cada participante está apto ao certificado.

### Como abrir um curso ou turma

1. Escolha o **Curso**.
2. Escolha a **Turma**, ou deixe **Curso inteiro**.
3. Clique em **Abrir contexto**.

### O que dá para fazer

- **Configuração**: **Exigir presença**, **Mín. presença**, **Mín. conclusão**, **Exigir avaliação**, **Nota mínima** e **Base do progresso** (**Aulas** ou **Módulos**).
- **Participantes**: tabela com **Progresso**, **Presença**, **Nota** e **Apto**. O botão **Recalcular** atualiza a aptidão de um participante.
- **Presenças**: escolha a **Inscrição**, a **Data** e o **Status** (**Presente**, **Ausente** ou **Justificada**), com **Observação** opcional.
- **Avaliações**: cadastro de avaliações com **Título**, **Descrição**, **Percentual mínimo**, **Nota mínima**, **Ordem**, **Visível** e **Obrigatória**.
- **Nota manual**: escolha a **Inscrição** e a **Avaliação** e informe **Nota**, **Percentual**, **Status** (**Corrigida**, **Aprovada** ou **Reprovada**) e **Observação**.

## Regras e cuidados

- Arquivar não apaga nada: o progresso e as respostas dos alunos continuam guardados.
- Mudar um conteúdo de **Publicado** para **Rascunho** ou **Oculto** tira-o da vista do aluno na hora.
- Marcar ou desmarcar **Obrigatório** muda o cálculo de progresso dos alunos.
- Toda exclusão definitiva exige justificativa e fica registrada na lixeira.

## Problemas comuns

| Situação | O que fazer |
|---|---|
| O aluno não vê um conteúdo | Confira se o conteúdo **e** o módulo estão **Publicado**. |
| "Este conteúdo possui arquivo enviado e a exclusão definitiva foi bloqueada…" | Deixe o conteúdo arquivado. A exclusão definitiva de itens com arquivo é bloqueada de propósito. |
| "Não é possível mover conteúdos arquivados ou para módulos arquivados." | Restaure o conteúdo ou o módulo de destino antes de mover. |
| O texto colado perdeu a formatação | O editor descarta o que não reconhece. Refaça a formatação pelos botões do editor. |
| O vídeo incorporado não aparece | Confira se você colou o código de incorporação completo (normalmente começa com `<iframe`) e use **Pré-visualizar em nova aba**. |
| "Explique por que o apontamento foi recusado." | Preencha **Resposta ao revisor** antes de clicar em **Recusar**. |

# Turmas e inscrições

Este capítulo explica como criar e manter turmas (as edições de um curso, com datas, vagas e local), acompanhar os inscritos, exportar listas, enviar e-mails para a turma e consultar todas as inscrições do portal.

## Para que servem estas telas

Um curso é o produto; a **turma** é uma edição dele, com período, local, vagas e professor. Um mesmo curso pode ter várias turmas ao longo do ano. A **inscrição** é o vínculo de um aluno com um curso e uma turma, criado a partir de um pedido.

As telas ficam no menu lateral:

- **Cursos > Turmas**: [Turmas](/admin/turmas), com o cadastro, os inscritos e os e-mails de cada turma.
- **Vendas > Inscrições**: [Inscrições](/admin/inscricoes), a lista geral de inscrições de todos os cursos.

## Quem tem acesso

- **Turmas**: ver a lista, o detalhe, os inscritos, as exportações e o histórico de e-mails exige a permissão de visualizar conteúdo. Criar, editar, abrir e encerrar turmas e enviar e-mails exige a permissão de gerenciar conteúdo.
- **Inscrições**: exige a permissão de visualizar pedidos.

## Turmas

### A lista de turmas

Em [Turmas](/admin/turmas), a tabela **Turmas cadastradas** mostra **Nome**, **Código**, **Curso**, **Professor**, **Modalidade**, **Início**, **Fim** e **Status**.

Sem filtro, a tela mostra as turmas **planejadas** e **abertas** na tabela principal. Logo abaixo ficam, recolhidas, as seções **Turmas encerradas** e **Turmas excluídas**; clique no título para abrir.

Na coluna **Ações** de cada turma você encontra:

- **Ver**: detalhe da turma e lista de alunos matriculados.
- **Ver Inscritos**: lista completa de inscritos, com filtros e exportação.
- **E-mail**: histórico de comunicados e envio de novo e-mail.
- **Editar**: abre o formulário da turma.
- **Abrir** ou **Encerrar**: muda o status sem abrir o formulário.

### Como filtrar a lista

| Filtro | O que faz |
|---|---|
| Busca | Procura pelo nome da turma ou do curso. |
| Curso | Mostra só as turmas de um curso. |
| Status | **Padrão da tela**, **Todas ativas** (planejadas, abertas e encerradas), **Planejadas**, **Abertas**, **Encerradas** ou **Excluídas**. |

Clique em **Filtrar** para aplicar ou em **Limpar filtros** para voltar ao padrão.

### Status da turma

| Status | Efeito |
|---|---|
| Planejada | A turma existe, mas ainda não recebe inscrições. |
| Aberta | Aceita inscrições pelo site. |
| Encerrada | Não aceita mais inscrições. Os alunos já matriculados continuam com acesso. |
| Excluída | Fora de uso. |

> **Importante:** quando o curso está com **Usar turmas/edições** marcado, o aluno só consegue se inscrever numa turma **Aberta**, e o curso também precisa estar **ativo**. Se nenhuma turma estiver aberta, ninguém consegue comprar.

### Como criar uma turma

1. Em [Turmas](/admin/turmas), clique em **Nova turma**.
2. Escolha o **Curso** (obrigatório).
3. Escolha o **Professor responsável**, ou deixe **Sem professor definido**.
4. Preencha **Nome** (obrigatório) e **Código** (obrigatório). O código é gravado em letras maiúsculas e não pode se repetir. O **Slug** é criado a partir do nome se ficar em branco.
5. Informe a **Data de início** e a **Data de fim**.
6. Em **Local da turma**, escreva onde acontecem as aulas, por exemplo `Lages/SC, Sala 101` ou `Online` (até 255 caracteres).
7. Informe as **Vagas**.
8. Escolha o **Status**. Para começar a vender, use **Aberta**; para preparar com antecedência, use **Planejada**.
9. Clique em **Salvar**, **Salvar e novo** ou **Salvar e sair**.

> **Dica:** você também pode criar a turma de dentro da **Área interna do curso**, na aba **Turmas**, pelo botão **Nova turma**. Nesse caso o curso já vem preenchido e travado, e o botão de salvar se chama **Salvar e voltar**, que leva você de volta para a área do curso.

> **Atenção:** a **Data de fim** não pode ser anterior à **Data de início**. O sistema recusa com a mensagem "Data fim não pode ser menor que a data início."

### Sobre as vagas

O campo **Vagas** registra a capacidade da turma e aparece no detalhe e no catálogo. Acompanhe o número de matriculados no detalhe da turma (campo **Alunos matriculados**) e encerre a turma quando lotar.

### Como editar uma turma

1. Na lista, clique em **Editar**.
2. Altere os campos e salve.

Mudanças de data e de local passam a valer para os alunos na hora.

### Como duplicar uma turma

Para abrir uma nova edição com os mesmos dados de uma turma anterior:

1. Abra a turma em **Editar**.
2. Ajuste as datas, o local e as vagas da nova edição.
3. Clique em **Salvar como cópia**.

A cópia é criada com o nome "Cópia de …", um código e um slug novos e o status **Planejada**. Revise o nome e o código antes de abrir a turma. A cópia não leva os inscritos.

### Como abrir ou encerrar uma turma

- Para **abrir**, clique em **Abrir** na lista ou no detalhe da turma. O status passa a **Aberta**.
- Para **encerrar**, clique em **Encerrar**. O sistema pede o motivo do encerramento; ele é obrigatório e fica registrado no histórico.

Para voltar uma turma para **Planejada**, use o formulário de edição.

### O detalhe da turma

Clique em **Ver** para abrir o resumo: código, curso, professor responsável, categoria, modalidade, datas, vagas, número de alunos matriculados e status.

Mais abaixo, **Alunos matriculados** lista as matrículas da turma com **Nome**, **E-mail** e **WhatsApp**. Em cada aluno há atalhos para **Ver matrícula** (abre a inscrição em Inscrições), **Ver aluno** (cadastro do usuário) e **Certificado**, quando já foi emitido.

### Excluir turmas

A tela de turmas não tem botão de exclusão. Para tirar uma turma de circulação, use **Encerrar** ou mude o status para **Excluída** na edição.

> **Atenção:** o sistema não exclui turmas com inscrições vinculadas. Uma turma com alunos deve ser encerrada, nunca apagada, para preservar o histórico de matrícula, notas e certificados.

## Inscritos da turma

### Como consultar os inscritos

1. Na lista de turmas, clique em **Ver Inscritos**.
2. O topo mostra o nome e o código da turma, o curso e o total de inscritos.
3. Logo abaixo aparece um resumo por situação, por exemplo "Ativa: 12 · Concluída: 3".

A tabela mostra **Aluno**, **E-mail**, **WhatsApp**, **Status**, **Progresso**, **Presença**, **Nota**, **Certificado** (mostra "Apto" quando o aluno cumpriu os critérios) e **Inscrito em**.

### Como filtrar e ordenar

- **Busca**: nome, e-mail ou telefone.
- **Status**: situação da inscrição (veja a tabela de status mais abaixo).
- **Por página**: 20, 50 ou 100 linhas.

Clique em **Filtrar** para aplicar. Para ordenar, clique no título das colunas **Aluno**, **E-mail**, **Status**, **Progresso**, **Nota** ou **Inscrito em**; um segundo clique inverte a ordem.

### Como exportar a lista

Use os botões no topo da tela:

- **Exportar CSV**: planilha para abrir no Excel ou no Google Planilhas. As colunas são separadas por ponto e vírgula.
- **Exportar PDF**: lista pronta para imprimir, por exemplo como lista de presença.

A exportação leva **os filtros e a ordenação que estão na tela**, sem paginação: se você filtrou por status **Ativa**, só os ativos saem no arquivo, mas todos eles, não só os da página atual. Os botões só aparecem quando há pelo menos um inscrito.

O CSV traz as colunas Aluno, E-mail, Telefone, Status, Progresso (%), Presença (%), Nota final, Apto ao certificado, Concluída em e Inscrito em.

> **Atenção:** os arquivos exportados têm dados pessoais dos alunos. Guarde-os em local seguro e não envie para fora da equipe.

## E-mails para a turma

### Como enviar um comunicado

1. Na lista de turmas, clique em **E-mail** e depois em **Enviar novo e-mail**. Você também chega aqui pelo botão **Enviar e-mail** na tela de inscritos.
2. Escreva o **Assunto**.
3. Escreva o texto em **Conteúdo do e-mail**, usando o editor.
4. Se quiser personalizar, use os campos automáticos (veja a tabela abaixo). Eles funcionam no assunto e no corpo.
5. Abra **Destinatários** para conferir quem vai receber.
6. Clique em **Enviar para N aluno(s)**.

| Campo | Vira |
|---|---|
| `{usuario.nome}` | Nome do aluno |
| `{usuario.email}` | E-mail do aluno |
| `{turma.nome}` | Nome da turma |
| `{turma.codigo}` | Código da turma |
| `{turma.data_inicio}` | Início da turma |
| `{turma.data_fim}` | Fim da turma |
| `{curso.nome}` | Nome do curso |
| `{sistema.nome}` | Nome do portal |

Exemplo de assunto: `Aviso sobre a aula de {turma.nome}`.

### Quem recebe

Recebem o e-mail os alunos **matriculados** na turma, ou seja, com inscrição nas situações Ativa, Em andamento, Concluída, Concluída sem certificado ou Certificado emitido. Inscrições pendentes, com pendência, canceladas ou reprovadas ficam de fora. E-mails inválidos ou repetidos são descartados, então cada pessoa recebe uma vez só.

Se a turma não tiver nenhum aluno com e-mail válido, a tela avisa "Esta turma não tem alunos matriculados com e-mail válido, então não há para quem enviar."

### Acompanhar o envio

Depois de clicar em enviar, você vai para a tela do comunicado. Uma barra de **Progresso do envio** mostra quantos e-mails já saíram.

> **Importante:** mantenha essa página aberta até o envio terminar. Os e-mails saem em lotes, a partir dessa tela. Se você fechar a página no meio, os que faltam ficam pendentes; basta abrir o comunicado de novo (botão **Ver** no histórico) para o envio continuar.

Ao final aparece "Envio concluído: X enviado(s), Y falha(s), de Z destinatário(s)". A tabela **Destinatários** mostra a situação de cada aluno, a hora do envio e o erro, quando houver. Em **Conteúdo enviado** você confere o texto que saiu.

E-mails que falharam podem ser reenviados pela [fila de e-mails](/admin/emails/fila).

### Histórico de comunicados

A tela **E-mails da turma** lista todos os comunicados já enviados, com **Assunto**, **Enviado em**, **Por**, **Destinatários**, **Enviados**, **Falhas** e **Pendentes**. Clique em **Ver** para abrir um comunicado.

## Inscrições

### Para que serve

[Inscrições](/admin/inscricoes) é a lista geral de todas as inscrições do portal, de todos os cursos e turmas. Use para localizar a matrícula de um aluno, conferir a situação do pagamento ou levantar quantos alunos há em cada curso.

### O que a tabela mostra

| Coluna | Conteúdo |
|---|---|
| Pedido | Código do pedido que gerou a inscrição. |
| Pagador | Nome, e-mail e telefone de quem pagou. |
| Participante | Nome e CPF de quem vai fazer o curso. Pode ser outra pessoa que não o pagador. |
| Curso | Curso da inscrição. |
| Turma | Turma da inscrição. |
| Status | Situação da inscrição. |
| Status do pedido | Situação do pagamento. |
| Data | Quando a inscrição foi criada. |

Na coluna **Ações**, o botão **Ver Pedido** abre o pedido completo, onde ficam o pagamento e os comprovantes.

### Como filtrar

- **Busca**: pedido, pagador, participante, CPF, curso ou turma.
- **Status da inscrição** e **Status do pedido**.
- **Curso** e **Turma**.
- **Por página**: quantidade de linhas por página.

Clique em **Filtrar** ou em **Limpar filtros**. Clique no título das colunas para ordenar.

### Situações da inscrição

| Status | Significado |
|---|---|
| Pendente | Pedido criado, aguardando pagamento ou aprovação. |
| Com pendência | Há algo a resolver antes de liberar o acesso. |
| Ativa | Matrícula liberada. |
| Em andamento | O aluno já começou o curso. |
| Concluída | O aluno terminou o curso. |
| Concluída sem certificado | Terminou, mas não cumpriu os critérios do certificado. |
| Certificado emitido | Terminou e o certificado já foi emitido. |
| Cancelada | Inscrição cancelada. |
| Reprovada | Não atingiu os critérios de aprovação. |

### Situações do pedido

Pendente, Aguardando comprovante, Aguardando reenvio, Aprovado, Pago, Cancelado e Reprovado. Pedidos pagos por PIX ficam em **Aguardando comprovante** até o pagador anexar o comprovante, e só são aprovados manualmente, em **Vendas > Comprovantes PIX**.

## Regras e cuidados

- Encerrar uma turma exige motivo, e a mudança fica no histórico de auditoria.
- Alunos já matriculados não perdem o acesso quando a turma é encerrada.
- Para corrigir dados de pagamento ou a situação de uma inscrição, abra o pedido pelo botão **Ver Pedido**.
- E-mails em massa saem em lotes pela tela do comunicado; não há envio automático em segundo plano.

## Problemas comuns

| Situação | O que fazer |
|---|---|
| "Já existe uma turma com este código." | Use outro código. Cada turma precisa de um código único. |
| "Já existe uma turma com este slug." | Mude o slug ou deixe em branco. |
| O aluno não encontra a turma no site | Confira se a turma está **Aberta** e se o curso está **ativo**. |
| O botão **Exportar CSV** não aparece | A turma (ou o filtro aplicado) não tem nenhum inscrito. |
| O envio de e-mail parou no meio | Abra o comunicado em **E-mails da turma > Ver** e deixe a página aberta até terminar. |
| Um aluno não recebeu o comunicado | Confira em **Destinatários** se o envio dele falhou e se a inscrição dele estava numa situação de matriculado. |

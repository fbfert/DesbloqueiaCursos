# Cursos, catálogo e categorias

Este capítulo mostra como cadastrar e manter cursos e eventos, definir preço, promoção e destaque, organizar as categorias e consultar o catálogo geral.

## Para que servem estas telas

Tudo o que o portal vende começa aqui. Um **curso ou evento** é o produto: nome, descrição, preço, categoria, professores e status de publicação. As datas, vagas e local ficam nas **turmas** (veja o capítulo de turmas), porque um mesmo curso pode ter várias edições.

As três telas ficam no grupo **Cursos** do menu lateral:

- [Catálogo](/admin/catalogo): visão geral, só de consulta, de categorias, cursos, turmas e destaques.
- [Categorias](/admin/categorias): cadastro das categorias que agrupam os cursos.
- [Cursos](/admin/cursos): cadastro e manutenção de cursos e eventos.

## Quem tem acesso

- Para **ver** as listas e os detalhes, o perfil precisa da permissão de visualizar conteúdo.
- Para **criar, editar, publicar, inativar e excluir**, o perfil precisa da permissão de gerenciar conteúdo. Sem ela, os botões **Novo curso/evento**, **Editar**, **Ativar**, **Inativar** e **Publicar** não aparecem.

Se um item do menu não aparece para você, peça a quem administra os perfis em **Permissões** que libere o acesso.

## Cursos e eventos

### A lista de cursos

Em [Cursos](/admin/cursos) a tela **Cursos e eventos** mostra três blocos:

- **Cursos e eventos ativos**: os que estão publicados no site.
- **Cursos e eventos em rascunho**: os que ainda estão em preparação e não aparecem para o público.
- **Cursos e eventos inativos**: fica recolhido; clique no título para abrir. Reúne os status *inativo* e *arquivado*.

Cada linha mostra **Nome**, **Categoria**, **Professores responsáveis**, **Tipo**, **Modalidade**, **Valor** e **Status**. Quando o curso está em promoção válida, a coluna **Valor** mostra o preço promocional em destaque e, embaixo, o valor cheio ("De R$ …").

Acima das tabelas há um resumo com o total exibido e a contagem de ativos, rascunhos e inativos. A lista mostra 20 cursos por página; use **Anterior**, **Próxima** ou o número da página no rodapé.

### Como filtrar a lista

Preencha um ou mais campos e clique em **Filtrar**. Para voltar à lista completa, clique em **Limpar filtros**.

| Filtro | O que faz |
|---|---|
| Busca | Procura pelo nome, pelo slug, pelo ID do curso ou pelo nome da categoria. |
| Categoria | Mostra só os cursos de uma categoria. |
| Status | Ativo, Rascunho, Inativo ou Arquivado. |
| Tipo | Curso ou Evento. |
| Modalidade | Presencial, On-line ao vivo, Híbrido ou Sob demanda. |
| Em promoção | **Sim** mostra só os cursos com promoção valendo; **Não** mostra os demais. |
| Em destaque | **Sim** mostra só os cursos marcados como destaque; **Não** mostra os demais. |

Os filtros se combinam. Por exemplo: **Status** `Ativo` + **Em promoção** `Sim` lista exatamente os cursos que estão à venda com desconto agora.

> **Importante:** o filtro **Em promoção** só considera "em promoção" o curso que tem a opção **Em promoção** marcada **e** um valor promocional preenchido, menor que o valor cheio. Um curso com a caixa marcada, mas sem valor promocional válido, aparece em **Não**.

> **Dica:** use **Em destaque** `Sim` para conferir quais cursos estão nos cards de destaque da página inicial do site.

### Como cadastrar um curso ou evento

1. Em [Cursos](/admin/cursos), clique em **Novo curso/evento**.
2. Em **Identificação**, preencha **Nome** (obrigatório). O **Slug** é o trecho do endereço da página do curso; se ficar em branco, o sistema cria a partir do nome.
3. Escolha a **Categoria**, o **Tipo** (Curso ou Evento) e a **Modalidade**.
4. Em **Professores responsáveis**, selecione um ou mais professores. Para marcar mais de um, segure Ctrl (ou Cmd no Mac) enquanto clica.
5. Em **Imagem**, defina a thumbnail de uma destas formas: digite o endereço em **Thumbnail (URL ou caminho)**, escolha uma imagem já enviada em **Escolher thumbnail da pasta** ou envie um arquivo novo em **Enviar nova thumbnail**.
6. Em **Valores**, informe o **Valor**, o **Valor promocional (opcional)** e a **Carga horária**.
7. Preencha os textos da página pública: **Descrição curta**, **Descritivo do curso**, **Objetivos**, **Público e pré-requisitos**, **Ementa**, **Conteúdo programático** e **Metodologia, produto final e avaliação**. Só o nome é obrigatório; os demais campos são opcionais.
8. Em **Publicação**, defina **Ordem**, **Status** e as opções **Em promoção**, **Destaque** e **Usar turmas/edições**.
9. Clique em um dos botões de salvar (veja a tabela abaixo).

| Botão | O que acontece |
|---|---|
| Salvar | Grava e continua na mesma tela de edição. |
| Salvar e novo | Grava e abre um formulário em branco para o próximo curso. |
| Salvar e sair | Grava e volta para a lista de cursos. |
| Salvar como cópia | Só aparece na edição; cria um curso novo a partir deste (veja "Como duplicar"). |
| Cancelar | Volta para a lista sem gravar. |

> **Dica:** comece com **Status** `rascunho`. Assim você revisa tudo com calma e só publica quando estiver pronto.

### Campos com uma linha por item

Nos campos **Objetivos específicos**, **Pré-requisitos — itens** e **Produto final**, escreva um item por linha. Cada linha vira um item de lista na página pública do curso.

### Conteúdo programático

Em **Formato do conteúdo programático** você escolhe como montar esta parte:

- **Texto simples**: um texto corrido.
- **HTML controlado**: texto com marcação HTML simples. Scripts e iframes são removidos por segurança.
- **Ordenado por módulos**: aparecem os campos **Título do módulo** e **Itens do módulo (um por linha)**. Use **Adicionar módulo** para incluir outro e **Remover módulo** para tirar um.

> **Atenção:** o conteúdo programático é só o texto de apresentação na página de venda. As aulas, os materiais e os quizzes que o aluno acessa ficam na **Área interna do curso** (veja o capítulo "Área do curso, conteúdo e revisões").

### Thumbnail

A imagem enviada deve ser JPG, PNG, WEBP ou GIF, com no máximo 5 MB. Se você enviar um arquivo novo, ele substitui o que estiver nos outros dois campos de imagem.

### Como definir preço e promoção

1. Em **Valor**, informe o preço cheio.
2. Para dar desconto, preencha **Valor promocional (opcional)** com um valor **menor** que o valor cheio. Enquanto você digita, o formulário mostra uma prévia do tipo "De R$ 500,00 por R$ 400,00 — desconto de R$ 100,00 (20%)".
3. Salve. Quando o valor promocional é válido, a opção **Em promoção** é ligada automaticamente.

Para encerrar a promoção, apague o **Valor promocional** e desmarque **Em promoção**, depois salve.

O sistema recusa o cadastro nestes casos:

- valor promocional igual ou maior que o valor cheio ("O valor promocional deve ser menor que o valor normal.");
- valor promocional preenchido com valor cheio zerado ("Para usar valor promocional, o valor normal deve ser maior que zero.").

> **Importante:** cupom de desconto **não** vale para curso em promoção. Se o aluno tentar usar um cupom num curso com **Em promoção** marcado, o checkout recusa com a mensagem "Curso em promoção não aceita cupom." Essa trava olha a caixa **Em promoção**: se ela ficar marcada sem valor promocional, o curso continua sem desconto **e** sem aceitar cupom. Ao encerrar uma promoção, desmarque a caixa.

### Destaque

Marque **Destaque** para o curso aparecer nos cards de destaque da página inicial do site. A home mostra no máximo 6 cursos em destaque, e só os que estão com status **ativo**. Os destaques seguem o campo **Ordem** (números menores aparecem primeiro).

### Status do curso

| Status | Efeito |
|---|---|
| rascunho | Em preparação. Não aparece no site. |
| ativo | Publicado e à venda no site. |
| inativo | Fora do site, mas mantido no cadastro. |
| arquivado | Fora do site; use para cursos antigos que não voltam mais. |

Você pode mudar o status pelo formulário ou direto na lista:

- na lista de ativos, o botão **Inativar** tira o curso do ar;
- na lista de rascunhos, o botão **Publicar** coloca o curso no ar;
- na lista de inativos, o botão **Ativar** publica de novo.

### Usar turmas/edições

Marque **Usar turmas/edições** quando o curso for vendido por turma (com datas e vagas). Com a opção ligada, o aluno só consegue se inscrever escolhendo uma turma com status **Aberta**. Se o curso não tiver nenhuma turma aberta, ele não consegue comprar. Veja o capítulo de turmas.

### Como editar um curso

1. Na lista, clique em **Editar** na linha do curso.
2. Altere os campos e clique em **Salvar** ou **Salvar e sair**.

Se a revisão de conteúdo apontou erros neste curso que ainda não foram analisados, a tela mostra um aviso amarelo "Há N erros apontados pela revisão aguardando triagem neste curso", com o link **Ver na fila de revisões**.

### Como ver o detalhe de um curso

Clique em **Ver**. A tela mostra o slug, a categoria, o tipo, a modalidade, os professores, o valor, o valor promocional e o desconto (quando houver), o status, o total de turmas e de pessoas vinculadas, e todos os textos da página pública.

### Como duplicar um curso

1. Abra o curso em **Editar**.
2. Se quiser, ajuste os campos que devem mudar na cópia.
3. Clique em **Salvar como cópia**.

O sistema cria um curso novo com o nome "Cópia de …", um slug terminado em `-copia` e o status **rascunho**, e abre a edição da cópia. O curso original não muda. A cópia leva os dados do formulário; turmas e conteúdo da área interna **não** são copiados.

### Como excluir um curso

1. Na lista, clique em **Ver** no curso.
2. No fim da página, preencha **Justificativa para lixeira**.
3. Clique em **Excluir curso/evento**.
4. Na janela de confirmação, digite `EXCLUIR` e confirme.

O curso vai para a lixeira com a justificativa registrada e some das listas.

> **Atenção:** não é possível excluir um curso que tenha turmas vinculadas. A mensagem é "Não é seguro excluir curso/evento com turmas vinculadas." Nesse caso, prefira **Inativar** ou mudar o status para **arquivado**.

## Categorias

### Para que servem

As categorias agrupam os cursos no site e nos filtros do admin. Uma categoria pode ter uma **categoria pai**, o que permite montar subcategorias.

### A lista de categorias

Em [Categorias](/admin/categorias) você vê **Categoria**, **Slug**, **Ordem**, **Status** e **Total** (quantidade de cursos). Cada linha tem **Ver** e **Editar**.

### Como cadastrar uma categoria

1. Clique em **Nova categoria**.
2. Preencha **Nome** (obrigatório). O **Slug** é criado a partir do nome se ficar em branco.
3. Se for uma subcategoria, escolha a **Categoria pai**. Caso contrário, deixe **Sem categoria pai**.
4. Defina a **Ordem** e o **Status** (Ativo ou Inativo).
5. Escreva a **Descrição**, se quiser.
6. Para a imagem, informe o endereço em **Thumbnail da categoria** ou envie um arquivo em **Enviar nova thumbnail** (JPG, JPEG, PNG, WEBP ou GIF, até 5 MB). O arquivo enviado substitui o endereço digitado.
7. Clique em **Salvar**, **Salvar e novo** ou **Salvar e sair**.

O slug não pode se repetir entre categorias, e uma categoria não pode ser pai dela mesma.

### Como editar ou duplicar uma categoria

Clique em **Editar**, altere os campos e salve. Na edição também aparece **Salvar como cópia**, para criar uma categoria nova parecida.

### Como excluir uma categoria

1. Clique em **Ver** na categoria.
2. Preencha a justificativa.
3. Clique em **Excluir categoria** e digite `EXCLUIR` na confirmação.

A categoria vai para a lixeira com a justificativa registrada.

> **Atenção:** antes de excluir, mova os cursos da categoria para outra. A exclusão não confere se ainda há cursos vinculados, e esses cursos ficariam sem categoria visível.

## Catálogo

[Catálogo](/admin/catalogo) é uma tela **só de consulta**: não tem botões de edição. Ela reúne numa página só:

- **Categorias**: ID, nome, slug, ordem e quantidade de cursos.
- **Cursos e eventos**: ID, nome, slug, categoria, tipo, modalidade, valor (com o promocional, quando houver), quantidade de turmas e de pessoas, e status.
- **Turmas**: ID, nome, código, curso, início, fim, vagas e status.
- **Destaques**: lista própria de destaques, com curso, slug, ordem e status.

Use o catálogo para uma conferência rápida, por exemplo para achar o ID de um curso ou ver quantas turmas ele tem. Para alterar qualquer coisa, vá até a tela correspondente.

## Regras e cuidados

- Toda exclusão pede justificativa e vai para a lixeira. Nada é apagado sem registro.
- As alterações em cursos e categorias ficam registradas no histórico de auditoria, com quem alterou e quando.
- Os professores escolhidos em **Professores responsáveis** passam a ver o curso na área do professor. Se tirar um professor da lista, ele perde esse acesso.
- O slug faz parte do endereço público do curso. Mudar o slug de um curso já divulgado quebra os links antigos.

## Problemas comuns

| Situação | O que fazer |
|---|---|
| "Já existe um curso/evento com este slug." | Mude o slug ou deixe em branco para o sistema gerar outro. |
| O curso não aparece no site | Confira se o status é **ativo**. Se **Usar turmas/edições** estiver marcado, confira se há turma **Aberta**. |
| O preço promocional não aparece | O valor promocional precisa ser menor que o valor cheio e maior ou igual a zero. |
| O aluno não consegue usar cupom | O curso está com **Em promoção** marcado. Cupom não vale para curso em promoção. |
| O curso não entra nos destaques da home | Marque **Destaque** e deixe o status **ativo**. A home mostra no máximo 6. |
| "Thumbnail selecionada não encontrada na pasta de thumbnails." | Escolha outra imagem da lista ou envie o arquivo de novo. |
| "Não é seguro excluir curso/evento com turmas vinculadas." | Inative ou arquive o curso em vez de excluir. |

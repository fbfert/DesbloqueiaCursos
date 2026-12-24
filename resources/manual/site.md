# Site: páginas, módulos da home e menus

Este capítulo explica as três telas do grupo **Site**: as páginas institucionais (Quem somos, Termos de uso e outras), os módulos da home e os menus do site público.

## Para que serve

O grupo **Site** reúne o que o visitante lê e que não é curso. Na prática, a tela mais usada é **Páginas**, onde ficam os textos institucionais do portal. **Módulos da home** e **Menus** são cadastros de blocos e de links (veja o aviso sobre eles mais abaixo).

| Tela | Onde fica | Permissão para ver | Permissão para alterar |
|---|---|---|---|
| Páginas | Site > Páginas | ver conteúdo | gerenciar conteúdo |
| Módulos da home | Site > Módulos da home | ver módulos do frontend | gerenciar módulos do frontend |
| Menus | Site > Menus | ver menus do frontend | gerenciar menus do frontend |

## Páginas

Fica em **Site > Páginas** ([abrir](/admin/paginas)). A lista mostra **Título**, **Status** e **Ordem** de cada página, com as ações **Ver**, **Editar** e **Excluir**.

### As páginas institucionais do site

O site já tem endereços prontos para estas páginas. O texto de cada uma vem do cadastro de mesma **Rota** aqui no admin:

| Página no site | Rota do cadastro |
|---|---|
| Quem somos | `/quem-somos` |
| Como funciona a sala virtual | `/como-funciona-a-sala-virtual` |
| Termos de uso | `/termos-de-uso` |
| Política de privacidade | `/politica-de-privacidade` |
| Onde estamos | `/onde-estamos` |
| Remova-me | `/remova-me` |

Quando você edita e salva uma dessas páginas, o site passa a mostrar o texto novo na hora, já no visual do portal.

> **Importante:** o link de uma página institucional só aparece no rodapé do site quando ela está **Publicada**. Se você mudar uma delas para **Rascunho** ou **Inativa**, o link some do rodapé.

Você também pode criar páginas novas com qualquer rota livre, como `/parcerias`. Depois de publicada, ela abre no endereço do site seguido da rota.

### Como criar uma página

1. Clique em **Nova página**.
2. Preencha o **Título**.
3. Preencha o **Slug**, um identificador curto sem espaços e sem acentos, como `termos-de-uso`. Se deixar em branco, ele é gerado a partir do título.
4. Preencha a **Rota**, o endereço da página no site, começando por barra, como `/termos-de-uso`.
5. Se quiser, escreva um **Resumo**.
6. Escolha o **Status**: **Rascunho** (ainda não aparece), **Publicada** (aparece no site) ou **Inativa** (tirada do ar).
7. Informe a **Ordem**, usada para organizar a lista.
8. Escreva o texto em **Conteúdo HTML**.
9. Salve.

> **Atenção:** o campo **Conteúdo HTML** recebe o texto já formatado em HTML. Por segurança, scripts, formulários, vídeos incorporados de outros sites e outros elementos perigosos são removidos antes de a página ser exibida. Se algo que você colou não aparecer no site, provavelmente foi removido por esse filtro.

### Regras das rotas

- A rota não pode ser só `/`.
- A rota não pode usar endereços internos do sistema: `/admin`, `/login`, `/logout`, `/cadastro`, `/cursos`, `/inscricao` e `/checkout` (nem nada que comece por eles).
- Duas páginas não podem ter o mesmo slug nem a mesma rota.

### Como editar uma página

1. Na lista, clique em **Editar**.
2. Altere o que precisar e salve.

Use **Ver** para conferir os dados da página sem entrar no formulário.

### Como duplicar uma página

Na edição de uma página já salva, aparece o botão **Salvar como cópia**. Ele cria uma página nova com o mesmo conteúdo, **sempre em Rascunho** e com slug e rota ajustados para não repetir os da original. Revise o slug e a rota da cópia antes de publicá-la.

### Como excluir uma página

1. Na lista, clique em **Excluir**.
2. Informe a **justificativa**. Sem ela, a exclusão não acontece.
3. A página sai do site e aparece na seção **Lixeira de páginas**, no fim da tela, com a justificativa, quem excluiu e quando.

> **Dica:** se a ideia é tirar a página do ar por um tempo, use o status **Inativa** em vez de excluir. Assim você pode publicá-la de novo depois.

## Módulos da home

Fica em **Site > Módulos da home** ([abrir](/admin/frontend/modulos)). Um módulo é um bloco de conteúdo (título, subtítulo, texto e imagem) que pode ser mostrado em certas páginas do site.

> **Atenção:** os módulos foram feitos para os visuais antigos do site. O visual atual (o "caderno") monta a home sozinho, com os cursos em destaque, os mais vendidos e as categorias. Por isso, criar ou mudar um módulo aqui **não muda a home atual**. Para ajustar quantos cursos e categorias aparecem na capa, use [Ajustes > Globais > Frontend](/admin/configuracoes-globais/frontend).

### Campos do módulo

- **Nome administrativo**: nome para a equipe reconhecer o módulo.
- **Código**: identificador único do módulo.
- **Posição** e **Tipo**: onde e como o bloco é exibido (o tipo padrão é `bloco_texto`).
- **Título**, **Subtítulo** e **Conteúdo**: o texto do bloco.
- **Imagem do módulo** e **Texto alternativo da imagem**: imagem opcional e a descrição dela para leitores de tela. Há a opção **Remover imagem atual**.
- **Ordem**, **Observações administrativas** e **Ativo**.
- **Exibição**: regras que dizem em quais lugares o módulo entra ou não entra. Cada regra tem **Incluir** ou **Excluir**, o tipo (**Rota**, **page_key**, **Área** ou **Estado do usuário**), o valor e se está **Ativa** ou **Inativa**. Exemplos de valor: `/cursos/*`, `home`, `publica`, `guest`.

Para excluir um módulo, clique em **Lixeira** na lista e informe a justificativa. Ele aparece em **Lixeira de módulos**.

## Menus

Fica em **Site > Menus** ([abrir](/admin/frontend/menus)). Um menu é um conjunto de links, e cada link é um **item** do menu.

> **Atenção:** assim como os módulos, os menus cadastrados aqui são usados pelos visuais antigos. O topo e o rodapé do site atual têm links fixos (Cursos, Categorias, Validar certificado, Minha área e as páginas institucionais publicadas). Mudar um menu aqui **não muda o topo nem o rodapé do site atual**.

### Como cadastrar um menu

1. Clique em **Novo menu**.
2. Preencha **Nome administrativo**, **Código**, **Posição** e **Ordem**.
3. Se quiser, escreva **Observações administrativas** e configure as regras de **Exibição**, do mesmo jeito que nos módulos.
4. Marque **Ativo** e salve.

### Como cadastrar os itens de um menu

1. Na lista de menus, clique em **Itens** no menu desejado.
2. Clique em **Novo item** e preencha **Rótulo** (o texto do link), **URL** (o endereço), **Target** (`_self` abre na mesma aba; `_blank` abre em aba nova), **Rel** (opcional), **Ordem** e **Ativo**.
3. Na lista de itens, ajuste a ordem dos links e clique em **Salvar ordem**.

Para excluir um menu ou um item, use **Lixeira** e informe a justificativa. Os menus excluídos aparecem em **Lixeira de menus**.

## Problemas comuns

### Publiquei a página, mas ela não aparece no rodapé

Só as seis páginas institucionais da tabela acima aparecem no rodapé, e só quando a **Rota** do cadastro é exatamente a da tabela e o status é **Publicada**. Páginas novas, com outras rotas, abrem pelo endereço, mas não ganham link automático no rodapé.

### Erro "A rota informada conflita com uma rota interna do sistema"

Você usou uma rota reservada, como `/cursos` ou algo que começa por `/admin`. Escolha outro endereço.

### Erro "Já existe uma página com esta rota" (ou "com este slug")

Outra página já usa esse endereço ou esse slug. Pode ser uma página antiga em Rascunho ou Inativa: procure na lista e edite a existente, ou escolha outro valor.

### Colei um texto e a formatação ficou estranha

O campo espera HTML. Texto colado direto do Word ou de outro site pode trazer formatação que não é aceita. Prefira colar texto simples e marcar títulos e parágrafos com as tags de HTML.

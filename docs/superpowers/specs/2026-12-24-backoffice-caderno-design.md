# Backoffice no caderno (modelo Fichário): desenho

Data: 24/12/2026. Mudança OpenSpec prevista: `backoffice-caderno` (combinada em 15/10/2026, na
mudança `tema-caderno-unico`, como a etapa seguinte ao site).

## Intenção

O usuário pediu menus melhores e um visual "mais moderno e completo" para o admin. Entre duas
direções mostradas em esboço, escolheu **o caderno também no backoffice, modelo A, Fichário**,
"com imagens, ícones etc.", e aprovou os dois esboços das telas internas (lista com filtros e
formulário em seções): "tudo me agradou, pode fazer".

O porquê: trabalhar mais rápido no dia a dia, achar telas com menos cliques, e ter um backoffice
com a mesma identidade do site (hoje o admin tem cara de sistema antigo, e o professor ainda abre
na barra antiga do site V4).

Esboços aprovados (referência visual, não código):
`.superpowers/brainstorm/169-1798144214/content/direcao-caderno-v2.html` (modelo A) e
`fichario-telas.html` (lista e formulário). São ignorados pelo git; ficam na máquina local.

## Metas

1. **Menu com 11 áreas** no lugar dos cerca de 60 itens (o Manual vai para o topo), agrupado com rótulos escritos à mão
   (ensino, dinheiro, conversa, bastidores). Cada área tem as próprias telas em **divisórias**
   (abas no alto da folha) e, quando preciso, **subabas**. A área aberta se expande no menu.
2. **Visual Fichário** em todo o admin: menu claro com divisórias coloridas na borda e post-it de
   lembrete; conteúdo numa folha de papel com margem vermelha, furos e pauta só no cabeçalho;
   títulos em Instrument Serif, notas em Kalam, texto em Geist; ícones de traço próprios (SVG);
   fotos coladas para capas de curso; selos de status; post-it para alertas e dicas.
3. **Topo** com busca rápida (Ctrl+K), Manual, Assistente, sino de pendências e avatar.
4. **Componentes comuns refeitos na base** (tabela, filtros, campos, botões, cartões de número,
   selos, mensagens, paginação, abas) para que as 147 telas mudem sem reescrever cada uma.
5. **Formulário em seções** (blocos numerados, botões de escolha para opções curtas, post-it de
   dica, quadro lateral de resumo, barra de ações fixa no rodapé) disponível como componentes, e
   aplicado nos formulários mais usados.
6. **Professor e revisor** com a mesma base e o próprio menu. O professor sai da barra V4.

## Fora do escopo

- Regras de negócio, rotas, permissões, campos e validações: nada muda. Uma tela que hoje está
  oculta para um perfil continua oculta.
- Modo escuro.
- Reescrever o conteúdo de cada uma das 147 telas. Telas com layout muito próprio (área interna
  do curso, editor de quiz, modelos de certificado) herdam a base e só recebem ajuste onde quebrar.
- O site público e a área do aluno (já estão no caderno).

## Anti-metas (falhas mesmo que "funcione")

- Tabela ou número difícil de ler por causa de enfeite: pauta, rotação e textura nunca passam por
  cima de dado. Tabelas ficam retas e brancas.
- Menu que esconde tela: toda tela que existe hoje tem que ser alcançável pelo menu, pelas abas
  ou pela busca.
- Admin mais lento: nada de biblioteca nova; fontes já existem em `assets/caderno/fontes`.
- Página quebrada no meio do caminho: a troca do shell não pode deixar tela sem estilo.

## Restrições

- PHP sem framework, views em PHP puro, CSS e JS sem build. Assets novos na raiz `assets/`
  (é ela que o servidor publica em `/assets/`).
- PHP 8.2–8.4 (avisos viram 500). MySQL 5.7. Nenhuma migration é necessária.
- Texto em PT-BR com acentuação. Acessibilidade: contraste AA nos textos, foco visível, menu e
  abas navegáveis por teclado, `prefers-reduced-motion` respeitado.
- O smoke tem guarda de layout: admin, professor e revisor podem usar o layout V1
  (`resources/views/layout.php`); o site e o aluno não.

## Abordagens consideradas

| Abordagem | Troca |
|---|---|
| **Caderno no backoffice, modelo A, Fichário** (escolhida pelo usuário) | Mesma identidade do site; caderno nos detalhes, dados limpos. |
| Caderno modelo B, Capa e mesa | Identidade mais forte, mas folhas giradas e fita disputam atenção com tabelas. |
| Moderno e limpo, sem caderno | Leitura ótima, mas sem unidade com o site. Recomendação inicial, recusada pelo usuário. |

Como construir (escolha minha, o usuário deixou o "como" comigo):
**base nova por cima, não reescrita tela a tela.** Um registro único de navegação alimenta menu,
abas, migalhas e busca; um CSS novo (`backoffice-caderno.css`) carregado depois do `admin.css`
reestiliza as classes que as telas já usam (`admin-page`, `admin-table`, `status-card`,
`button-link`, `admin-form`, `admin-filters`, `badge`, `pill`…). As telas com estilo inline que
brigarem com a base são corrigidas pontualmente.

## Desenho

### Navegação: `App\Support\NavegacaoBackoffice`

Registro único (array PHP) por perfil: `admin`, `professor`, `revisor`. Cada **área** tem: chave,
rótulo, ícone, grupo (rótulo à mão), cor da divisória, href principal, e uma lista de
**divisórias**; cada divisória tem rótulo e uma lista de **telas** (rótulo, href, permissões,
prefixos de rota que a marcam como ativa). Funções:

- `menu($perfil, $usuarioId)`: áreas visíveis (sem nenhuma tela permitida, a área some).
- `localizar($perfil, $path)`: área, divisória e tela ativas, pelo prefixo mais longo
  (mesma regra de `ManualAdmin::capituloDaRota`). Gera migalhas.
- `indiceBusca($perfil, $usuarioId)`: telas permitidas + capítulos do manual, para o Ctrl+K.

Mapa do admin (aprovado pelo usuário):

| Área | Grupo | Divisórias e telas |
|---|---|---|
| Painel | — | Painel |
| Cursos | ensino | Cursos, Catálogo, Categorias, Área interna do curso, Revisões |
| Turmas e alunos | ensino | Turmas, Inscrições, Área acadêmica |
| Certificados | ensino | Emissão, Modelos |
| Vendas | dinheiro | Pedidos, Comprovantes PIX, Recuperação, Cupons, Presentes |
| Financeiro | dinheiro | Visão geral · Movimento (Lançamentos, Contas a pagar e a receber, Recorrentes, Conciliação, Importar vendas) · Repasses (Repasses, Rateios, Regras, Ajustes, Professores fiscais, Retenções e RPA) · Relatórios (Relatórios, Orçamento, Fechamento, Exportar para o contador) · Cadastros (Contas, Favorecidos, Plano de contas, Centros de custo, Taxas) |
| Comunicação | conversa | Avisos, E-mails, Modelos de e-mail |
| Norminha | conversa | Falas, Configurações, Inteligência artificial, Telemetria |
| Site | bastidores | Páginas, Módulos da home, Menus |
| Acessos | bastidores | Usuários, Permissões, Papéis |
| Ajustes | bastidores | Globais, Pagamento, Checkout rápido |

Manual sai do menu e fica no topo. As permissões de cada tela são as mesmas de hoje
(`permissions_any` do `_shell.php` atual) e devem conferir com o middleware da rota.

### Shell e assets

- `resources/views/backoffice/_shell.php`: estrutura comum (menu, topo, folha, divisórias,
  subabas, migalhas, painel do assistente, paleta Ctrl+K), parametrizada pelo perfil.
  `admin/_shell.php` e `revisor/_shell.php` passam a usá-lo; o professor ganha o seu pelo mesmo
  caminho, com o menu montado a partir das telas de `resources/views/professor/*`.
- `assets/css/backoffice-caderno.css` (tokens do caderno, fontes, shell, componentes).
- `assets/js/backoffice.js` (menu recolhível no celular, Ctrl+K, abas por teclado, lembrete).
- `resources/views/backoffice/icones.php`: sprite SVG de ícones de traço (desenhados no projeto,
  mesmo estilo do esboço: traço 1,8, pontas redondas).

### Componentes (classes novas + reestilo das existentes)

Folha (`.bo-folha`), divisórias (`.bo-abas`), subabas (`.bo-subabas`), cabeçalho com nota à mão
(`.bo-cab`, `.bo-nota`), barra de filtros em linha de caderno e etiquetas de filtro ativo,
tabela limpa com ícone por tipo e valores alinhados, selos de status, cartões de número,
post-it de alerta/dica, foto colada para capa de curso, seções de formulário numeradas, botões
de escolha (rádio estilizado, funciona sem JS), quadro lateral de resumo, barra de ações fixa,
paginação, estado vazio com ilustração.

### Formulário em seções

Os componentes servem a qualquer formulário. A aplicação completa (seções numeradas, botões de
escolha, post-it de dica, barra fixa) é feita nos formulários mais usados: lançamento financeiro,
conta a pagar/receber, curso, turma, cupom, usuário. O quadro "Antes de salvar" com o saldo antes
e depois só existe no lançamento financeiro (calculado no servidor com o saldo atual da conta e
atualizado no cliente ao digitar o valor).

### Busca rápida (Ctrl+K)

Abre uma folha com campo de busca; procura sem acento nas telas permitidas e nos capítulos do
manual (índice embutido na página, sem chamada ao servidor). Atalhos: texto que parece código de
pedido leva a `/admin/pedidos?busca=…`; "aluno …" leva à lista de usuários filtrada. Enter abre,
setas navegam, Esc fecha.

### Sino de pendências

Mostra o total de pendências urgentes do painel (`PainelAdminService::pendencias`) e a lista ao
clicar, reaproveitando o que o painel já calcula. Só no admin.

## Decididos pelo usuário

- Direção caderno, modelo A Fichário; com imagens e ícones.
- Lista com filtros e formulário em seções, como nos esboços.
- Mapa do menu com 12 entradas e divisórias por área.

## Chamadas minhas (para o usuário conferir)

- Professor e revisor entram nesta mudança, com a mesma base (estava previsto em outubro).
- Base nova por cima do `admin.css`, sem reescrever as 147 telas; ajuste pontual onde quebrar.
- "Antes de salvar" só no lançamento financeiro.
- Busca rápida sem servidor: telas, manual e dois atalhos (pedido e aluno).
- Sem modo escuro nesta mudança.

## Deixado para quem constrói

Escolha das cores das divisórias por área, desenho final de cada ícone, ilustrações de estado
vazio, ordem de migração dos formulários, e o tratamento de cada tela que quebrar com a base.

## Respostas à revisão do desenho (chamadas minhas)

A leitura de um revisor levantou seis pontos; nenhum precisava do usuário.

1. **Sino de pendências sem pesar nas telas.** O sino carrega depois da página, por uma rota
   JSON nova e leve (`GET /admin/pendencias/resumo`, só leitura). O resultado fica 5 minutos em
   cache na sessão. Conta só os itens de nível `urgente` de `PainelAdminService::pendencias`.
   "Rotas não mudam" vale para as telas e regras existentes; rotas novas de interface são
   permitidas.
2. **Doze ou onze.** O mapa aprovado tem 11 áreas; "12 entradas" contava o Manual, que foi para o
   topo. O mapa não muda.
3. **Virada de uma vez, sem chave.** O trabalho fica na branch até tudo estar pronto e
   conferido. Os três perfis viram juntos num único deploy. O shell antigo sai, e nenhum estado
   intermediário vai para produção. Para voltar atrás, basta reverter o merge.
4. **Professor e revisor.** O Manual e o Assistente continuam só no admin, porque os dois exigem
   permissões do admin. No professor e no revisor, o Ctrl+K busca só as telas deles. As views do
   professor passam a abrir no layout V1 com o shell do backoffice, e a barra V4 sai. As classes
   V4 de que essas telas dependem são reestilizadas ou trocadas tela a tela, porque são poucas
   (pastas `academico`, `area-curso`, `catalogo`, `dashboard` e `financeiro`).
5. **Telas fora do menu atual.** Pedidos excluídos, fila de e-mails, certificados retidos,
   subpáginas das configurações globais, os quatro relatórios financeiros, regras de conciliação,
   tabelas de retenção, resumo de cupons, e-mails da turma, avisos aos alunos e extrato do
   professor viram subabas da área a que já pertencem. Assim elas não dependem só da busca. As
   áreas do mapa aprovado continuam as mesmas. Quando a tela não tem `permissions_any`, a
   permissão vem do middleware da rota.
6. **Fotos coladas.** A imagem vem de `cursos_eventos.thumbnail`, o mesmo campo que o site usa.
   Sem imagem, aparece um quadro de papel com a inicial do curso, sem foto inventada. Nenhum dado
   novo é necessário.

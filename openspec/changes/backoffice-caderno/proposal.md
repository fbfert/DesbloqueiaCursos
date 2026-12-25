# Proposal

## Why

O admin tinha um menu lateral com cerca de 60 itens em 10 grupos (só o Financeiro, 23), sem busca,
num visual que não conversava com o site, já no tema caderno. Achar uma tela exigia rolar o menu, e
professor e revisor usavam visuais diferentes entre si (o professor abria com a barra do site
público). Em outubro, quando o caderno virou o visual único do site, ficou combinado redesenhar o
backoffice numa mudança própria. O responsável escolheu o modelo "Fichário" (desenho em
`docs/superpowers/specs/2026-12-24-backoffice-caderno-design.md`).

## What Changes

- **Menu em 11 áreas** (Painel, Cursos, Turmas e alunos, Certificados, Vendas, Financeiro,
  Comunicação, Norminha, Site, Acessos, Ajustes), filtradas pela permissão de cada tela. Cada área
  tem **divisórias** e **subabas** no alto da folha; o caminho até a tela aparece abaixo delas.
- **Registro único da navegação** (`App\Support\NavegacaoBackoffice`) para admin, revisor e
  professor: menu, marcação da tela atual, migalhas e índice da busca saem dele.
- **Busca rápida (Ctrl+K)** com as telas permitidas e os capítulos do manual; atalhos para pedido
  e aluno.
- **Sino de pendências urgentes** no topo (`GET /admin/pendencias/resumo`, cache de 5 minutos na
  sessão) e lembrete em post-it no pé do menu.
- **Visual caderno** no shell e nos componentes comuns (cabeçalho, tabelas, filtros, selos,
  botões, mensagens) por um CSS carregado depois do `admin.css`, sem reescrever as telas.
- **Formulários em seções** (lançamento financeiro com quadro "Antes de salvar", curso, turma,
  cupom e usuário), botões de escolha e barra de ações fixa em todos os formulários do admin.
- **Revisor e professor** no mesmo shell, cada um com o seu menu; o professor deixa a barra do
  site público. Manual, Assistente e sino continuam só no admin.

## Impact

- Novos: `app/Support/NavegacaoBackoffice.php`, `app/Support/FotoColada.php`,
  `app/Controllers/Admin/PendenciasController.php`, `resources/views/backoffice/{_shell,_icones,_form}.php`,
  `resources/views/professor/_shell.php`, `assets/css/backoffice-caderno.css`, `assets/js/backoffice.js`.
- Alterados: shells do admin e do revisor (viram adaptadores), `layout.php`, `PainelAdminService`
  (`resumoUrgente`), os cinco formulários e o partial `form-actions.php`, o manual.
- Correção junto: `/professor/catalogo` dava erro 500 (a view contava vínculos que o controller não
  passava).
- Sem migration, sem permissão nova e sem mudança de regra, rota existente, campo ou validação.

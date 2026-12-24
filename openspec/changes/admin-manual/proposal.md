# Proposal

## Why

O admin tem dezenas de telas (cursos, turmas, vendas, certificados, financeiro gerencial,
repasses, acessos, site, Norminha) e nenhum manual de uso. O conhecimento está espalhado em
documentos técnicos em `docs/` e na cabeça de quem montou cada tela. O responsável pediu um
manual completo do admin, que também vai servir de base para o assistente de IA responder
perguntas de uso (entrega 3 do plano).

## What Changes

- Nova página **Manual** dentro do admin (`/admin/manual`), com sumário, busca e um capítulo por
  área (`/admin/manual/{capitulo}`).
- Capítulos escritos em Markdown versionado em `resources/manual/*.md`, renderizados por um
  leitor de Markdown mínimo próprio, sem dependências.
- Botão **Manual** no topo de toda tela do admin, que abre o capítulo correspondente à tela.
- Item "Manual" no menu lateral do admin.
- Capítulos de áreas que o usuário não acessa continuam legíveis, com um aviso.

## Impact

- Novo: leitor de Markdown, registro de capítulos, controller e views do manual, 17 capítulos.
- Alterado: `resources/views/admin/_shell.php` (botão e item de menu), `routes/web.php`,
  smoke de rotas.
- Sem migration e sem mudança de permissão.

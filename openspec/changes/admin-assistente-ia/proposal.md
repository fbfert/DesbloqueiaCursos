# Proposal: assistente de IA no admin

## Why

Para saber como está o mês, quais contas vencem ou quanto um curso vendeu, o administrador hoje
precisa navegar por várias telas. Cadastrar uma despesa simples exige abrir o formulário e
escolher conta e categoria. O pedido foi um chat lateral em que ele possa perguntar e pedir
cadastros, como faria com uma pessoa.

## What Changes

- Botão **Assistente** fixo em todas as telas do admin, que abre um painel lateral com a conversa
  guardada por usuário.
- A IA (mesma chave e modelo da Norminha) só lê por ferramentas prontas, com as mesmas
  permissões das telas e lista branca de campos. Nunca recebe CPF, CNPJ, e-mail, telefone,
  endereço, dados bancários ou fiscais.
- Gravar (lançamento e baixa de conta) vira uma proposta em cartão; só o clique do próprio
  usuário em **Confirmar**, em até 30 minutos, grava pelo serviço real, com auditoria.
- Permissão nova `assistente.usar` (dada ao superadmin) e liga/desliga e teto mensal próprios em
  Norminha > Inteligência artificial.
- Capítulo novo no manual do admin.

## Impact

- Migration `sql/094_assistente_admin.sql` (3 tabelas, permissão, 2 configurações).
- Novos: `AssistenteAdminService`, `AssistenteAdminToolsService`, `Admin\AssistenteController`,
  `admin/_assistente.php`, `assets/css/admin-assistente.css`, `assets/js/admin-assistente.js`.
- Alterados: `admin/_shell.php`, `routes/web.php`, `CsrfMiddleware` (JSON nas rotas do
  assistente), tela de IA da Norminha, `ManualAdmin`.
- Custo por pergunta na conta da OpenAI, limitado pelo teto do assistente.

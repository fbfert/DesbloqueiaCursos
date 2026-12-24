# Tasks

## 1. Banco

- [x] 1.1 Migration 094: conversas, mensagens, propostas, permissão `assistente.usar` e configurações.

## 2. Serviços

- [x] 2.1 `AssistenteAdminToolsService`: ferramentas de leitura com RBAC, lista branca e máscara.
- [x] 2.2 Ferramentas de escrita que só criam propostas validadas.
- [x] 2.3 `AssistenteAdminService`: ciclo com a OpenAI, histórico, limites, teto e custo.
- [x] 2.4 Confirmar e cancelar proposta com trava, prazo, autor e auditoria.

## 3. Interface

- [x] 3.1 Rotas JSON e resposta JSON de CSRF nas rotas do assistente.
- [x] 3.2 Painel lateral no shell do admin, com cartão de confirmação.
- [x] 3.3 Seção "Assistente do admin" na tela de IA da Norminha.
- [x] 3.4 Capítulo do manual.

## 4. Verificação

- [x] 4.1 Teste unitário com OpenAI de mentira (permissões, máscara, propostas, ciclo, teto).
- [x] 4.2 Conferência no navegador com provedor simulado; smoke.

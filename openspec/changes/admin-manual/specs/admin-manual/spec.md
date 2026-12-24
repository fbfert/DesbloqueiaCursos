# Spec Delta

## ADDED Requirements

### Requirement: Manual do admin
Todo usuário com acesso ao admin SHALL poder ler o manual em `/admin/manual`, com sumário de
capítulos e busca. Usuário sem acesso ao admin MUST NOT ver o manual.

#### Scenario: Abrir o manual
- **WHEN** um administrador abre `/admin/manual`
- **THEN** vê a lista de capítulos com título e resumo e um campo de busca

#### Scenario: Aluno tenta abrir o manual
- **WHEN** um usuário sem acesso ao admin abre `/admin/manual`
- **THEN** é redirecionado como no painel do admin

#### Scenario: Capítulo inexistente
- **WHEN** alguém abre `/admin/manual/nao-existe`
- **THEN** volta ao índice do manual com aviso de capítulo não encontrado

### Requirement: Manual contextual
Toda tela do admin SHALL ter um botão "Manual" que abre o capítulo da área da tela.

#### Scenario: Botão na tela de lançamentos
- **WHEN** o administrador está em `/admin/financeiro/lancamentos`
- **THEN** o botão "Manual" aponta para o capítulo do financeiro gerencial

#### Scenario: Tela sem capítulo próprio
- **WHEN** a tela não pertence a nenhuma área do registro
- **THEN** o botão aponta para "Primeiros passos"

### Requirement: Aviso de área sem permissão
Um capítulo de área que o usuário não acessa SHALL ser exibido com aviso de que a conta não tem
acesso àquela área.

#### Scenario: Colaborador sem financeiro lê o capítulo do financeiro
- **WHEN** um usuário sem `financeiro.ver` abre o capítulo do financeiro gerencial
- **THEN** lê o capítulo com o aviso de que sua conta não acessa essa área

### Requirement: Markdown seguro
O leitor de Markdown MUST escapar todo HTML do texto e MUST aceitar só links internos, âncoras e
`https://`.

#### Scenario: Link javascript
- **WHEN** um capítulo tem `[x](javascript:alert(1))`
- **THEN** o texto aparece sem link

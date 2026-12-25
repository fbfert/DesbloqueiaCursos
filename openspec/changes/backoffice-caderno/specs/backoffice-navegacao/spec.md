# Spec Delta

## ADDED Requirements

### Requirement: Menu por permissão
O menu do backoffice SHALL mostrar só as áreas, divisórias e telas que o usuário pode abrir. Área
sem nenhuma tela permitida MUST NOT aparecer, e nenhum item do menu pode levar a uma tela que
responda "acesso negado" ao próprio usuário.

#### Scenario: Colaborador só de pedidos
- **GIVEN** um usuário só com `pedidos.ver`
- **WHEN** abre o admin
- **THEN** o menu mostra Painel, Turmas e alunos (só Inscrições) e Vendas, e mais nenhuma área

#### Scenario: Superadmin
- **WHEN** o superadmin abre o admin
- **THEN** o menu mostra as 11 áreas

### Requirement: Nenhuma tela perdida
Toda tela que era alcançável pelo menu antigo do admin SHALL continuar alcançável pelo menu, pelas
divisórias e subabas ou pela busca rápida, com a mesma exigência de permissão da rota.

#### Scenario: Conferência automática
- **WHEN** o teste de navegação percorre os links do menu antigo
- **THEN** cada destino existe no registro novo e a permissão da tela bate com o middleware da rota

### Requirement: Tela atual marcada
O backoffice SHALL marcar a área, a divisória e a tela atuais pelo prefixo de caminho mais longo,
inclusive em telas de detalhe que não estão no menu.

#### Scenario: Detalhe de pedido
- **WHEN** o usuário abre `/admin/pedidos/show?id=9`
- **THEN** ficam marcadas a área Vendas e a tela Pedidos

#### Scenario: Revisor com dois cursos
- **GIVEN** um revisor com os cursos 5 e 7
- **WHEN** abre `/revisor/curso?curso_id=7`
- **THEN** fica marcado o curso 7, não o primeiro da lista

### Requirement: Busca rápida
A busca rápida (Ctrl+K) SHALL listar só as telas permitidas ao usuário e, no admin, os capítulos
do manual a que ele tem acesso. Sem JavaScript, a busca MUST NOT aparecer.

#### Scenario: Revisor busca
- **WHEN** um revisor abre a busca
- **THEN** só aparecem telas de `/revisor`

### Requirement: Sino de pendências
O admin SHALL mostrar no topo a quantidade de pendências urgentes das áreas do usuário, com o
resultado guardado por 5 minutos na sessão. Revisor e professor MUST NOT ver o sino.

#### Scenario: Só urgentes
- **GIVEN** 2 comprovantes PIX, 3 contas vencidas e 6 pedidos pendentes
- **WHEN** o sino carrega
- **THEN** mostra 5 e lista PIX e contas vencidas, sem os pedidos pendentes

#### Scenario: Cache
- **WHEN** o sino é pedido duas vezes em menos de 5 minutos
- **THEN** as pendências são calculadas uma vez só

### Requirement: Formulários sem mudança de dados
Os formulários reorganizados em seções SHALL enviar exatamente os mesmos campos de antes.

#### Scenario: Campos iguais
- **WHEN** a tela de cadastro e a de edição são renderizadas antes e depois da mudança
- **THEN** o conjunto de nomes de campo enviados é o mesmo

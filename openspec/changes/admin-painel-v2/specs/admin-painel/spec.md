# Spec Delta

## ADDED Requirements

### Requirement: Pendências no painel
O painel do admin SHALL listar as pendências com quantidade maior que zero das áreas que o
usuário acessa, com as urgentes primeiro. Pendência de área sem permissão MUST NOT aparecer.

#### Scenario: Colaborador de vendas
- **GIVEN** um usuário só com `pedidos.ver` e contas a pagar vencidas no financeiro
- **WHEN** abre o painel
- **THEN** vê comprovantes PIX e pedidos pendentes e não vê contas vencidas

#### Scenario: Nada pendente
- **WHEN** nenhuma área do usuário tem pendência
- **THEN** o painel mostra "Nada pendente nas áreas que você acompanha."

### Requirement: Dinheiro da empresa
Usuários com `financeiro.ver` SHALL ver saldo em caixa, receitas, despesas e resultado do mês,
contas dos próximos 7 dias e o gráfico de 12 meses com tabela alternativa. Os demais MUST NOT
ver números financeiros no painel.

#### Scenario: Gráfico acessível
- **WHEN** o usuário clica em "Ver tabela"
- **THEN** aparecem os 12 meses com receitas, despesas e resultado

#### Scenario: Falha num bloco
- **WHEN** o cálculo dos indicadores falha
- **THEN** o painel abre com o aviso de que os números não puderam ser carregados e registra o erro

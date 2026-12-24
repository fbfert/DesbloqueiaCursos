# Spec Delta

## ADDED Requirements

### Requirement: Acesso ao assistente
O admin SHALL mostrar o botão do assistente só para quem tem `assistente.usar`. Cada ferramenta
MUST exigir as mesmas permissões da tela equivalente, também na execução.

#### Scenario: Sem permissão financeira
- **GIVEN** um usuário com `assistente.usar` e sem `financeiro.ver`
- **WHEN** o modelo pede `resumo_financeiro`
- **THEN** a ferramenta devolve erro de permissão e nenhum dado financeiro

### Requirement: Privacidade dos dados
O assistente MUST NOT enviar ao provedor CPF, CNPJ, e-mail, telefone, endereço, dados bancários,
PIX ou dados fiscais. Textos livres, inclusive a mensagem do usuário, SHALL ser mascarados.

#### Scenario: CPF digitado na pergunta
- **WHEN** o usuário escreve um CPF na mensagem
- **THEN** o texto enviado ao provedor traz "[CPF]" no lugar do número

### Requirement: Gravação só com confirmação
Ferramentas de escrita SHALL apenas criar uma proposta validada. A gravação MUST acontecer só
quando o próprio autor confirma, uma única vez, em até 30 minutos, e SHALL ser auditada com
origem `assistente`.

#### Scenario: Confirmar duas vezes
- **WHEN** o autor confirma uma proposta já confirmada
- **THEN** o sistema recusa e nada é gravado de novo

#### Scenario: Outro usuário
- **WHEN** outro usuário tenta confirmar a proposta
- **THEN** o sistema responde "Proposta não encontrada."

#### Scenario: Proposta expirada
- **WHEN** o autor confirma depois de 30 minutos
- **THEN** a proposta fica "expirada" e nada é gravado

### Requirement: Liga/desliga e teto
O assistente SHALL ter liga/desliga e teto mensal em dólares próprios. Desligado ou com o teto
atingido, MUST NOT chamar o provedor e SHALL explicar o motivo.

#### Scenario: Teto atingido
- **GIVEN** o gasto do mês maior ou igual ao teto
- **WHEN** o usuário envia uma pergunta
- **THEN** recebe o aviso de limite mensal e nenhuma chamada ao provedor é feita

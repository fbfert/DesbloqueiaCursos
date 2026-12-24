# Design: assistente de IA no admin

## Context

Já existe a integração com a Responses API (`OpenAIService`) usada pela Norminha, com chave e
modelo no banco e custo calculado a partir dos tokens (`NorminhaModelos`). O desenho aprovado está
em `docs/superpowers/specs/2026-12-24-admin-manual-assistente-painel-design.md`.

## Decisions

- **D1 Ferramentas prontas, nada de SQL livre.** Cada ferramenta declara as permissões da tela
  equivalente. O modelo só recebe as permitidas e a execução confere de novo. A saída é montada
  campo a campo; textos livres passam por máscara de CPF, CNPJ, e-mail e telefone.
- **D2 Escrita em duas etapas.** `propor_lancamento` e `propor_baixa` validam com o serviço real
  dentro de uma transação desfeita e gravam só a proposta. `confirmar` trava a linha
  (`FOR UPDATE`), confere autor, status e prazo, executa o serviço e audita
  `assistente.proposta.confirmada` com origem `assistente`.
- **D3 Liga/desliga e teto próprios** em `tutor_configuracoes`; o gasto é somado de
  `assistente_mensagens` com a mesma expressão de custo da Norminha.
- **D4 Sem streaming.** Uma requisição por mensagem, até 6 ciclos de ferramenta; o último ciclo
  usa `tool_choice: none` para forçar texto.
- **D5 Painel no shell do admin**, incluído só para quem pode usar; abre e fecha guardando o
  estado no navegador. Markdown renderizado no cliente depois de escapar todo o HTML; links só
  internos ou https.
- **D6 Limites:** 2.000 caracteres por mensagem, 20 mensagens a cada 5 minutos por usuário,
  histórico das últimas 20 mensagens enviado ao modelo.

## Risks / Trade-offs

- A IA pode interpretar errado valor ou categoria → o cartão mostra tudo antes de gravar.
- Nomes de alunos e pagadores vão ao provedor onde a tela já os mostra → decisão registrada no
  desenho; contatos e documentos nunca vão.
- Uma resposta longa pode levar dezenas de segundos → indicador "pensando" e limite de 120 s.

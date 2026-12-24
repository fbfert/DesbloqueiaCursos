# Assistente de IA do admin

Este capítulo explica o assistente lateral do admin: o que ele consulta, como ele prepara um lançamento para você confirmar, o que nunca é enviado à inteligência artificial e como ligar, desligar e limitar o gasto.

## O que é o assistente

O assistente é um chat que abre na lateral de qualquer tela do admin, pelo botão **✦ Assistente** no canto inferior direito. Você escreve do jeito que falaria com uma pessoa, e ele busca a resposta nos dados do sistema:

- "Como está o resultado do mês?"
- "Quais contas a pagar vencem nesta semana?"
- "Quais cursos mais venderam em novembro?"
- "Quantos alunos estão inscritos na turma de março do curso de NR-35?"
- "Procure o pedido do João Silva."
- "Como eu cadastro um cupom?"
- "Lance uma despesa de R$ 150,00 de internet paga hoje pelo Banco."

A conversa fica guardada: ao trocar de tela ou voltar outro dia, ela continua de onde parou. O botão **＋** no topo do painel começa uma conversa nova, e o **✕** fecha o painel.

> **Atenção:** as respostas vêm de inteligência artificial e podem conter erros. Antes de decidir algo importante, confira o número na tela indicada pelo link da resposta.

## Quem tem acesso

| O que | Quem pode |
|---|---|
| Ver o botão e conversar | quem tem a permissão **Usar o assistente de IA do admin** (`assistente.usar`). De início, só o superadmin. |
| O que cada pessoa consegue consultar | o mesmo que as telas já mostram para ela: quem não vê o financeiro não consegue perguntar sobre o financeiro. |
| Confirmar lançamentos e pagamentos | quem tem permissão para gerenciar o financeiro. |
| Ligar, desligar e limitar o gasto | quem gerencia conteúdo, em **Norminha > Inteligência artificial**. |

Para dar o assistente a outra pessoa, inclua a permissão no perfil dela em **Acessos** (veja o capítulo [Acessos e permissões](/admin/manual/acessos)).

## O que ele consegue consultar

| Assunto | Exemplos do que ele traz |
|---|---|
| Financeiro | receitas, despesas e resultado de um período (por competência, só o que já foi pago), totais por categoria, saldo de cada conta, contas a pagar e a receber vencidas ou da semana, busca de lançamentos |
| Vendas | vendas por curso num período, total vendido, busca de pedido por código, número ou nome do pagador |
| Cursos e turmas | lista de cursos com preço, promoção e destaque, turmas com datas, vagas e inscritos, alunos de uma turma com status e progresso |
| Visão geral | alunos cadastrados, inscrições por status, pedidos dos últimos 30 dias, pendências do painel |
| Manual | trechos deste manual para perguntas de "como faço" |

Quando a resposta tiver um link, ele leva à tela do admin com os mesmos dados.

## Como cadastrar um lançamento pelo assistente

1. Peça em linguagem comum, dizendo o valor, a data, o que foi e, se souber, a conta. Exemplo: "Lance uma despesa de R$ 89,90 do Canva paga hoje no cartão".
2. Se faltar algo ou houver mais de uma conta ou categoria possível, o assistente pergunta.
3. Ele mostra um **cartão** com tudo o que será gravado: tipo, valor, data, competência, descrição, conta e categoria.
4. Confira o cartão. **Nada foi gravado ainda.**
5. Clique em **Confirmar** para gravar, ou em **Cancelar** para descartar.
6. Depois de confirmado, o cartão mostra "Gravado", o número do lançamento e o link **Abrir**.

Do mesmo jeito, você pode pedir para registrar o pagamento de uma conta a pagar ou a receber já cadastrada ("pague a conta do aluguel de dezembro"). O cartão mostra a conta, o valor, os juros ou o desconto, a data e a conta de onde o dinheiro saiu.

> **Importante:** o cartão vale 30 minutos. Depois disso aparece como "Expirou" e é preciso pedir de novo. Só quem pediu consegue confirmar, e cada cartão só grava uma vez.

O lançamento passa pelas mesmas regras da tela de lançamentos: mês fechado, categoria do tipo certo, conta ativa. Se algo não passar, o assistente explica o motivo em vez de mostrar o cartão. Todo lançamento confirmado fica registrado na auditoria com a origem "assistente".

## O que o assistente não faz

- Não exclui, não edita lançamentos já gravados, não aprova pedidos, não envia e-mails e não muda configurações. Para isso ele indica a tela.
- Não grava nada sem o seu clique em **Confirmar**.
- Não mostra dados pessoais (veja a seção abaixo).

## Privacidade: o que nunca vai para a inteligência artificial

O assistente usa a OpenAI, a mesma empresa da Norminha. Para proteger alunos, professores e fornecedores:

- CPF, CNPJ, e-mail, telefone, endereço, dados bancários, chave PIX, comprovantes e dados fiscais **nunca** são enviados.
- Nomes aparecem só onde a tela equivalente já mostra (por exemplo, o nome do pagador de um pedido ou dos alunos de uma turma).
- Se você digitar um CPF, e-mail ou telefone na pergunta, ele é trocado por "[CPF]", "[e-mail]" ou "[telefone]" antes de sair do sistema.
- A conversa fica guardada só no banco do Desbloqueia, não na OpenAI.

## Ligar, desligar e limitar o gasto

Fica em **Norminha > Inteligência artificial**, na seção **Assistente do admin** ([abrir](/admin/tutor-norminha/ia#assistente-admin)).

1. Marque ou desmarque **Assistente ligado**.
2. Em **Limite em dólares por mês**, informe o teto de gasto do assistente. Use `0` para não ter teto.
3. Clique em **Salvar assistente**.

A seção mostra quanto o assistente já gastou no mês. Ele usa a mesma chave e o mesmo modelo da Norminha, configurados no alto da mesma tela, mas tem liga/desliga e teto próprios: o uso no admin não consome o teto da Norminha dos alunos.

> **Dica:** se o painel mostrar "A conexão com a OpenAI não está configurada", a chave ou o modelo da Norminha não estão preenchidos. Se mostrar "O limite mensal de gasto do assistente foi atingido", aumente o teto ou espere o mês seguinte.

## Problemas comuns

| O que aparece | O que fazer |
|---|---|
| O botão **Assistente** não aparece | sua conta não tem a permissão `assistente.usar`. Peça ao superadmin. |
| "O assistente está desligado" | ligue em Norminha > Inteligência artificial. |
| "Muitas mensagens em pouco tempo" | espere alguns minutos. O limite é de 20 mensagens a cada 5 minutos por pessoa. |
| "Sua sessão expirou" | recarregue a página e entre de novo. |
| "Esta proposta expirou" | peça o lançamento de novo ao assistente. |
| A resposta parece errada | abra o link da resposta e confira na tela. Se o erro continuar, reformule a pergunta com período e nomes mais claros. |

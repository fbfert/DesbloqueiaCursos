# Pedidos, checkout e PIX

Este capítulo mostra como acompanhar e tratar pedidos, conferir comprovantes PIX, recuperar compras abandonadas e configurar o pagamento online (AbacatePay) e o checkout rápido.

## Para que serve

Todo curso ou evento comprado no site gera um **pedido**. O pedido guarda quem pagou, os participantes, o curso e a turma, o valor, o cupom aplicado e o histórico de cada mudança de status. Quando o pagamento é confirmado, as inscrições dos participantes são ativadas e o aluno passa a ter acesso ao curso.

O pagamento pode chegar de duas formas:

- **PIX manual**: o aluno paga e anexa o comprovante; alguém da equipe confere e aprova.
- **Gateway (AbacatePay)**: o PIX é gerado automaticamente e a confirmação chega sozinha, sem conferência manual.

## Onde fica e quem tem acesso

| Tela | Menu | Permissão necessária |
|---|---|---|
| [Pedidos](/admin/pedidos) | Vendas > Pedidos | Ver pedidos (alterar exige gerenciar pedidos) |
| [Comprovantes PIX](/admin/comprovantes-pix) | Vendas > Comprovantes PIX | Ver pedidos (aprovar ou recusar exige gerenciar pedidos ou gerenciar financeiro) |
| [Recuperação de pedidos](/admin/pedidos/recuperacao) | Vendas > Pedidos > Recuperação Manual por e-mail | Ver pedidos (enviar exige gerenciar pedidos) |
| [Pagamento](/admin/configuracoes-pagamento) | Ajustes > Pagamento | Gerenciar configurações globais |
| [Checkout rápido](/admin/checkout-rapido) | Ajustes > Checkout rápido | Gerenciar configurações globais |

> **Importante:** professores não têm acesso aos pedidos nem aos comprovantes PIX.

## Status do pedido

| Status | O que significa |
|---|---|
| Rascunho | Pedido começado e ainda não finalizado pelo aluno. |
| Aguardando pagamento | Pedido finalizado, esperando o pagamento. |
| Comprovante enviado | O aluno anexou o comprovante PIX; falta a conferência. |
| Em análise | O pedido está sendo analisado pela equipe. |
| Pendência | A equipe encontrou um problema e pediu providência ao aluno. |
| Aguardando reenvio | O comprovante foi recusado e o aluno precisa enviar outro. |
| Aprovado / Pago | Pagamento confirmado; inscrições ativadas. |
| Cancelado | O aluno (ou a equipe) cancelou o pedido. |
| Expirado | O prazo do pedido acabou sem pagamento. |
| Reembolsado | O gateway informou que o pagamento foi devolvido. |

## Pedidos

A tela [Pedidos](/admin/pedidos) mostra três contadores no topo (**Pedidos listados**, **Pedidos pendentes** e **Com comprovante PIX**) e uma área de **Atalhos de operação** com links para criar pedido, comprovantes PIX, recuperação, inscrições e pedidos excluídos.

### Como encontrar um pedido

1. No campo **Busca**, digite o código do pedido, o nome do pagador, o e-mail, o CPF ou o nome do curso.
2. Se quiser, escolha um **Status**, informe o **Curso** e o período (de/**Até**).
3. Clique em **Filtrar**. Para recomeçar, use **Limpar filtros**.
4. Na linha do pedido, clique em **Abrir** para ver os detalhes.

A opção **Pedidos incompletos** no filtro de status mostra só os pedidos que podem receber e-mail de recuperação.

### O que a tela de detalhes mostra

Ao abrir um pedido você vê, de cima para baixo:

- **Resumo do pedido**: pagador, e-mail, WhatsApp, CPF, total, status e cupom.
- **Conferência do comprovante**: o comprovante atual, com zoom e o link **Abrir comprovante em nova aba**.
- **Pagamento por gateway**: quando o pedido foi pago pela AbacatePay, mostra os identificadores, o status do provedor, o valor pago e os links do checkout e do recibo.
- **Ações do pedido**: aprovar, marcar pendência, pedir reenvio, reverter cancelamento, reabrir ou excluir.
- **Itens**, **Participantes** e **Inscrições vinculadas**.
- **Comprovantes PIX (histórico)**: todas as versões de comprovante enviadas.
- **Histórico do pedido** e **Eventos do gateway**: cada mudança de status, com data e observação.

### Como aprovar um pedido

1. Abra o pedido e confira o comprovante ou o pagamento.
2. Em **Ações do pedido**, escreva uma **Observação** se quiser (ela vai no e-mail ao aluno).
3. Clique em **Aprovar pedido**.

O que acontece: o pedido passa a **Pago** (se havia comprovante, que também é aprovado) ou **Aprovado** (sem comprovante); as inscrições pendentes são ativadas; a receita entra automaticamente no financeiro; e o aluno recebe o e-mail de pedido aprovado.

### Como marcar pendência ou pedir novo comprovante

1. Escreva na **Observação** o que precisa ser corrigido (por exemplo: valor diferente do total).
2. Clique em **Marcar pendência** ou em **Solicitar reenvio PIX**.

Nos dois casos o aluno recebe um e-mail com a sua observação. Use **Solicitar reenvio PIX** quando o aluno precisa mandar outro comprovante.

### Como anexar um comprovante pelo aluno

Quando o aluno manda o comprovante por WhatsApp ou e-mail, você pode anexá-lo:

1. Abra o pedido e vá até **Enviar comprovante de pagamento**.
2. Escolha o **Arquivo do comprovante**, informe o **Valor informado** e, se for um reenvio, o **Motivo do reenvio**.
3. Clique em **Enviar comprovante**.

Esse formulário só aparece quando o pedido está em aguardando pagamento, pendência, aguardando reenvio ou comprovante enviado.

### Como criar um pedido manualmente

Use para vendas feitas por fora do site (por exemplo, combinadas por WhatsApp).

1. Em [Pedidos](/admin/pedidos), clique em **Criar pedido manualmente**.
2. No campo **Aluno**, digite o nome, e-mail ou CPF e selecione o aluno. Os dados do pagador são preenchidos; ajuste se necessário.
3. Escolha o **Curso** e depois a **Turma**.
4. Se houver desconto, informe o **Código do cupom** e a **Justificativa do cupom**.
5. Use **Observações internas** para anotações que só a equipe vê.
6. Clique em **Criar pedido manualmente**.

O pedido é criado com a inscrição vinculada. Em seguida, anexe o comprovante na tela de detalhes e aprove.

### Como aplicar ou trocar um cupom num pedido

Na tela de detalhes, no quadro **Cupom do pedido**:

1. Informe o **Código do cupom** e a **Justificativa**.
2. Clique em **Aplicar cupom manualmente** e digite `APLICAR` para confirmar.

Se o pedido já está pago, o botão vira **Aplicar cupom pós-aprovação** (ou **Substituir cupom pós-aprovação**). Nesse caso o status não muda e a diferença fica registrada como ajuste financeiro.

> **Atenção:** em pedido já confirmado não é possível só remover o cupom, para não aumentar o valor depois do pagamento. Para trocar, informe o novo código.

> **Importante:** cupom não vale para curso em promoção. O sistema recusa o cupom com a mensagem "Curso em promoção não aceita cupom."

### Como reverter um cancelamento ou reabrir um pedido

Para pedido **Cancelado** aparecem dois botões, e os dois pedem justificativa:

- **Reverter cancelamento** (digite `REVERTER`): devolve o pedido ao status que tinha antes do cancelamento.
- **Reabrir como aguardando pagamento** (digite `REABRIR`): coloca o pedido de volta para receber pagamento.

Para pedido em **Rascunho**, o botão **Mover para aguardando pagamento** (digite `ALTERAR`) finaliza o pedido em nome do aluno.

### Como excluir pedidos

1. Abra o pedido e informe a **Justificativa da lixeira**.
2. Clique em **Excluir pedido** e digite `EXCLUIR` para confirmar.

Não é possível excluir pedido com pagamento confirmado, comprovante aprovado, inscrição ativa ou certificado emitido. Nesses casos o botão fica desativado.

Para limpar pedidos abandonados de uma vez, use **Exclusão em lote** no fim da lista: ela exclui só pedidos com mais de 30 dias sem pagamento confirmado, e também pede justificativa.

Tudo que é excluído vai para a lixeira com a justificativa e quem excluiu. Consulte em **Pedidos excluídos** (link nos atalhos da tela de pedidos).

## Comprovantes PIX

A tela [Comprovantes PIX](/admin/comprovantes-pix) é a fila de conferência. No topo ficam os **Comprovantes pendentes de avaliação**; abaixo, o histórico de todos os comprovantes.

### Como aprovar ou recusar um comprovante

1. Clique em **Ver comprovante** e confira valor, data e destinatário do PIX contra o **Valor do pedido**.
2. Para aprovar, clique em **Aprovar** e digite `CONFERIDO` na janela que abrir.
3. Para recusar, clique em **Recusar** e digite `REPROVADO`.

Ao aprovar, o pedido vai para **Pago**, as inscrições são ativadas, a receita entra no financeiro e o aluno recebe o e-mail de aprovação. Ao recusar, o pedido vai para **Aguardando reenvio** e o aluno recebe um e-mail pedindo novo comprovante.

> **Dica:** se o valor do comprovante for menor porque o aluno não conseguiu aplicar o cupom, aplique o cupom no pedido antes de aprovar.

Cada novo envio do aluno vira uma nova **Versão** do comprovante; as anteriores continuam no histórico.

## Recuperação de pedidos

A tela [Recuperação de pedidos incompletos](/admin/pedidos/recuperacao) lista pedidos não pagos que ainda podem receber um lembrete por e-mail. Os cartões do topo mostram **Recuperáveis**, **Enviados hoje**, **Bloqueados**, **Com erro**, **Opt-out** e o estado da **Automação**.

### Régua automática

Existe uma régua automática com lembretes em 24 horas, 3 dias, 7 dias e 20 dias. A mesma etapa nunca é repetida e há um intervalo mínimo de 24 horas entre envios. A régua depende de uma tarefa agendada no servidor; a própria tela mostra a frequência recomendada.

Um pedido deixa de receber lembretes quando:

- está pago, aprovado, cancelado, expirado ou em análise;
- o aluno já tem inscrição ativa no mesmo curso;
- o aluno pediu para não receber (opt-out);
- o pedido tem mais de 30 dias;
- o pagamento já foi aprovado no gateway.

### Como enviar um lembrete manual

1. Filtre a lista se quiser (busca, curso, **Modelo**, período).
2. Marque os pedidos em **Selecionar** e escolha o modelo (**1º lembrete**, **2º lembrete**, **3º lembrete**, **Último lembrete**, **Quase expirando** ou **Com cupom**).
3. Se quiser oferecer desconto, informe o **Cupom manual**. Ele é citado no e-mail; não é aplicado direto no pedido.
4. Se algum pedido recebeu lembrete nas últimas 24 horas, marque **Confirmar envio se houver lembrete nas últimas 24 horas**.
5. Clique em **Enviar selecionados** (ou em **Enviar recuperação** numa linha só).

O texto dos lembretes é editado em **Modelos de e-mail** (botão **Editar modelos**).

## Configurações de pagamento (AbacatePay)

Em [Ajustes > Pagamento](/admin/configuracoes-pagamento) você liga e configura o gateway.

1. Em **Ativo**, escolha **Sim** para usar a AbacatePay.
2. Em **Ambiente**, use **Sandbox / teste** para testes e **Produção** para receber de verdade.
3. Preencha **API Key**, **Webhook HMAC Secret** e **Webhook URL Secret**, conforme o painel da AbacatePay.
4. Salve e clique em **Testar conexão**. O **Resultado do último teste** aparece no fim da tela.
5. Clique em **Copiar URL do webhook** e cadastre essa URL no painel da AbacatePay. É por ela que as confirmações de pagamento chegam.

Os segredos nunca são mostrados por inteiro. Deixe um campo em branco para manter o valor atual.

> **Atenção:** **Gerar novo secret de URL** muda a URL do webhook. Depois de gerar, cadastre a nova URL na AbacatePay; senão, os pagamentos deixam de ser confirmados automaticamente.

Quando a AbacatePay informa um reembolso, o pedido passa para **Reembolsado** automaticamente. O acesso do aluno não é cortado sozinho: decida o que fazer com a inscrição a partir das pendências do financeiro.

## Checkout rápido

O [Checkout rápido](/admin/checkout-rapido) é uma tela de compra com três campos (e-mail, WhatsApp e CPF), sem senha. Ela funciona ao lado do checkout normal, pelo link de compra de cada curso mostrado na tabela **Cursos com turma aberta**.

### Como ligar e configurar

1. Clique em **Ligar agora** (ou **Desligar agora**). A mudança vale na hora.
2. Em **Cursos habilitados**, informe os números dos cursos separados por vírgula (ex.: `124,120,118`). Vazio libera todos. Use para testar em um curso só.
3. Ajuste **Validade do Pix (minutos)**, **Consulta de pagamento (segundos)** e **Validade do link de acesso (horas)**.
4. Revise o **Aviso de privacidade exibido no formulário**.
5. Para medir anúncios, marque **Enviar conversões para o Google Ads** e preencha **ID de conversão** e **Rótulo de conversão**. A conversão só é enviada quando o pagamento é confirmado.
6. Clique em **Salvar**.

> **Importante:** o checkout rápido depende da AbacatePay ativa. Com o gateway desligado, o comprador abre o pedido mas não vê o QR Code; esses pedidos ficam em aguardando pagamento e podem ser resgatados na recuperação.

### Como acompanhar os resultados

- **Funil**: quantos abriram a tela, geraram o Pix e pagaram, nos últimos dias escolhidos.
- **Histórico diário**: o funil dia a dia.
- **Por campanha**: pedidos, pagos, conversão e receita por anúncio.
- **Últimos pedidos**: quem gerou Pix e não pagou é candidato a contato por WhatsApp.
- **Quem ligou e desligou**: toda mudança fica registrada com data e responsável.

## Problemas comuns

- **O botão Aprovar não funciona e aparece "Acesso negado."**: você só tem permissão de ver pedidos. Peça a permissão de gerenciar pedidos ou o financeiro.
- **O aluno pagou pela AbacatePay e o pedido não foi confirmado**: confira em **Eventos do gateway** se a confirmação chegou e teste a conexão em Ajustes > Pagamento. Verifique se a URL do webhook cadastrada na AbacatePay é a atual.
- **O botão Excluir pedido está desativado**: o pedido tem pagamento, comprovante aprovado, inscrição ativa ou certificado. Ele fica protegido.
- **O cupom não é aceito**: o curso pode estar em promoção, o cupom pode estar inativo, expirado, sem usos disponíveis ou restrito a outro curso ou aluno.

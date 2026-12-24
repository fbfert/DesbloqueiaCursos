# Avisos e e-mails

Este capítulo explica como publicar avisos na área do aluno, configurar e acompanhar o envio de e-mails, reenviar mensagens com falha e editar os modelos dos e-mails automáticos.

## Avisos

### Para que serve

Um aviso é uma mensagem que aparece dentro da área do aluno, no período que você definir. Serve para comunicar mudanças de agenda, novidades, lembretes de prazo e afins. O aviso não é enviado por e-mail: o aluno vê quando entra na plataforma.

### Onde fica e quem tem acesso

- Menu **Comunicação > Avisos** ([Avisos](/admin/avisos)).
- Cada ação tem sua permissão: ver avisos, criar, editar, enviar e excluir.

A tela mostra os contadores **Total**, **Enviados**, **Rascunhos** e **Em pausa / encerrados**, e uma lista com filtros por texto, status, tipo de destino, curso e data de criação.

### Como criar um aviso

1. Clique em **Novo aviso**.
2. Preencha **Título** e **Mensagem**.
3. Em **Tipo de destino**, escolha para quem vai (veja a tabela abaixo).
4. Quando o destino é um aluno, digite o nome, e-mail, CPF ou curso no campo **Aluno** e escolha na lista.
5. Em **Exibição**, defina **Mostrar início** e **Mostrar fim** (o período em que o aviso aparece) e a **Prioridade**.
6. Se quiser um botão no aviso, preencha **Link URL** e **Link rótulo**.
7. Marque **Permitir ocultar** para o aluno poder dispensar o aviso, e **Destaque** para chamar mais atenção.
8. Escolha o **Status** e salve.

| Tipo de destino | Quem recebe |
|---|---|
| Todos os alunos da plataforma | Todos os alunos ativos |
| Todos os alunos de um curso | Alunos do curso escolhido em **Curso** |
| Alunos sem compra confirmada | Alunos que ainda não têm compra confirmada |
| Um aluno de um curso | Um aluno específico, no contexto de um curso |
| Um aluno da plataforma | Um aluno específico |

### Como enviar

Salvar o aviso não basta para ele aparecer. Na lista ou na tela do aviso, clique em **Enviar** (ou **Enviar aviso**) e digite `ENVIAR` para confirmar. O sistema monta a lista de destinatários naquele momento.

Avisos com status **Enviado** aparecem para os alunos automaticamente dentro do período configurado. Use **Pausado** ou **Encerrado** para tirá-lo do ar sem apagar.

> **Dica:** o botão vira **Reenviar** depois do primeiro envio. Use-o quando novos alunos passarem a se encaixar no destino (por exemplo, novos matriculados no curso).

> **Atenção:** depois de enviado, o aviso não permite trocar o destino. Se errou o público, encerre o aviso e crie outro.

### Como acompanhar

Clique em **Ver** para o detalhe do aviso, com o **Resumo dos destinatários**: total, quantos visualizaram, quantos ocultaram e quantos ainda estão ativos. Em **Destinatários** você vê a lista nominal, com as datas de visualização e de ocultação, e pode filtrar por nome, e-mail ou CPF.

### Como excluir

Clique em **Excluir**, informe a **Justificativa para lixeira** e confirme. O aviso vai para a lixeira com uma cópia dos dados.

## E-mails

### Para que serve

O sistema envia e-mails automáticos em vários momentos: pedido aprovado, pendência no pedido, recuperação de pedido, certificado apto, presente concedido, recuperação de senha, entre outros. Cada envio fica registrado, com destinatário, assunto, evento, status, tentativas e o último erro, se houver.

### Onde fica e quem tem acesso

- Menu **Comunicação > E-mails** ([E-mails](/admin/emails)) e **Comunicação > Modelos de e-mail** ([Modelos de e-mail](/admin/emails/modelos)).
- Ver exige a permissão de ver e-mails; alterar a configuração, reenviar e excluir exige gerenciar e-mails.

### Como configurar o servidor de envio (SMTP)

1. Em **Configuração SMTP**, preencha **Host SMTP**, **Porta**, **Usuário SMTP**, **Senha SMTP** e **Criptografia** (`tls`, `ssl` ou `nenhuma`), conforme os dados do seu provedor de e-mail.
2. Informe o **E-mail de origem**, o **Nome de origem** e, se quiser que as respostas cheguem a outro endereço, o **Reply-to**.
3. Marque **SMTP ativo** e salve.
4. Em **E-mail de teste**, digite seu endereço e clique em **Enviar teste**. Se a mensagem chegar, a configuração está certa.

### Painel de acompanhamento

Os cartões mostram **Pendentes de envio**, falhas (hoje, na semana e no mês) e enviados (hoje, na semana e no mês). Cada cartão tem um link para a fila já filtrada.

### Fila e histórico

Em [Fila e Histórico](/admin/emails/fila) você filtra por **Status** (**Pendente**, **Falhou** ou **Enviado**), por texto (destinatário, assunto ou evento, por exemplo `@gmail` ou `comprovante`) e por período.

- **Reenviar** numa linha manda aquele e-mail de novo. Para um e-mail que já tinha sido enviado, cria um novo registro na fila.
- **Reenviar selecionados** reenvia os marcados e mostra o **Resultado do reenvio** de cada um.
- **Reenviar pendentes**, na tela de E-mails, tenta de novo todos os pendentes e com falha (digite `REENVIAR` para confirmar).
- **Excluir** e **Excluir falhas selecionadas** removem da fila só e-mails com falha. É obrigatório informar a justificativa, e o registro vai para a lixeira.

> **Importante:** não existe processamento automático da fila em segundo plano. E-mail que ficou pendente ou falhou só sai de novo quando alguém usa um dos botões de reenvio.

> **Dica:** se aparecer muita falha de uma vez, verifique primeiro a configuração SMTP e envie um e-mail de teste antes de reenviar tudo.

### Envio em lotes (comunicados de turma)

Para mandar um e-mail a todos os alunos de uma turma, use o botão **E-mail** na lista de turmas (Cursos > Turmas). O envio é feito em lotes: o sistema coloca um e-mail por aluno na fila e a tela vai enviando aos poucos, com uma barra de progresso.

- Mantenha a página aberta até a barra terminar.
- Se o envio parar no meio (por exemplo, com o servidor de e-mail fora do ar), os e-mails que faltaram ficam pendentes na [Fila e Histórico](/admin/emails/fila), onde você pode reenviá-los.
- O comunicado vai só para alunos matriculados (inscrição ativa, em andamento, concluída ou com certificado). Inscrições pendentes ou canceladas não recebem.

## Modelos de e-mail

### Para que serve

Cada e-mail automático usa um modelo, com assunto e corpo. Em [Modelos de e-mail](/admin/emails/modelos) você muda o texto sem mexer no sistema. A lista mostra nome, evento, template, assunto, variáveis, status e data de atualização, e tem busca por nome, assunto, código ou conteúdo.

### Como editar um modelo

1. Clique em **Editar** no modelo.
2. Ajuste o **Assunto**.
3. Edite o **Corpo do e-mail** com os botões de formatação (negrito, títulos, listas, link, cor, alinhamento e outros). O modo **Editar código HTML completo** só deve ser usado para mudanças estruturais.
4. Mantenha os placeholders entre chaves, como `{usuario.nome}` ou `{pedido.codigo}`. Eles são trocados pelos dados reais no envio. A tabela **Placeholders disponíveis** mostra os que valem para aquele evento.
5. Salve.

Se o texto tiver um placeholder que o sistema não reconhece, aparece um aviso: ele seria enviado vazio. Corrija a grafia ou remova-o.

### Ativar, desativar e restaurar

- **Desativar** suspende o envio automático daquele e-mail. Use com cuidado: o aluno deixa de receber a mensagem.
- **Ativar** volta a enviar.
- **Restaurar padrão** troca o conteúdo pelo texto original do sistema.
- **Novo modelo** cria um modelo adicional.

> **Atenção:** os modelos padrão do sistema só podem ser editados pelo superadministrador. Para os demais perfis eles aparecem como somente leitura.

## Problemas comuns

- **O aviso não aparece para o aluno**: confira se ele foi enviado (status **Enviado**) e se a data atual está entre **Mostrar início** e **Mostrar fim**.
- **E-mails ficam com status Falhou**: veja a coluna **Último erro**, confira a configuração SMTP, envie um teste e depois use **Reenviar pendentes**.
- **Um e-mail automático parou de sair**: verifique se o modelo correspondente não foi desativado em Modelos de e-mail.
- **O aluno recebeu um e-mail com um campo em branco**: o placeholder está escrito errado ou não tem valor naquele tipo de e-mail. Revise o modelo.

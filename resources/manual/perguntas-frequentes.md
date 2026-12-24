# Perguntas frequentes

Respostas curtas para as dúvidas mais comuns do dia a dia no painel, cada uma com o link para a tela certa.

## Vendas e pedidos

### O aluno pagou, mas o acesso ao curso não foi liberado. O que faço?

1. Abra [Vendas > Pedidos](/admin/pedidos), procure o pedido pelo nome, e-mail ou CPF do aluno e clique para ver o detalhe.
2. Confira o status. Se o pagamento foi por PIX e o pedido ainda está aguardando comprovante ou análise, o acesso só é liberado depois da aprovação (veja a próxima pergunta).
3. Se você já conferiu o pagamento, use **Aprovar pedido** no detalhe do pedido, com uma observação.
4. Depois, confira a situação da matrícula em [Vendas > Inscrições](/admin/inscricoes), filtrando pelo aluno.

### Como aprovo um comprovante PIX?

1. Abra [Vendas > Comprovantes PIX](/admin/comprovantes-pix).
2. Abra o comprovante e confira valor, data e destinatário no seu extrato bancário.
3. Clique em **Aprovar** e digite `CONFERIDO` para confirmar.

Se o comprovante estiver errado, clique em **Recusar** e digite `REPROVADO`. No detalhe do pedido também há **Solicitar reenvio PIX**, para pedir ao aluno um comprovante novo.

> **Importante:** o PIX é conferido à mão. Nunca aprove sem ver o dinheiro na conta.

### Posso excluir um pedido?

Só se ele não tiver pagamento confirmado, comprovante aprovado, inscrição ativa ou concluída, nem certificado emitido. A exclusão pede justificativa e a palavra `EXCLUIR`. Veja [Lixeira, auditoria e histórico](/admin/manual/lixeira-auditoria).

### Como mando lembrete para quem começou a compra e não terminou?

Use [Recuperação de pedidos incompletos](/admin/pedidos/recuperacao). O envio automático é ligado em [Ajustes > Globais > Segurança](/admin/configuracoes-globais/seguranca).

## Cursos e preços

### Como mudo o preço de um curso ou coloco em promoção?

1. Abra [Cursos > Cursos](/admin/cursos) e edite o curso.
2. Na seção **Valores**, altere o **Valor** ou preencha o **Valor promocional (opcional)**. Com um valor promocional menor que o Valor, a promoção é aplicada automaticamente e a opção **Em promoção** fica marcada.
3. Salve.

> **Atenção:** **cupom de desconto não vale para curso em promoção**. Se o aluno reclamar que o cupom não funcionou, confira se o curso está em promoção.

### Como encontro rapidamente os cursos em promoção ou em destaque?

Em [Cursos > Cursos](/admin/cursos), use os filtros **Em promoção** e **Em destaque** no topo da lista.

### Como escolho os cursos que aparecem em destaque na home?

Marque **Destaque** no cadastro de cada curso, em [Cursos](/admin/cursos). A quantidade de destaques mostrada na capa é definida em [Ajustes > Globais > Frontend](/admin/configuracoes-globais/frontend).

### Por que o professor não vê o curso na área dele?

O professor só enxerga os cursos e turmas aos quais está vinculado. Edite o curso em [Cursos](/admin/cursos) e marque o nome dele em **Professores responsáveis**.

## Certificados

### O aluno concluiu, mas o certificado não saiu. Por quê?

Se a conta do aluno foi criada pelo login com Google, ela pode estar **sem CPF**. Nesse caso, o certificado fica retido. Confira em [Certificados aguardando CPF](/admin/certificados/retidos).

Para resolver, peça ao aluno que informe o CPF na área dele, ou preencha o CPF no cadastro em [Acessos > Usuários](/admin/usuarios). Com o CPF informado, o certificado retido é emitido automaticamente.

Se o aluno já tem CPF, confira as exigências de emissão (presença, conclusão, nota, pagamento) em [Ajustes > Globais > Certificados](/admin/configuracoes-globais/certificados).

### Como emito um certificado à mão?

Use [Certificados > Emissão](/admin/certificados). Os modelos visuais ficam em [Certificados > Modelos](/admin/certificados/templates).

## E-mails e comunicação

### Um aluno diz que não recebeu um e-mail. Como reenvio?

1. Abra [Comunicação > E-mails](/admin/emails) e clique em **Fila e Histórico**.
2. Use a busca com o e-mail do aluno, ou filtre pelo status **Falhou**, e ajuste o período se precisar.
3. Clique em **Reenviar** e digite `REENVIAR` para confirmar. Para vários de uma vez, marque-os e use **Reenviar selecionados**.

> **Dica:** antes de reenviar, peça ao aluno que olhe a caixa de spam e confira se o e-mail do cadastro está correto.

### Como mando um comunicado para todos os alunos de uma turma?

Em [Cursos > Turmas](/admin/turmas), clique em **E-mail** na linha da turma e crie o comunicado. O envio é feito em lotes, então mantenha a tela aberta até terminar.

## Acessos

### Como dou acesso ao painel para um novo colaborador?

1. Em [Acessos > Usuários](/admin/usuarios), procure a pessoa. Se ela não tiver cadastro, clique em **Novo usuário**.
2. Marque o perfil adequado, como Financeiro, Atendimento ou Conteúdo, e salve.
3. Só marque **Superadmin** para quem precisa de acesso total.

Veja [Usuários, perfis e permissões](/admin/manual/acessos).

### Como tiro o acesso de alguém que saiu da equipe?

Edite o usuário em [Acessos > Usuários](/admin/usuarios) e desmarque os perfis administrativos. Se a pessoa não deve mais entrar de jeito nenhum, use **Inativar** e informe a justificativa.

### Um aluno esqueceu a senha ou está bloqueado. Como ajudo?

Peça que ele use "esqueci minha senha" na tela de login: o link chega por e-mail, vale por 60 minutos e também desfaz o bloqueio por tentativas. Se preferir, você pode definir uma senha nova no campo **Senha** do cadastro, em [Acessos > Usuários](/admin/usuarios).

## Financeiro

### Como lanço uma despesa?

1. Abra [Financeiro > Lançamentos](/admin/financeiro/lancamentos) e clique em **Nova despesa**.
2. Escolha a **Situação**: **Realizado (já pago ou recebido)** ou **Previsto (a pagar ou a receber)**. Para uma conta futura, use **Previsto** e informe o vencimento. Se quiser, divida em **Parcelas**.
3. Preencha valor, data, **Competência** (o mês a que a despesa se refere), conta, **Categoria**, **Centro de custo** e **Descrição**. Se tiver, informe o favorecido e anexe a nota (PDF, imagem ou XML, até 20 MB).
4. Salve.

> **Dica:** a data de caixa é quando o dinheiro saiu; a competência é o mês a que a despesa pertence. Uma conta de luz de março paga em abril tem competência março.

### Como dou baixa em uma conta que estava prevista?

Abra [Financeiro > Contas a pagar e a receber](/admin/financeiro/agenda) e clique em **Pagar** (ou **Receber**) na linha da conta. Veja o [manual do Financeiro](/admin/manual/financeiro).

### Qual é o máximo que pode ir para o professor numa venda?

O rateio é calculado sobre o **valor líquido recebido** e tem **teto de 75%**. O teto é definido em [Ajustes > Globais > Financeiro](/admin/configuracoes-globais/financeiro) e nunca pode passar disso.

## Site e Norminha

### Como mudo o texto da página Quem somos ou dos Termos de uso?

Edite a página em [Site > Páginas](/admin/paginas) e salve com o status **Publicada**. O site mostra o texto novo na hora.

### Como desligo a Norminha por um tempo?

Em [Norminha > Configurações](/admin/tutor-norminha/configuracoes), desmarque **Tutor Virtual ativo** e salve.

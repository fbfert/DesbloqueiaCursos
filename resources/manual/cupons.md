# Cupons e presentes

Este capítulo explica como criar e acompanhar cupons de desconto e como dar cursos de presente, sem cobrança, para alunos escolhidos.

## Cupons

### Para que serve

Um cupom dá desconto em percentual ou em valor fixo no checkout. Você define para quais cursos ele vale, por quanto tempo, quantas vezes pode ser usado e, se quiser, para quem ele é restrito. Cada uso fica registrado com o pedido, o pagador e o valor descontado.

### Onde fica e quem tem acesso

- Menu **Vendas > Cupons** ([Cupons](/admin/cupons)).
- Ver a lista exige a permissão de ver cupons; ver o **Resumo** de usos exige ver usos de cupons; criar, editar, inativar e excluir exige gerenciar cupons.

A lista é dividida em **Cupons ativos** e **Cupons inativos**, com código, nome, tipo, validade, desconto, status, número de usos e **Total descontado**.

### Como criar um cupom

1. Clique em **Novo cupom**.
2. Preencha **Código** (o que o aluno digita, por exemplo `BEMVINDO10`) e **Nome**. A **Descrição** é opcional.
3. Escolha o **Tipo**: **Público** (qualquer pessoa pode usar) ou **Privado**, **Usuário** ou **Empresa** (o cupom só vale para quem estiver nas restrições, veja abaixo).
4. Em **Validade do cupom**, escolha **Todo o site** ou **Cursos específicos**. Com cursos específicos, marque um ou mais em **Cursos disponíveis**.
5. Em **Tipo de desconto**, escolha **Percentual** ou **Valor** e informe o **Valor do desconto**.
6. Se quiser, defina **Quantidade mínima de vagas**, **Limite total de usos** e **Limite por usuário**.
7. Informe **Data de início** e **Data de fim** (o cupom só funciona dentro desse período).
8. Escolha o **Status**: **Rascunho**, **Ativo**, **Inativo** ou **Expirado**. Só cupom **Ativo** é aceito no checkout.
9. Salve.

O **Link promocional** é gerado automaticamente ao salvar, se você deixar o campo vazio. Quando o cupom vale para um curso específico, o link abre a página desse curso já com o cupom; nos demais casos, abre a página do cupom no site. Use esse link em campanhas e redes sociais.

### Restrições

Na parte de restrições do formulário você pode limitar o uso a:

| Campo | Como preencher |
|---|---|
| Usuários permitidos | IDs de usuário separados por vírgula |
| Empresas permitidas | Identificadores separados por vírgula |
| Perfis permitidos | Perfis separados por vírgula |
| Tipos de curso permitidos | `curso`, `evento` |
| Cidades permitidas | Nomes separados por vírgula |
| Estados permitidos | UFs separadas por vírgula, por exemplo `SP, MG` |

> **Importante:** cupom que não é **Público** precisa de pelo menos uma restrição preenchida. Sem isso o sistema não salva.

### Regras que o sistema aplica

- **Cupom não se aplica a curso em promoção.** Se o pedido tem um curso em promoção, o checkout recusa o cupom com a mensagem "Curso em promoção não aceita cupom." Isso vale também quando você aplica o cupom manualmente no pedido.
- O código é único: não é possível ter dois cupons com o mesmo código.
- Desconto percentual não pode passar de 100%.
- O cupom é recusado se ainda não começou, se já venceu, se atingiu o limite total ou o limite por usuário, ou se o pedido não tem a quantidade mínima de vagas.
- Com **Cursos específicos**, o cupom só vale para os cursos marcados.

### Como acompanhar os usos

Na lista, clique em **Resumo**. A tela mostra o tipo, a validade, o desconto, o total de usos, o **Total descontado**, o link promocional, as **Restrições**, os **Cursos vinculados**, os **Usos recentes** (pedido, pagador, valor descontado e data) e o **Histórico** de alterações.

### Como editar, inativar ou excluir

- **Editar**: abre o mesmo formulário de criação.
- **Inativar**: tira o cupom de uso na hora, sem apagar o histórico. Ele passa para a lista de inativos, onde há o botão **Reativar**.
- **Lixeira**: exclui o cupom. O sistema pede uma justificativa e guarda uma cópia na lixeira.

> **Dica:** prefira **Inativar** a excluir. Assim você mantém o histórico de usos visível e pode reativar o cupom depois.

### Cupom aplicado pela equipe

Quando o aluno não conseguiu usar o cupom no checkout, a equipe pode aplicá-lo direto no pedido (veja o capítulo "Pedidos, checkout e PIX"). A aplicação exige justificativa e fica registrada. Em pedido já pago, o cupom vira um ajuste financeiro e não pode ser simplesmente removido.

## Presentes

### Para que serve

Uma campanha de presente dá acesso gratuito a um curso para alunos escolhidos. Para cada beneficiário o sistema cria um pedido aprovado de R$ 0,00 e uma inscrição na turma escolhida, e envia um e-mail avisando do presente.

> **Importante:** presentes não geram cobrança, comprovante PIX, lançamento financeiro, rateio nem comissão de professor.

### Onde fica e quem tem acesso

- Menu **Vendas > Presentes** ([Presentes](/admin/promocionais/presentes)).
- Ver as campanhas exige a permissão de ver presentes; criar e cancelar exige gerenciar presentes.

A lista **Histórico de campanhas** mostra curso, turma, número de beneficiados, ativos e cancelados, prazo, quem criou e o status. Use os filtros (título, curso, turma, status, criado por, período ou beneficiário) para encontrar uma campanha.

### Como criar uma campanha

A criação tem três etapas.

1. **Escolher os beneficiários.** Clique em **Nova campanha** (ou **Criar nova campanha**). Filtre os usuários ativos por nome, cidade, data de cadastro, perfil, curso comprado ou histórico de compras e clique em **Filtrar usuários**. Marque os usuários desejados e clique em **Selecionar estes usuários**. A seleção fica guardada entre buscas, então você pode filtrar de novo e somar mais pessoas. Depois clique em **Ir para configuração da campanha**.
2. **Configurar.** Escolha o **Curso ativo**, clique em **Carregar turmas**, escolha a turma e clique em **Confirmar curso e turma**. Preencha o **Título da campanha** e o **Prazo de acesso**: **Sem prazo definido**, **Por dias** (informe os **Dias de acesso**) ou **Até uma data** (informe a **Data de expiração**). Revise o **Modelo de e-mail**, o **Assunto do e-mail** e a **Mensagem do e-mail**, e escreva a **Justificativa**. Clique em **Pré-visualizar concessão**.
3. **Confirmar.** A tela **Confirmar presente** mostra quantos usuários estão aptos e quantos serão ignorados, com o motivo. Se precisar mudar algo, use **Editar seleção**. Para concluir, clique em **Confirmar concessão**.

Usuários que já têm acesso ativo ou já estão matriculados no curso são ignorados automaticamente.

### Como acompanhar e cancelar

Na lista, clique em **Visualizar**. A tela mostra a mensagem de e-mail usada e cada beneficiário, com pedido, inscrição, status, data de concessão e data de expiração.

Para cancelar o presente de uma pessoa, use **Cancelar** na linha dela: o sistema pergunta o tipo de cancelamento e a justificativa. Para várias de uma vez, use **Cancelamento em lote**:

1. Marque os beneficiários.
2. Escolha o **Tipo de cancelamento**: **Cancelar apenas a inscrição**, **Cancelar pedido e inscrição** ou **Bloquear acesso ao curso**.
3. Informe a **Justificativa** e clique em **Cancelar selecionados**.

O link **Cancelar** na lista de campanhas leva direto para essa área de cancelamento da campanha.

## Problemas comuns

- **O sistema não salva o cupom e diz "Cupons não públicos exigem ao menos uma relação."**: preencha pelo menos uma restrição ou mude o tipo para **Público**.
- **O aluno diz que o cupom não funciona**: confira no **Resumo** se o cupom está ativo, dentro das datas, com usos disponíveis e vinculado ao curso. Verifique também se o curso não está em promoção.
- **Um beneficiário não aparece entre os aptos do presente**: ele já tem acesso ativo ou já está matriculado no curso. O motivo aparece em **Usuários ignorados**.

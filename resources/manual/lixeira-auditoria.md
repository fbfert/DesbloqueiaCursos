# Lixeira, auditoria e histórico

Este capítulo explica o que acontece quando você exclui algo no painel, onde consultar o que foi excluído e o que o sistema registra sobre as ações da equipe.

## Por que existe a lixeira

No painel, nada é apagado sem deixar rastro. Toda exclusão:

1. **pede uma justificativa**, que é obrigatória;
2. guarda uma **cópia dos dados** do registro como ele estava no momento da exclusão;
3. anota **quem excluiu**, **quando**, de qual endereço de internet (IP) e de qual navegador.

Esse conjunto fica guardado na **lixeira**. Assim, se alguém perguntar "quem tirou esse cupom do ar e por quê?", a resposta existe.

> **Importante:** sem justificativa, a exclusão simplesmente não acontece. Escreva um motivo que outra pessoa da equipe entenda daqui a seis meses, como "Curso duplicado; o correto é o 118" em vez de "erro".

## Como excluir um registro

O caminho muda um pouco de tela para tela, mas o fluxo é sempre este:

1. Clique em **Excluir**, **Lixeira**, **Inativar** ou **Enviar para a lixeira**, conforme a tela.
2. Escreva a **justificativa** na caixa que se abre (ou no campo **Justificativa da lixeira**, quando ele já está no formulário).
3. Em ações críticas, como excluir um pedido ou um curso, o sistema pede também que você **digite uma palavra de confirmação**, como `EXCLUIR`.
4. Pronto: o registro sai das listas e do site e passa a constar na lixeira.

Na maioria dos casos, o registro é apenas **marcado como excluído**: ele deixa de aparecer, mas os dados continuam guardados no banco.

## Onde consultar o que foi excluído

Não há uma tela única de lixeira. Cada área mostra a sua, normalmente no fim da própria lista:

| O que foi excluído | Onde consultar |
|---|---|
| Usuários | Seção **Usuários inativos**, no fim de [Acessos > Usuários](/admin/usuarios) |
| Páginas | Seção **Lixeira de páginas**, no fim de [Site > Páginas](/admin/paginas) |
| Módulos da home | Seção **Lixeira de módulos**, no fim de [Site > Módulos da home](/admin/frontend/modulos) |
| Menus | Seção **Lixeira de menus**, no fim de [Site > Menus](/admin/frontend/menus) |
| Pedidos | Atalho **Pedidos excluídos** em [Vendas > Pedidos](/admin/pedidos), que abre a [consulta da lixeira de pedidos](/admin/pedidos/excluidos) com filtros |

Essas seções mostram o registro excluído, a **Justificativa**, quem excluiu (**Excluído por**) e a **Data**.

As exclusões das outras áreas (cursos, turmas, categorias, cupons, avisos, modelos de certificado, conteúdos da área do curso, lançamentos financeiros e outros) também são gravadas na lixeira, com o mesmo cuidado, mesmo quando a tela não tem uma lista própria de excluídos.

## Dá para restaurar?

O painel **não tem botão de restaurar**. Como os dados e a cópia do registro ficam guardados, uma exclusão feita por engano pode ser revertida pela equipe técnica. Para isso, passe a ela a área, o nome do registro, a data aproximada e a justificativa usada.

> **Dica:** quando a ideia é só tirar algo do ar por um tempo, prefira mudar o **status** (Inativo, Inativa, Rascunho) em vez de excluir. Mudar o status você mesmo desfaz quando quiser.

## O que o sistema não deixa excluir

Algumas exclusões são bloqueadas para proteger o histórico financeiro e acadêmico. Um **pedido** não pode ser excluído quando:

- tem pagamento confirmado;
- tem comprovante PIX aprovado;
- tem inscrições ativas ou concluídas;
- tem certificado emitido.

Nesses casos, o botão **Excluir pedido** fica desativado e a tela explica o motivo. A própria tentativa bloqueada também fica registrada.

Os **perfis de acesso que vêm com o sistema** (como Superadmin e Professor) também não podem ser excluídos.

## Auditoria

Além da lixeira, o sistema mantém um **registro de auditoria** das ações relevantes. Cada registro guarda:

- **quem** fez (o usuário conectado);
- **o que** foi feito (por exemplo, permissões de um perfil alteradas, pedido aprovado, exclusão bloqueada, conta vinculada ao Google);
- **em qual registro** (o pedido, o perfil, o certificado);
- **quando**, de qual **IP** e de qual **navegador**;
- detalhes da mudança, quando fazem sentido.

Exemplos do que entra na auditoria:

- mudanças de perfis e permissões, inclusive a retirada de uma permissão de um perfil ou de um perfil de um usuário (que também vai para a lixeira);
- aprovação e mudanças de status de pedidos;
- emissões excepcionais de certificado com pendência, que exigem justificativa;
- vínculo de uma conta existente ao login com Google;
- tentativas de acesso negadas por falta de permissão em ações sensíveis.

A auditoria não tem uma tela própria de consulta no painel. Se precisar investigar uma ação específica, peça à equipe técnica.

## Históricos nas telas

Várias telas mostram, no próprio registro, uma seção **Histórico** com a linha do tempo daquele item:

| Tela | O que o histórico mostra |
|---|---|
| Detalhe do pedido, em [Vendas > Pedidos](/admin/pedidos) | **Histórico do pedido**: status anterior, status novo, observação e data de cada mudança |
| Resumo do cupom, em [Vendas > Cupons](/admin/cupons) | **Histórico**: ação, observação e data |
| Detalhe do certificado, em [Certificados > Emissão](/admin/certificados) | **Histórico**: status, observação e data, como emissão, segunda via e cancelamento |
| Área interna do curso, em [Cursos > Área interna do curso](/admin/area-curso) | Histórico de presença e histórico de cada entrega de atividade |
| E-mails, em [Comunicação > E-mails](/admin/emails) | **Fila e Histórico**: cada e-mail enviado, pendente ou com falha |

> **Dica:** antes de perguntar "quem mudou isso?", abra o registro e procure a seção **Histórico**. Na maioria das vezes, a resposta já está lá.

## Registro técnico de erros

Erros inesperados do sistema também ficam gravados, para a equipe técnica, com a tela, a ação e o momento. Quando você vê uma mensagem de erro inesperado e é levado de volta ao Dashboard, o problema já foi registrado. Basta avisar a equipe com a hora aproximada e o que você estava fazendo.

## Problemas comuns

### Cliquei em Excluir e nada aconteceu

Provavelmente a caixa de justificativa foi fechada em branco ou cancelada. Tente de novo e escreva o motivo. Nas ações críticas, confira também se digitou a palavra de confirmação exatamente como pedido.

### Excluí por engano

Não tente recriar o registro do zero, porque isso pode gerar duplicidade. Avise a equipe técnica com a área, o nome do registro e a data, para que ela restaure o original.

### O botão de excluir pedido está desativado

O pedido tem pagamento, comprovante aprovado, inscrição ativa ou certificado, e por isso não pode ser excluído. Se a venda precisa ser desfeita (por exemplo, um reembolso), registre o reembolso no financeiro em vez de apagar o pedido. O pedido continua existindo como prova da venda.

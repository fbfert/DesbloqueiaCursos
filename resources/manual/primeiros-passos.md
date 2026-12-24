# Primeiros passos

Este capítulo mostra como entrar no painel administrativo, como o menu lateral está organizado, como os formulários funcionam e como ler as mensagens de sucesso e de erro.

## Como entrar no painel

1. Acesse o site e clique em **Entrar**, ou abra diretamente o endereço `/admin`.
2. Se você ainda não estiver conectado, o sistema leva você para a tela de login do site.
3. Informe seu **e-mail ou CPF** e a sua senha. Se a sua conta estiver ligada ao Google, você também pode usar o botão **Entrar com Google**.
4. Depois do login, o sistema leva cada pessoa para a área do seu perfil: quem tem acesso administrativo cai no painel; professor e revisor caem nas áreas próprias deles.

> **Dica:** se você errar a senha várias vezes seguidas, a conta fica bloqueada por alguns minutos. Veja o capítulo [Usuários, perfis e permissões](/admin/manual/acessos) para entender o bloqueio e a recuperação de senha.

Para sair, use o botão **Sair** no canto superior direito. O botão **Portal** abre o site público sem encerrar a sua sessão.

## A tela do painel

Toda tela do admin tem três partes:

- **Menu lateral**, à esquerda, com os grupos de telas.
- **Barra superior**, com o nome da tela atual, o caminho (por exemplo, Admin / Financeiro / Lançamentos), o seu nome e os botões **Portal** e **Sair**.
- **Área de trabalho**, no centro, onde ficam as listas, os filtros e os formulários.

Em telas menores (notebook pequeno, tablet ou celular), o menu lateral fica escondido. Toque no botão **☰**, no canto superior esquerdo, para abri-lo.

### O botão Manual

No topo de cada tela há o botão **Manual** (com o símbolo **?**). Ele abre este manual direto no capítulo que explica a tela em que você está. Use-o sempre que tiver dúvida sobre um campo ou um botão.

## O menu lateral

O menu é organizado pelo que você quer fazer. Cada pessoa vê **apenas os itens para os quais tem permissão**: se um grupo inteiro não aparece para você, é porque o seu perfil não dá acesso a nenhuma tela dele.

| Grupo | O que há nele |
|---|---|
| Início | Dashboard, a página inicial do painel, e o Manual |
| Cursos | Catálogo, Categorias, Cursos, Turmas, Área interna do curso, Revisões e Área acadêmica |
| Vendas | Pedidos, Inscrições, Comprovantes PIX, Cupons e Presentes |
| Certificados | Emissão e Modelos |
| Financeiro | Visão geral, Lançamentos, Contas a pagar e a receber, Recorrentes, Orçamento, Relatórios, regras e ajustes de repasse, contas, fornecedores, plano de contas, centros de custo, taxas, importação de vendas, conciliação bancária, retenções e RPA, fechamento, exportação para o contador, Repasses, Rateios e Professores fiscais |
| Norminha | Falas, Configurações, Inteligência artificial e Telemetria da tutora virtual dos alunos |
| Site | Páginas, Módulos da home e Menus |
| Comunicação | Avisos, E-mails e Modelos de e-mail |
| Acessos | Usuários, Permissões e Papéis e RBAC |
| Ajustes | Globais, Pagamento e Checkout rápido |

O item da tela em que você está fica destacado no menu.

> **Dica:** o grupo **Ajustes** fica por último de propósito. São configurações de sistema, que mudam raramente e afetam o site inteiro.

## O painel inicial (Dashboard)

O **Dashboard** é a primeira tela depois do login e também abre quando você clica no nome da marca, no alto do menu. Ele reúne um resumo do que está acontecendo no portal e atalhos para as tarefas mais comuns.

O painel tem quatro blocos. Cada um só aparece para quem tem acesso à área:

| Bloco | O que mostra |
|---|---|
| Precisa da sua atenção | As pendências que pedem ação, com a quantidade de cada uma: comprovantes PIX, pedidos pendentes, avaliações para corrigir, certificados para emitir, contas vencidas, vendas sem lançamento, categorias acima do orçamento e extrato para conciliar. As urgentes, com a faixa vermelha, vêm primeiro. Clique para ir direto à tela. |
| Dinheiro da empresa | Saldo em caixa, receitas, despesas e resultado do mês, o que vence nos próximos 7 dias e o gráfico de receitas e despesas dos últimos 12 meses. Passe o mouse num mês para ver os valores, ou clique em **Ver tabela**. Só para quem vê o financeiro. |
| Vendas | Vendas do dia, da semana e do mês, inscrições ativas, novos usuários e os cursos mais vendidos no período escolhido em **Período**. Só para quem vê pedidos. |
| Atalhos | Caminhos rápidos para as telas mais usadas da sua área. |

> **Dica:** os números do bloco Dinheiro da empresa contam só lançamentos realizados, pela competência. Uma conta prevista entra quando é paga.

Use o painel como ponto de partida do dia: resolva as pendências e, para qualquer detalhe, entre na tela correspondente.

## Listas, filtros e ações

A maioria das telas abre com uma **lista** (tabela) dos registros cadastrados. Em geral você encontra:

- **Filtros** no topo, como **Busca**, **Status** ou **Perfil**. Preencha e clique em **Filtrar**. Para voltar à lista completa, clique em **Limpar filtros**.
- **Colunas clicáveis**: em várias listas, clicar no título da coluna ordena a tabela por ela; clicar de novo inverte a ordem.
- **Ações** na última coluna, como **Ver**, **Editar** e **Excluir** ou **Lixeira**.
- Um botão no alto para criar um registro novo, como **Novo usuário** ou **Nova página**.

## Como funcionam os formulários

Os formulários de cadastro e edição terminam com um conjunto padrão de botões. Nem toda tela mostra todos eles, mas o comportamento é sempre o mesmo:

| Botão | O que faz |
|---|---|
| **Salvar** | Grava e continua na mesma tela, já no modo de edição. Use quando ainda vai ajustar alguma coisa. |
| **Salvar e novo** | Grava e abre um formulário em branco para o próximo cadastro. Útil para cadastrar vários itens em sequência. |
| **Salvar e sair** | Grava e volta para a lista. |
| **Salvar como cópia** | Grava as alterações e cria um novo registro a partir deste. Só aparece nas telas que permitem duplicar, como Páginas. |
| **Cancelar** | Volta sem gravar nada. |

> **Importante:** **Cancelar** descarta o que você digitou desde o último salvamento. Se tiver dúvida, use **Salvar** antes de sair da tela.

Algumas telas têm um único botão com nome próprio, como **Salvar configurações** ou **Salvar permissões**. Nesses casos, o botão apenas grava e mantém você na tela.

### Campos obrigatórios

Campos obrigatórios não deixam o formulário ser enviado em branco: o navegador destaca o campo e pede que você o preencha.

## Mensagens de sucesso e de erro

Depois de salvar, o sistema mostra uma mensagem no alto da tela:

- **Mensagem de sucesso**: confirma o que foi feito, por exemplo, que o registro foi salvo.
- **Mensagem de erro**: explica o que impediu a gravação, como um e-mail já cadastrado ou uma rota inválida.

Quando há erro de preenchimento, você **continua na mesma tela** e o que você digitou é mantido. Corrija o campo indicado e salve de novo, sem precisar digitar tudo outra vez.

Se acontecer um erro inesperado do sistema em uma tela do admin, você é levado de volta ao **Dashboard** com uma mensagem de erro. O problema fica registrado para a equipe técnica. Anote a tela e o que você estava fazendo e repasse essa informação ao suporte técnico.

## Ações que pedem confirmação

Algumas ações não podem ser desfeitas com facilidade. Antes de executá-las, o sistema pede uma confirmação:

- **Exclusões** pedem uma **justificativa**. Sem ela, nada é excluído. O que é excluído vai para a lixeira, com o registro de quem excluiu e quando. Veja [Lixeira, auditoria e histórico](/admin/manual/lixeira-auditoria).
- **Ações críticas**, como excluir ou reabrir um pedido ou reenviar um e-mail, abrem uma caixa pedindo que você **digite uma palavra**, como `EXCLUIR`, `REABRIR` ou `REENVIAR`. Se a palavra não for digitada exatamente, a ação é cancelada.

> **Atenção:** a confirmação existe para você parar e conferir. Leia a pergunta da caixa antes de digitar a palavra.

## Problemas comuns

### Não encontro uma tela no menu

O seu perfil não tem permissão para ela. Peça a quem administra os acessos para revisar o seu perfil em [Acessos > Usuários](/admin/usuarios).

### Abri um link e apareceu "acesso negado"

O endereço existe, mas o seu perfil não tem a permissão exigida por essa tela. Isso também vale para ações: às vezes você pode **ver** uma lista, mas não pode **criar, editar ou excluir** nela.

### Salvei e a tela voltou com os campos preenchidos

Houve um erro de validação. Leia a mensagem no alto da tela, corrija o campo indicado e salve novamente.

### Fui jogado para a tela de login no meio do trabalho

A sua sessão expirou. Entre de novo. O que não tinha sido salvo antes da expiração precisa ser digitado outra vez.

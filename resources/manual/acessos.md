# Usuários, perfis e permissões

Este capítulo explica como cadastrar pessoas, como dar a cada uma o acesso certo e como funcionam o login, o bloqueio por tentativas, a recuperação de senha e o login com Google.

## Como o controle de acesso funciona

O acesso é montado em três peças:

- **Usuário**: a pessoa, com nome, e-mail, CPF e senha. Alunos, professores e equipe são todos usuários.
- **Perfil** (também chamado de **papel**): um grupo de acesso, como Financeiro ou Professor. Um usuário pode ter mais de um perfil.
- **Permissão**: o direito de fazer uma coisa específica, como **Ver financeiro** ou **Gerenciar financeiro**. As permissões são dadas ao perfil, nunca direto ao usuário.

O que a pessoa pode fazer é a **soma** das permissões de todos os perfis dela. Para mudar o acesso de alguém, você tem dois caminhos: trocar os perfis da pessoa ou mudar as permissões de um perfil. Lembre que mudar um perfil afeta **todos** os usuários que têm esse perfil.

> **Importante:** quase toda área tem duas permissões: uma de **ver** e outra de **gerenciar**. Quem só pode ver consegue abrir a lista, mas não consegue criar, editar nem excluir.

## Perfis que já vêm no sistema

| Perfil | Para quem é |
|---|---|
| Superadmin | Dono ou responsável geral. Tem acesso total, a todas as telas e ações, sem precisar de permissões marcadas. |
| Atendimento | Equipe de atendimento e suporte operacional. |
| Financeiro | Gestão financeira e conciliação. |
| Conteúdo | Gestão de cursos e conteúdos. |
| Marketing | Operação de marketing e comunicação. |
| Professor | Professores dos cursos, com acesso restrito à área do professor. |
| Revisor | Especialistas externos que leem os cursos e registram apontamentos, sem poder alterar nada. |

Os perfis que vêm no sistema **não podem ser excluídos**. Você pode criar perfis próprios, como "Secretaria", com a combinação de permissões que quiser.

> **Atenção:** dê o perfil **Superadmin** só a quem realmente precisa de acesso total. Ele ignora todas as restrições de permissão.

## Usuários

Fica em **Acessos > Usuários** ([abrir](/admin/usuarios)). Para ver a lista, é preciso a permissão de ver usuários; para criar, editar ou inativar, a de gerenciar usuários.

A lista mostra ID, Nome, E-mail, CPF, Perfil e Status. Use os filtros **Busca** (nome, e-mail ou CPF), **Status** e **Perfil** para encontrar alguém.

### Como cadastrar um usuário

1. Clique em **Novo usuário**.
2. Preencha **Nome**, **E-mail** e **CPF**. E-mail e CPF não podem se repetir: cada pessoa tem um único cadastro.
3. Se quiser, informe **WhatsApp**, **Estado (UF)** e **Cidade**. A lista de cidades carrega depois que você escolhe o estado.
4. Escolha o **Status**: **Ativo**, **Inativo** ou **Bloqueado**. Só quem está **Ativo** consegue entrar.
5. Defina uma **Senha** inicial.
6. Marque os perfis da pessoa nas caixas no fim do formulário.
7. Clique em um dos botões de salvar.

### Como editar um usuário

1. Na lista, clique no nome da pessoa.
2. Altere o que precisar. No campo **Senha (deixe em branco para manter)**, deixe vazio para não trocar a senha atual.
3. Marque ou desmarque perfis e salve.

> **Dica:** contas criadas pelo login com Google podem estar sem CPF. Nesse caso, o campo CPF fica opcional e aparece o aviso de que os certificados do aluno ficam retidos até o CPF ser informado. Você pode preencher o CPF aqui se o aluno pedir.

### Como inativar um usuário

1. Na lista, clique em **Inativar** na linha da pessoa.
2. Informe a **justificativa**. Ela é obrigatória.
3. O usuário deixa de conseguir entrar e vai para a seção **Usuários inativos**, no fim da tela, com a justificativa, quem inativou e quando.

## Permissões e papéis

Fica em **Acessos > Permissões** ([abrir](/admin/permissoes)). A tela tem duas tabelas: **Papéis** (os perfis, com o número de permissões de cada um) e **Permissões** (a lista de todas as permissões, agrupadas por módulo).

### Como mudar as permissões de um perfil

1. Na tabela **Papéis**, clique em **Editar** no perfil desejado.
2. A tela mostra todas as permissões, com as atuais **já marcadas**.
3. Marque o que quer conceder e desmarque o que quer retirar.
4. Salve.

### Como criar um perfil novo

1. Clique em **Novo papel**.
2. Preencha **Nome**, **Slug** (identificador curto, sem espaços, como `secretaria`), **Descrição** e **Status**.
3. Marque as permissões e salve.
4. Depois, vá em [Usuários](/admin/usuarios) e marque o novo perfil nas pessoas certas.

> **Atenção:** o botão **Nova permissão** cria uma permissão nova no cadastro, mas o sistema só verifica as permissões que foram previstas no código das telas. Uma permissão criada aqui não protege nem libera nenhuma tela sozinha. No dia a dia, use apenas as permissões que já existem.

Para excluir um perfil criado por vocês, clique em **Excluir** e informe a justificativa.

## Papéis e RBAC

Fica em **Acessos > Papéis e RBAC** ([abrir](/admin/rbac)). É uma visão geral: mostra quantos perfis ativos, permissões e módulos existem, a tabela de perfis com suas permissões e atalhos para as **Configurações de segurança**.

Ela também tem dois formulários rápidos:

- **Atribuir permissões a perfil**: escolha o perfil e marque as permissões.
- **Atribuir perfis a usuário**: informe o **ID do usuário** (o número da primeira coluna da lista de usuários) e marque os perfis.

> **Atenção:** nesses dois formulários, as caixas começam **desmarcadas** e o que você salva **substitui** tudo o que existia. Se você marcar só uma permissão, o perfil fica só com ela. Para ajustes do dia a dia, prefira editar o perfil em [Permissões](/admin/permissoes) ou o usuário em [Usuários](/admin/usuarios), onde as caixas já vêm marcadas com o acesso atual.

## O que o professor enxerga

O professor entra na **área do professor**, não no painel administrativo. Lá ele vê **apenas os cursos e turmas a que está vinculado**. Para vincular um professor a um curso, marque o nome dele em **Professores responsáveis** no cadastro do curso, em [Cursos](/admin/cursos).

O professor **nunca** vê os comprovantes PIX enviados pelos alunos, nem os dados financeiros do portal.

## O que o revisor enxerga

O revisor é um especialista (advogado, professor da área, revisor técnico) que lê o conteúdo e registra apontamentos por escrito. Ele entra numa área própria e vê:

- apenas os cursos **atribuídos a ele como revisor** (o vínculo de professor não vale como vínculo de revisor);
- o conteúdo das aulas e as questões, **com o gabarito**, porque é isso que ele precisa julgar.

Ele **não consegue alterar nada**: só registra apontamentos com uma gravidade (erro, impreciso, sugestão ou dúvida). Os apontamentos chegam em [Cursos > Revisões](/admin/revisoes), onde a equipe aceita, recusa ou marca como resolvido. Recusar exige uma resposta, que fica visível para o revisor.

## Login, bloqueio e recuperação de senha

### Login por e-mail ou CPF

Por padrão, qualquer pessoa entra com o **e-mail ou o CPF** e a senha. Isso pode ser mudado em **Ajustes > Globais > Segurança** ([abrir](/admin/configuracoes-globais/seguranca)), no campo **Política de login**: **E-mail e CPF**, **Apenas e-mail** ou **Apenas CPF**.

### Bloqueio após tentativas

Depois de várias senhas erradas seguidas, a conta fica **bloqueada temporariamente**. O padrão é bloquear após **5 tentativas** por **15 minutos**. Os dois números podem ser ajustados na mesma tela de segurança, nos campos **Máximo de tentativas de login** e **Tempo de bloqueio (min)**.

O bloqueio acaba sozinho quando o tempo termina. Se a pessoa redefinir a senha pelo "esqueci minha senha", o bloqueio e a contagem de tentativas são zerados na hora.

> **Dica:** o status **Bloqueado** do cadastro do usuário é outra coisa: é um bloqueio manual, que só termina quando alguém muda o status para **Ativo**.

### Recuperação de senha

Na tela de login, a pessoa clica em "esqueci minha senha" e recebe um e-mail com um link para criar uma senha nova. O link vale por **60 minutos**. Depois disso, é preciso pedir outro. A validade pode ser ajustada em **Validade do reset de senha (min)**, na tela de segurança.

## Login com Google

Quando está ligado no servidor, o botão **Entrar com Google** aparece nas telas de login e cadastro, para todos os perfis. Ele funciona assim:

- **Conta que já usa o Google** entra direto.
- **Conta existente com o mesmo e-mail** (verificado no Google) é ligada automaticamente. A pessoa recebe um e-mail avisando, e o vínculo fica registrado na auditoria.
- **Pessoa nova** vira aluno **sem senha e sem CPF** e é convidada a completar o cadastro. Enquanto não informar o CPF, a área do aluno mostra o aviso de CPF pendente.

> **Importante:** o certificado de um aluno sem CPF **fica retido** quando a secretaria emite. A lista fica em [Certificados aguardando CPF](/admin/certificados/retidos). Assim que o CPF é informado, os certificados retidos são emitidos automaticamente.

O próprio aluno pode desfazer o vínculo com o Google na página da conta dele.

## Problemas comuns

### A pessoa diz que a senha está certa, mas não entra

Confira, nesta ordem: se o **Status** do cadastro é **Ativo**; se ela está tentando entrar com e-mail ou CPF conforme a **Política de login**; e se a conta não está em bloqueio temporário por tentativas. Nesse último caso, peça para esperar o tempo de bloqueio ou usar a recuperação de senha.

### Dei um perfil e a pessoa ainda não vê a tela

Confira se o perfil tem a permissão daquela tela em [Permissões](/admin/permissoes). Lembre que algumas telas pedem a permissão de **gerenciar**, e não só a de ver, para criar ou editar.

### Não consigo cadastrar: "e-mail ou CPF já existe"

A pessoa já tem cadastro, talvez como aluna. Procure-a pela **Busca** e acrescente o perfil no cadastro existente, em vez de criar outro.

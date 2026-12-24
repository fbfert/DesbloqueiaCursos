# Admin: manual, assistente de IA e novo painel inicial — desenho

Data: 24/12/2026 · Aprovado pelo responsável na conversa de 24/12/2026 ("Sim, pode seguir com ele").

## Intenção

O responsável quer administrar a empresa mais rápido: perguntar e pedir em vez de
navegar por várias telas, ter um manual de referência do backoffice e abrir o admin
num painel que mostre de cara o estado do negócio (inclusive o financeiro gerencial
novo, que o painel atual ignora).

São três entregas, nesta ordem (o manual alimenta o assistente nas perguntas "como faço…"):

1. Manual do admin.
2. Novo painel inicial (`/admin/dashboard`).
3. Assistente de IA em chat lateral.

## Objetivos

- **Manual:** página `/admin/manual` dentro do admin, com busca e um capítulo por área
  (cursos e eventos, turmas, área do curso/conteúdo, pedidos e checkout, PIX, cupons,
  certificados, e-mails, financeiro gerencial, repasses, usuários e permissões,
  frontend/menus, configurações, Norminha). Cada tela relevante do admin ganha um
  link "?" para o seu capítulo.
- **Painel:** no topo, saldo em caixa, receita e despesa do mês, resultado do mês e
  contas a vencer em 7 dias. Abaixo, pendências acionáveis (PIX a aprovar, avaliações
  a corrigir, linhas de conciliação pendentes, contas vencidas, pedidos sem lançamento),
  gráfico de receita × despesa dos últimos 12 meses e cursos mais vendidos.
- **Assistente:** botão fixo em todas as telas do admin que abre um painel lateral de
  chat. Pedidos típicos: cadastrar um lançamento, consultar dados ("alunos da turma X",
  "pedidos de hoje"), resumos e estatísticas ("resultado de novembro", "vendas por curso
  no trimestre"), e dúvidas de uso respondidas a partir do manual.

## Não-objetivos

- O assistente não executa SQL livre nem lê tabelas arbitrárias.
- Não substitui as telas: toda gravação continua passando pelos Services existentes.
- Não é para alunos nem professores (só backoffice); a Norminha do aluno não muda.
- Sem streaming na primeira versão (resposta inteira por requisição, com indicador
  "pensando…").

## Anti-objetivos (seria fracasso mesmo funcionando)

- Gravar algo sem o administrador ter visto e confirmado.
- Mostrar a um usuário dado que a permissão dele não deixa ver na tela equivalente.
- Mandar CPF, e-mail, telefone ou comprovante de aluno à OpenAI.
- Estourar o gasto com IA sem freio.
- Quebrar telas do admin (o `ErrorHandler` transforma aviso em 500).

## Restrições

- PHP 8.2/8.3/8.4, sem Composer; MySQL 5.7/MariaDB; migrations numeradas e
  idempotentes. A próxima livre é **094** (085 existe duas vezes em produção:
  financeiro e quiz-modo-cebraspe, da outra sessão).
- Texto da interface em PT-BR com acentuação.
- Produção é uma cópia git viva com trabalho de outra sessão: o deploy é por merge
  no servidor, não pelo `deploy_vps.sh`.
- Fluxo OpenSpec do projeto: uma mudança por entrega.

## Abordagens consideradas

1. **Reaproveitar a integração OpenAI da Norminha (escolhida).** `OpenAIService` já fala
   com a Responses API com chamadas de função; chave e modelo ficam cifrados no banco
   (`NorminhaCredenciais`, tela `/admin/tutor-norminha/ia`); há teto mensal de gasto
   (`NorminhaCustoService`). Custo de integração quase zero e uma só chave para cuidar.
2. **Integração nova com a API da Anthropic.** Modelos bons em ferramentas, mas exigiria
   cliente HTTP novo, segunda chave, segundo controle de custo, sem ganho para o caso.
3. **Assistente sem IA (comandos fixos/atalhos).** Previsível e barato, mas não entende
   pedidos em linguagem natural, que é o que o responsável pediu.

Para o manual: página dentro do admin (escolhida) em vez de PDF ou só Markdown em `docs/`,
porque precisa de busca, link contextual "?" e ser lido pelo assistente.

## Como (decisões tomadas)

### Manual
- Conteúdo em arquivos Markdown versionados em `resources/manual/<capitulo>.md`,
  renderizados por um parser Markdown mínimo próprio (sem dependência), com sumário,
  busca no lado do cliente e âncoras por seção.
- Permissão de leitura: qualquer usuário com acesso ao admin. Capítulos de áreas que o
  usuário não acessa aparecem com aviso "sua conta não tem acesso a esta área".
- O texto é escrito a partir do código e das telas reais (rotas, botões, regras de
  negócio do CLAUDE.md e dos docs existentes, como `docs/financeiro-gerencial.md`).

### Painel
- Reescrever `resources/views/admin/dashboard/index.php` e a montagem de dados em
  `DashboardService::adminDashboard`, reaproveitando os serviços do financeiro
  (relatórios, contas a pagar e receber, conciliação, orçamento).
- Cada bloco respeita permissão: os números financeiros só para `financeiro.ver`;
  usuário sem permissão vê só os blocos da sua área.
- O gráfico é SVG próprio (sem biblioteca), seguindo o skill de visualização de dados
  (cores validadas, tooltip, tabela alternativa).
- Mantém os filtros de período existentes onde fizerem sentido.

### Assistente
- **Interface:** botão fixo no canto do `_shell.php` do admin; painel lateral direito
  (largura ~400px, tela cheia no celular) com histórico da conversa, campo de texto,
  sugestões de pedidos e indicador "pensando…". A conversa da sessão sobrevive à troca
  de página (guardada no banco e recarregada).
- **Ferramentas fixas** (cada uma é um método de um `AssistenteAdminToolsService`, com
  esquema JSON e checagem de permissão RBAC igual à da tela equivalente). Primeira leva:
  - leitura: resumo financeiro de um período (DRE resumida, saldo por conta),
    contas a pagar/receber vencidas e a vencer, buscar lançamentos, vendas e receita por
    curso/período, buscar pedido (por número ou nome), alunos de uma turma (contagem e
    nomes, sem contato), indicadores gerais (alunos, inscrições, pedidos por status),
    pendências (PIX, avaliações, conciliação), listar cursos/turmas, categorias,
    contas e centros de custo do financeiro, buscar no manual.
  - escrita (sempre com confirmação): cadastrar lançamento (despesa/receita, realizado
    ou previsto), e baixar uma conta a pagar/receber.
- **Confirmação de escrita:** a ferramenta de escrita não grava; devolve uma *proposta*
  guardada no servidor com id. O painel mostra um cartão com os campos (valor, data,
  conta, categoria, descrição…) e os botões "Confirmar" e "Cancelar". Só o clique do
  administrador, numa rota POST com CSRF, executa o Service real (`FinanceiroGerencialService`
  / `ContasPagarReceberService`). A proposta expira em 30 minutos e só pode ser
  confirmada pelo mesmo usuário.
- **Privacidade:** as ferramentas nunca devolvem CPF, e-mail, telefone, endereço nem
  comprovantes; nomes de alunos só onde a tela equivalente mostra. O prompt diz isso e a
  camada de ferramentas garante (lista branca de campos por ferramenta).
- **Custo:** usa o teto mensal existente, somando o gasto do assistente ao da Norminha;
  registra tokens por mensagem. Se a IA estiver desligada ou o teto for atingido, o
  painel mostra a mensagem e não chama a OpenAI.
- **Auditoria:** toda escrita confirmada vai para `AuditService` com origem
  "assistente"; cada chamada de ferramenta fica registrada na mensagem (nome e
  argumentos, sem o resultado bruto).
- **Permissão de uso:** nova permissão `assistente.usar`, concedida por padrão ao perfil
  de super admin; os demais perfis recebem pela tela de permissões.
- **Dados novos (migration 094):** `assistente_conversas`, `assistente_mensagens`
  (papel, texto, ferramentas chamadas, tokens, modelo, custo) e
  `assistente_propostas` (usuário, ferramenta, payload JSON, status, expira_em,
  resultado). Permissão `assistente.usar` semeada.

## Deixado para quem implementar

- O texto exato de cada capítulo do manual e a ordem das seções.
- A lista final de campos de cada ferramenta, desde que respeite as listas brancas
  e as permissões acima.
- O layout fino do painel e do chat, seguindo o visual atual do admin.
- Limites de ciclos de ferramenta por pergunta (a Norminha usa `MAX_CICLOS`) e tamanho
  do histórico enviado.

## Decisões após a revisão do desenho (minhas, para o responsável conferir)

1. **Interruptor e teto próprios.** O assistente tem liga/desliga e teto mensal em US$
   separados dos da Norminha, configurados numa seção nova da tela `/admin/tutor-norminha/ia`
   (mesma chave e modelo). Assim o uso no admin não desliga a Norminha dos alunos. O gasto
   do assistente é somado de `assistente_mensagens`.
2. **Dados privados.** Nunca saem para a OpenAI: CPF/CNPJ, e-mail, telefone, endereço,
   dados bancários/PIX, comprovantes e dados fiscais (NIT, RPA) de qualquer pessoa — aluno,
   professor, fornecedor ou pagador. Nomes de pessoas podem sair quando a tela
   equivalente os mostra ao usuário (necessário para "pedido do fulano", "repasse da
   professora X"). Descrições livres de lançamentos passam por um filtro que mascara
   sequências com formato de CPF, CNPJ, e-mail e telefone.
3. **Super admin** é o perfil de slug `superadmin` (`RbacService::isSuperAdmin`); a
   migration 094 dá `assistente.usar` a ele.
4. **Painel sem financeiro.** Quem não tem `financeiro.ver` continua vendo os blocos
   operacionais atuais (resumo rápido, ações prioritárias, atalhos, top cursos) e as
   pendências da sua área; o painel é estendido, não esvaziado.
5. **Repasses por professor.** As ferramentas só devolvem valores de repasse e
   resultados por pessoa a quem tem `financeiro.ver`, como as telas.

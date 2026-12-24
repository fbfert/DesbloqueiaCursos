# Configurações globais

Este capítulo explica a tela **Ajustes > Globais** e suas cinco seções: Institucional, Certificados, Frontend, Financeiro e Segurança. São regras que valem para o portal inteiro.

## Para que serve e quem tem acesso

As configurações globais definem os dados da empresa, as regras de certificados, alguns ajustes do site, as regras financeiras gerais e a política de login.

- Fica em **Ajustes > Globais** ([abrir](/admin/configuracoes-globais)).
- Para **ver**, é preciso a permissão de ver configurações globais. Para **salvar**, a de gerenciar configurações globais.

> **Atenção:** uma alteração aqui afeta todos os alunos, professores e a equipe ao mesmo tempo. Mude um item por vez e confira o resultado no site antes de mexer no próximo.

No alto da tela há os atalhos **Certificados**, **Frontend**, **Financeiro** e **Segurança**. A página que abre primeiro é a seção **Institucional**. Cada seção tem os seus próprios botões de salvar e só grava o que está nela.

O grupo **Ajustes** do menu tem ainda as telas **Pagamento** (gateway de pagamento online) e **Checkout rápido**. Elas não fazem parte das configurações globais e têm telas próprias.

## Institucional

É a página inicial de **Ajustes > Globais**. Guarda os dados da empresa e os endereços de e-mail usados pelo sistema.

| Campo | Para que serve |
|---|---|
| Nome fantasia, Razão social, CNPJ, Cidade, UF, Telefone | Dados da empresa, usados em documentos e certificados. |
| E-mail institucional | Contato geral da instituição. |
| E-mail financeiro | Recebe os avisos de comprovante PIX enviado por alunos. |
| E-mail suporte | Endereço de suporte informado nos e-mails enviados aos alunos. |
| E-mail certificados | Contato da área de certificados. |
| E-mail avaliador pedagógico (trabalhos) | Recebe um aviso sempre que um aluno envia uma avaliação textual que precisa de correção. |
| Logo | A logo da instituição. Também é usada nos certificados quando o modelo não tem imagem própria. |
| Favicon do site | O ícone que aparece na aba do navegador. |

### Como trocar a logo ou o favicon

1. Em **Enviar nova logo**, escolha um arquivo JPG, PNG, WEBP ou GIF. O ideal é PNG com fundo transparente.
2. Em **Enviar novo favicon**, escolha um arquivo ICO ou PNG de até 1 MB.
3. Salve. A pré-visualização mostra a imagem que está valendo.

> **Dica:** se o e-mail financeiro ou o do avaliador pedagógico estiver vazio, os avisos correspondentes não têm para onde ir. Mantenha esses dois campos sempre preenchidos.

## Certificados

Fica em **Ajustes > Globais > Certificados** ([abrir](/admin/configuracoes-globais/certificados)). Define as regras gerais de emissão, o que aparece no certificado e na página pública de validação.

> **Importante:** as mudanças valem para as **próximas** emissões. Certificados já emitidos seguem a regra de preservação do sistema.

As seções da tela são:

- **Status geral**: **Habilitar módulo de certificados** (desligado, nenhum certificado pode ser emitido); **Permitir emissão de certificados** (bloqueia emissões individuais, manuais e em lote); **Modo de emissão** (**Manual**, **Automática após conclusão** ou **Manual com pré-validação automática**); e o que o aluno pode fazer: ver certificados na área dele, baixar o PDF, pedir reemissão e ver o botão de validação pública.
- **Permissões de emissão**: as exigências para emitir, como inscrição ativa ou concluída, pagamento aprovado, presença mínima (com o percentual), conclusão de aulas e módulos (com o percentual), aprovação em avaliação (com a nota mínima) e entrega de atividades. Aqui também se liga a **emissão excepcional com pendências administrativas**, que exige justificativa e fica registrada na auditoria.
- **Dados exibidos**: o que sai impresso no certificado (nome e documento do aluno, curso, turma, carga horária, datas, código, QR Code, professor, CNPJ, local de emissão e outros).
- **Validação pública e código**: liga ou desliga a página pública de validação, escolhe o que ela mostra e define o **Formato do código** (**Alfanumérico**, **Prefixo + ano + sequencial** ou **Hash curto**), o prefixo, o tamanho mínimo e as mensagens para certificado válido, inválido ou cancelado.
- **Código e aparência**: título padrão, **Template padrão global**, orientação (**Paisagem** ou **Retrato**), papel (**A4** ou **Carta**), margens, imagem de fundo, logo e posição do QR Code.
- **Assinaturas**: até três assinaturas fixas (nome, cargo e imagem), além da assinatura do professor responsável e do coordenador do curso.
- **Reemissão e auditoria**: segunda via, cancelamento (com motivo obrigatório, se marcado) e o que fica registrado em cada emissão.
- **Textos padrão**: texto do certificado, rodapé e texto de validação.

Os modelos visuais de certificado ficam em [Certificados > Modelos](/admin/certificados/templates). O botão **Gerenciar templates de certificados** leva até lá.

## Frontend

Fica em **Ajustes > Globais > Frontend** ([abrir](/admin/configuracoes-globais/frontend)).

O que vale para o site atual são as quantidades da capa:

- **Quantidade de destaques na capa**: quantos cursos em destaque aparecem na home. Faixa recomendada de 1 a 12; o padrão é 6.
- **Quantidade de categorias na capa**: quantas categorias aparecem na home. Mesma faixa e mesmo padrão.

> **Atenção:** os campos **Template do frontend**, **Espaçamento entre cards do frontend**, **Espaçamento vertical entre seções do frontend**, **Cor primária**, **Cor secundária**, **Logo**, **Banner** e **Descrição da home** eram usados pelos visuais antigos. O site hoje tem um visual único (o "caderno"), e mudar esses campos não altera a aparência dele.

Para escolher quais cursos aparecem em destaque, marque a opção **Destaque** no cadastro de cada curso, em [Cursos](/admin/cursos).

## Financeiro

Fica em **Ajustes > Globais > Financeiro** ([abrir](/admin/configuracoes-globais/financeiro)).

| Campo | Para que serve |
|---|---|
| Data de corte financeira | Data de referência do financeiro. |
| Percentual máximo de rateio | Teto da parte de uma venda que pode ir para professores e parceiros. Nunca pode passar de **75%**. |
| Observação de repasse | Texto livre de orientação sobre os repasses. |
| Conta que recebe o PIX manual | Conta financeira onde entram automaticamente as vendas pagas por PIX com comprovante. |
| Conta do AbacatePay | Conta financeira onde entram as vendas pagas pelo pagamento online. |
| Conta padrão para pagar repasses | Conta sugerida para a saída do dinheiro quando um repasse é pago. |

As contas financeiras são cadastradas em [Financeiro > Contas](/admin/financeiro/contas). Os três campos de conta são obrigatórios.

### Rateio sobre o valor líquido de taxas

O rateio é sempre calculado sobre o **valor líquido recebido**, com o teto de 75%. A caixa **Descontar as taxas dos meios de pagamento no rateio** vai além: a partir da competência (mês) informada em **A partir da competência**, a base do rateio de cada venda passa a ser o valor recebido **menos a taxa do meio de pagamento**, conforme a tabela de [Taxas de pagamento](/admin/financeiro/taxas).

> **Atenção:** ligar essa opção muda o valor pago aos professores. Competências já apuradas não mudam, e o teto de 75% continua valendo. Combine a data com a equipe financeira e com os professores antes de ligar.

## Segurança

Fica em **Ajustes > Globais > Segurança** ([abrir](/admin/configuracoes-globais/seguranca)).

| Campo | Padrão | O que faz |
|---|---|---|
| Política de login | E-mail e CPF | Define se a pessoa entra com **E-mail e CPF** (qualquer um dos dois), **Apenas e-mail** ou **Apenas CPF**. |
| Validade do reset de senha (min) | 60 | Por quantos minutos vale o link de redefinição de senha enviado por e-mail. |
| Máximo de tentativas de login | 5 | Quantas senhas erradas seguidas bloqueiam a conta temporariamente. |
| Tempo de bloqueio (min) | 15 | Quanto tempo dura esse bloqueio. |

### Recuperação de pedidos incompletos

Na mesma tela fica a recuperação automática de pedidos que o aluno começou e não terminou:

- **Ativar recuperação automática por Cron**: liga o envio automático dos lembretes. A régua manda mensagens depois de 24 horas, 3 dias, 7 dias e 20 dias, sem repetir envios.
- **Limite de pedidos processados por execução**: quantos pedidos são tratados em cada rodada (padrão 50).

> **Importante:** o envio automático depende de uma tarefa agendada no servidor. Se a caixa estiver ligada e os lembretes não saírem, peça à equipe técnica para conferir o agendamento. Os lembretes também podem ser enviados à mão em [Recuperação de pedidos incompletos](/admin/pedidos/recuperacao).

## Problemas comuns

### Erro "O rateio máximo não pode ultrapassar 75%"

O teto é uma regra fixa do negócio. Informe um valor entre 0 e 75.

### Mudei a cor ou o banner e o site não mudou

Esses campos são dos visuais antigos e não afetam o visual atual. Veja a seção Frontend acima.

### Ninguém recebe o aviso de comprovante PIX

Confira se o **E-mail financeiro** está preenchido na seção Institucional. Depois, veja se o envio aparece em [Comunicação > E-mails](/admin/emails).

### Mudei a política de login e agora alguém não entra

Com **Apenas e-mail**, quem digita o CPF não consegue entrar, e com **Apenas CPF** acontece o contrário. Avise a equipe e os alunos antes de mudar essa opção.

# Norminha (tutora de IA dos alunos)

Este capítulo explica as quatro telas do grupo **Norminha**: as falas que ela mostra em cada página, onde ela aparece, a inteligência artificial (chave, modelo e teto de gasto) e a telemetria das conversas.

## O que é a Norminha

A Norminha é a tutora virtual do site. Ela aparece como um avatar no canto da tela e ajuda o visitante e o aluno de duas formas:

- **Falas cadastradas**: mensagens curtas, com áudio opcional, que você escreve para cada página do site (por exemplo, uma boas-vindas na home ou uma orientação na finalização da compra).
- **Chat**: o aluno faz perguntas. Sem IA, ela responde só o que o sistema sabe com certeza (progresso, onde parou, próximo passo, certificado) e admite quando não sabe. Com a IA ligada, ela também explica o conteúdo das aulas.

Para visitantes sem conta, ela oferece atalhos de ajuda para cadastro, login, escolha de curso e compra, sem acessar dado de nenhum aluno.

## Onde fica e quem tem acesso

| Tela | Onde fica | Para ver | Para alterar |
|---|---|---|---|
| Falas | Norminha > Falas | ver conteúdo | gerenciar conteúdo |
| Configurações | Norminha > Configurações | ver conteúdo | gerenciar conteúdo |
| Inteligência artificial | Norminha > Inteligência artificial | ver conteúdo | gerenciar conteúdo |
| Telemetria | Norminha > Telemetria | ver conteúdo | — |

## Falas

Fica em **Norminha > Falas** ([abrir](/admin/tutor-norminha)). A lista mostra ID, Título, Contexto, Rota, Curso, Módulo, Aula, Áudio e se a fala está ativa. Use os filtros **Busca**, **Contexto** e **Status** (**Ativas** ou **Inativas**) para encontrar uma fala.

### Como cadastrar uma fala

1. Clique em **Nova fala**.
2. Preencha o **Título** (para uso interno).
3. Escolha o **Contexto**, o tipo de página onde a fala aparece: Início, Institucional, Área do aluno, Cursos, Curso, Aula, Avaliação ou Finalização (o checkout).
4. Se quiser limitar a uma página específica, informe a **Rota**, sempre começando por barra. Use `*` para valer para várias páginas, como `/v2/curso*`.
5. Se a fala for de um curso, módulo ou aula específicos, informe **Curso ID**, **Módulo ID** e **Aula ID**.
6. Escolha o **Estado do avatar**: **Falando**, **Explicando**, **Atenção**, **Celebrando** ou **Em dúvida**.
7. Escreva o **Texto**. A tela mostra a contagem aproximada de caracteres. Prefira textos curtos.
8. Se tiver um áudio gravado, envie o arquivo em **Áudio** (formatos `.mp3`, `.ogg` ou `.wav`). A **URL do áudio** é preenchida sozinha depois do envio.
9. Deixe **Ativo** marcado e clique em **Salvar**.

> **Importante:** a Norminha não gera áudio sozinha. Se quiser que a fala tenha voz, grave o áudio fora do sistema e envie o arquivo.

A área **Preview da Norminha** mostra como a fala vai aparecer. Usar a prévia não salva nada.

### Como ativar ou desativar uma fala

Na lista, clique em **Desativar** (ou **Ativar**) e confirme. Desativar é a forma de tirar uma fala do ar sem perdê-la.

> **Dica:** se aparecer o aviso "Áudio cadastrado, mas arquivo não encontrado no servidor", o arquivo de som sumiu. Edite a fala e envie o áudio de novo.

## Configurações

Fica em **Norminha > Configurações** ([abrir](/admin/tutor-norminha/configuracoes)). Controla onde e como a Norminha aparece.

- **Ativação**: **Tutor Virtual ativo** liga ou desliga a Norminha no site inteiro. **Iniciar minimizado** faz ela começar fechada, só com o avatar.
- **Contextos de exibição**: **Exibir na home**, **Exibir na área do aluno**, **Exibir em cursos e aulas** e **Exibir no checkout**.
- **Comportamento**: **TTL de fechamento em horas**, o tempo (de 1 a 168 horas; padrão 24) em que ela fica fechada depois que o visitante a fecha.
- **Texto padrão do botão** e **Título padrão do card**.
- **Imagens do avatar**: envie as imagens do avatar parado e falando (JPG, PNG, WEBP ou GIF, até 5 MB). Se você não enviar nada, as imagens atuais continuam.

### Integração de IA

Esta parte da tela mostra se o servidor está pronto para usar IA e tem os ajustes do chat:

- **Tutoria com IA ativa**: desligada, a Norminha responde só com dado do sistema, sem custo por mensagem. Ligada, ela também explica o conteúdo da aula usando IA.
- **Tamanho máximo da resposta da IA (tokens)**: padrão 1200. Respostas mais longas custam mais e costumam ajudar menos.
- **Orientação complementar para a IA (opcional)**: ajuste de tom ou ênfase, como "cite a legislação quando couber", com até 1500 caracteres.
- **Limite de mensagens por 5 minutos** (padrão 20) e **Limite de mensagens por dia** (padrão 200): freios contra uso abusivo. O limite diário não pode ser menor que o de 5 minutos.

Clique em **Salvar configurações** para gravar.

> **Importante:** a orientação complementar não passa por cima das regras de segurança. Ela não consegue fazer a Norminha entregar gabarito, mostrar dado de outro aluno ou revelar as instruções internas.

> **Atenção:** se algum item da integração estiver pendente (por exemplo, sem chave), ligar a **Tutoria com IA ativa** não tem efeito. A Norminha continua respondendo só com dado do sistema.

## Inteligência artificial

Fica em **Norminha > Inteligência artificial** ([abrir](/admin/tutor-norminha/ia)). Aqui você informa a chave de acesso ao provedor de IA (OpenAI), escolhe o modelo, define o teto de gasto e acompanha o consumo.

No alto, a tela mostra a situação atual: IA ligada e configurada; pronta, mas desligada em Configurações; sem chave; ou com chave, mas sem modelo escolhido.

### Consumo do mês

Mostra o gasto do mês, dos últimos 7 dias e de hoje, com o número de respostas, quanto do teto mensal já foi usado e o custo por modelo.

### Como configurar a chave

1. Em **Chave da API**, cole a chave fornecida pela OpenAI.
2. Clique em **Salvar**.
3. Clique em **Testar a chave agora**. O teste faz uma chamada mínima ao provedor e mostra se a chave funciona, qual modelo respondeu, o tempo e o custo do teste.

> **Importante:** por segurança, a chave **nunca** volta a aparecer na tela, nem em parte. O campo sempre vem vazio. Salvar com o campo em branco **mantém** a chave atual. Para apagá-la, marque **Remover a chave guardada** e salve.

Se a tela disser que a chave vem da configuração do servidor, a chave e o modelo foram definidos pela equipe técnica e o campo daqui não tem efeito.

### Como escolher o modelo

Escolha um dos modelos da lista. Cada um mostra a faixa (Mínimo, Econômico, Equilibrado ou Avançado) e o preço por milhão de tokens de entrada, de entrada em cache e de saída. A opção **Nenhum** desliga as chamadas à IA.

> **Dica:** comece por um modelo econômico e acompanhe a telemetria. Os preços mudam com o tempo; a tela mostra a data em que foram conferidos.

### Teto de gasto mensal

Em **Limite em dólares por mês**, informe o máximo que pode ser gasto com IA no mês. Ao atingir o teto, a Norminha para de chamar a IA e volta a responder só com dado do sistema, sem mostrar erro ao aluno. Use `0` para não ter teto.

> **Atenção:** este teto é um freio do próprio portal, calculado pelo uso registrado aqui. Ele não substitui o limite de gasto configurado no painel da OpenAI, que é o único que o provedor garante. Configure os dois.

## Telemetria

Fica em **Norminha > Telemetria** ([abrir](/admin/tutor-norminha/telemetria)). Mostra como os alunos estão usando o chat. No campo **Período**, escolha os últimos 7, 14, 30, 60 ou 90 dias.

A tela mostra:

- **Números gerais**: alunos que conversaram, perguntas enviadas, perguntas por aluno ativo, conversas abertas, percentual de perguntas não resolvidas pelo sistema e bloqueios por limite de mensagens.
- **Como as respostas foram resolvidas**: quantas o sistema resolveu e quantas não resolveu.
- **O que os atalhos resolveram**: quais respostas automáticas mais foram usadas.
- **Perguntas que o sistema não resolveu**: as últimas 50 perguntas sem resposta, com o curso e a data. Clique em um curso em **Cursos com mais dúvidas** para filtrar por ele.
- **Feedback dos alunos**: o percentual de respostas que os alunos acharam úteis.

### Como usar a telemetria para decidir

Leia a lista de perguntas não resolvidas e separe-as em dois tipos:

1. **Navegação e suporte** ("como emito a segunda via?"): o melhor caminho é uma fala ou um atalho novo, que é mais barato e não arrisca resposta inventada.
2. **Conteúdo** ("não entendi este conceito"): é aqui que a IA ajuda. Ligar a IA só compensa quando a maioria das dúvidas é desse tipo.

> **Dica:** quando poucas respostas recebem voto, o percentual de feedback é só um indício, não uma medida. A própria tela avisa quando a amostra é pequena.

## Problemas comuns

### A Norminha não aparece no site

Confira em [Configurações](/admin/tutor-norminha/configuracoes) se **Tutor Virtual ativo** está ligado e se o contexto da página (home, área do aluno, cursos e aulas, checkout) está marcado.

### Liguei a IA, mas ela continua dizendo "ainda não consigo responder isso"

Veja a situação no alto da tela [Inteligência artificial](/admin/tutor-norminha/ia). As causas mais comuns são: falta de chave, nenhum modelo escolhido, **Tutoria com IA ativa** desligada em Configurações ou teto mensal atingido.

### Alunos reclamam que foram bloqueados no chat

Eles passaram do limite de mensagens. Se isso acontece no uso normal, aumente o **Limite de mensagens por 5 minutos** em Configurações. A telemetria mostra quantos alunos foram bloqueados.

# Certificados

Este capítulo explica como emitir, reemitir, cancelar e validar certificados, o que fazer com certificados retidos aguardando CPF e como montar os modelos do PDF.

## Para que serve

O certificado comprova que o aluno concluiu um curso ou evento. Cada certificado recebe um **código** alfanumérico único e um **QR Code**. Qualquer pessoa pode conferir se ele é verdadeiro na página pública de validação de certificados do site, digitando o código ou lendo o QR Code.

O certificado é sempre emitido pela equipe, nunca sozinho. Quando o aluno cumpre os critérios de conclusão, a inscrição fica **apta** e ele recebe um e-mail avisando. A emissão em si é feita nas telas deste capítulo.

## Onde fica e quem tem acesso

| Tela | Menu | Permissão necessária |
|---|---|---|
| [Certificados](/admin/certificados) | Certificados > Emissão | Ver certificados (emitir, reemitir e cancelar exige gerenciar certificados) |
| [Emissão manual](/admin/certificados/emissao-manual) | botão **Acessar emissão manual** | Gerenciar certificados |
| [Aguardando CPF](/admin/certificados/retidos) | botão **Ver retidos** | Gerenciar certificados |
| [Modelos](/admin/certificados/templates) | Certificados > Modelos | Ver certificados (criar e editar exige gerenciar certificados) |

As regras gerais (emissão ligada ou desligada, segunda via, cancelamento, emissão com pendências e o que aparece no certificado) ficam em **Ajustes > Globais**. Quando a emissão está desligada lá, todas as telas mostram o aviso "A emissão de certificados está desativada nas configurações globais."

## Quando uma inscrição fica apta

Os critérios são definidos por curso ou por turma na **Área acadêmica**. Os valores padrão são:

- progresso mínimo de 75% do curso;
- presença mínima de 75%, quando a turma exige presença;
- nota mínima de 70, quando o curso exige avaliação;
- todos os itens obrigatórios do conteúdo do curso concluídos.

A inscrição que não cumpre algum critério aparece como **Pendentes**, com os motivos em **Ver pendências**.

## A tela inicial de certificados

Em [Certificados](/admin/certificados) você vê três cartões:

- **Aptos para emissão**: quantas inscrições estão prontas, com o botão **Emitir agora**.
- **Emissão Manual**: para emitir em lote, filtrando curso, turma e aluno.
- **Aguardando CPF**: certificados retidos até o aluno informar o CPF.

Abaixo fica a lista **Certificados emitidos**, com código, participante, curso, status e data. Clique em **Abrir** para ver os detalhes ou em **Ver certificado** para abrir o PDF.

## Como emitir certificados

### Um certificado por vez

1. Clique em **Emitir agora**.
2. Escolha a **Inscrição apta** e o **Template** (modelo).
3. Clique em **Emitir**.

### Todos os cursos de um aluno

A **Emissão Rápida Individual** serve para quando um aluno pede o certificado.

1. Digite o nome, e-mail ou CPF do aluno e clique em **Buscar aluno**.
2. Clique em **Selecionar** no aluno certo.
3. Marque as inscrições aptas e ainda sem certificado.
4. Clique em **Emitir agora**.

O resultado mostra o código de cada certificado, se o e-mail ao aluno foi **Enviado** ou **Não enviado**, e os botões **Baixar PDF**, **Abrir versão online** e **Validar certificado**.

> **Atenção:** o aluno precisa ter um e-mail válido no cadastro. Sem isso a emissão é recusada até o cadastro ser corrigido.

### Em lote

1. Em **Acessar emissão manual**, filtre por **Curso**, **Turma**, aluno, **Aptidão** (**Aptos** ou **Pendentes**) e **Certificado** (**Sem certificado** ou **Com certificado**). Clique em **Filtrar**.
2. Marque as inscrições na lista **Candidatos** (até 100 por vez).
3. Em **Emissão em lote**, escolha o **Template**.
4. Clique em **Emitir certificados selecionados**.

O **Resumo da última emissão** mostra quantos foram emitidos, quantos já existiam, quantos foram bloqueados, quantos deram erro e quantos ficaram retidos aguardando CPF. O **Detalhe do processamento** mostra o resultado de cada inscrição.

### Emissão com pendências (exceção)

Em casos excepcionais, com decisão formal da coordenação, é possível emitir para quem ainda tem pendências:

1. Na emissão manual, marque **Permitir emissão com pendências por exceção administrativa**.
2. Preencha a **Justificativa administrativa obrigatória** com pelo menos 30 caracteres.
3. Emita normalmente.

O certificado fica marcado como "emitido por exceção administrativa", com a justificativa e o responsável visíveis nos detalhes.

> **Importante:** essa opção só funciona se a emissão com pendências estiver liberada em Ajustes > Globais. Mesmo com exceção, o sistema não emite se o aluno ainda tem itens obrigatórios pendentes no conteúdo do curso.

## Certificados retidos aguardando CPF

Alunos que criaram a conta pelo Google podem ainda não ter informado o CPF. Nesses casos o certificado não é emitido na hora: o pedido de emissão fica **retido**, com os parâmetros escolhidos.

- O aluno recebe um e-mail pedindo o CPF (no máximo um por dia) e vê um aviso fixo na área do aluno.
- Assim que ele informa o CPF, o certificado é emitido automaticamente, em nome de quem pediu a emissão.
- Se essa pessoa perdeu a permissão de gerenciar certificados nesse meio-tempo, a emissão falha e a falha aparece na coluna **Última falha**.

Para desistir de uma emissão retida, preencha a **Justificativa** na linha e clique em **Cancelar retenção**.

## Detalhes, reemissão, cancelamento e revogação

Ao clicar em **Abrir** num certificado, você vê os dados, o PDF (**Abrir PDF**), o link de **Validação pública**, o histórico e cada consulta feita na validação pública.

### Como reemitir

Use para corrigir um certificado (por exemplo, depois de ajustar o nome do aluno ou o modelo).

1. Em **Reemissão**, marque **Manter código atual** para que o código e o QR Code continuem os mesmos, ou desmarque para gerar um código novo.
2. Clique em **Reemitir**.

> **Dica:** mantenha o código quando o aluno já divulgou o certificado. Assim o QR Code impresso continua válido.

### Como cancelar ou revogar

Em **Cancelar ou revogar**, escreva a **Observação** (o motivo é obrigatório) e clique em **Cancelar** (digite `CANCELAR`) ou **Revogar** (digite `REVOGAR`).

Depois disso o certificado deixa de ser válido: a validação pública responde que ele não está ativo. Use **Cancelar** para um certificado emitido por engano e **Revogar** quando ele precisa ser invalidado por outro motivo. As duas ações não podem ser desfeitas.

## Modelos de certificado

Em [Certificados > Modelos](/admin/certificados/templates) ficam os modelos (templates) do PDF. A lista mostra nome, status, contexto, curso ou turma, se é o padrão e a data da última atualização, com as ações **Editar**, **Preview**, **Duplicar**, **Definir como padrão** e **Lixeira**.

### Qual modelo é usado

O sistema escolhe primeiro o modelo ligado à turma, depois o ligado ao curso e, por último, o padrão global. Use **Definir como padrão** para escolher o modelo global.

### Como criar ou editar um modelo

1. Clique em **Novo template** (ou em **Duplicar**, para partir de um existente).
2. Preencha **Nome**, **Slug / chave interna** e **Status** (**Rascunho**, **Ativo** ou **Inativo**).
3. Em **Contexto**, escolha **Global**, **Curso**, **Turma**, **Evento** ou **Livre/outro** e, se for o caso, informe o **Curso ID** ou a **Turma ID**.
4. Defina **Orientação** (**Paisagem** ou **Retrato**), **Tamanho do papel**, margens e cores.
5. Envie, se quiser, a **Imagem de fundo**, a **Logo** e a **Imagem da assinatura** (de preferência PNG com fundo transparente).
6. Escreva o **Conteúdo HTML do certificado** usando os placeholders da tabela no fim do formulário.
7. Se quiser, preencha o **HTML da segunda página** com o conteúdo programático. Vazio, o sistema monta a segunda página automaticamente.
8. Salve e use **Preview** para conferir com dados simulados.

### Placeholders mais usados

Os placeholders são trocados pelos dados reais na emissão. Copie exatamente como aparecem.

| Placeholder | O que mostra |
|---|---|
| `{aluno_nome}` | Nome completo do aluno |
| `{aluno_cpf}` | CPF do aluno |
| `{curso_nome}` | Nome do curso ou evento |
| `{curso_carga_horaria}` | Carga horária |
| `{turma_periodo}` | Período da turma |
| `{data_conclusao}` | Data de conclusão |
| `{certificado_codigo}` | Código do certificado |
| `{certificado_url_validacao}` | Endereço público de validação |
| `{certificado_qrcode}` | QR Code para a validação pública |
| `{assinatura}` | Imagem da assinatura enviada no modelo |
| `{conteudo_programatico}` | Conteúdo programático do curso |

> **Dica:** se a logo do modelo ficar vazia, o sistema usa a logo específica dos certificados e, depois, a logo institucional.

Para excluir um modelo, clique em **Lixeira**, informe a justificativa e digite `EXCLUIR`. O modelo vai para a lixeira.

## Problemas comuns

- **A inscrição não aparece como apta**: confira em **Ver pendências** qual critério falta (progresso, presença, nota ou item obrigatório do conteúdo).
- **O certificado ficou em "Aguardando CPF"**: o aluno ainda não informou o CPF. Peça para ele completar o cadastro; a emissão acontece sozinha depois.
- **Aparece "Esta inscrição já possui certificado emitido."**: use **Reemitir** na tela de detalhes do certificado em vez de emitir de novo.
- **Placeholder aparece vazio no PDF**: confira a grafia no modelo e se o dado existe no cadastro do curso, da turma ou do aluno.

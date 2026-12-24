# Financeiro gerencial

Como registrar e acompanhar todo o dinheiro que entra e sai da empresa: lançamentos, contas a pagar e a receber, orçamento, relatórios, conciliação bancária, fechamento do mês e envio ao contador. Repasses aos professores, rateios e RPA estão no capítulo "Repasses, rateios e RPA".

## Para que serve

O financeiro gerencial reúne em um só lugar as vendas do site, as taxas do meio de pagamento, os estornos, os repasses aos professores e as despesas do dia a dia. Com ele você sabe o saldo de cada conta, o resultado de cada mês e de cada curso, e manda ao contador um arquivo mensal pronto.

> **Importante:** é um financeiro **gerencial**. Ele serve para gestão e para alimentar o contador; a contabilidade oficial continua com o contador.

## Onde fica e quem tem acesso

Tudo fica no grupo **Financeiro** do menu lateral do admin.

| Permissão | O que libera |
|---|---|
| Ver financeiro | abrir as telas, filtrar, ver relatórios, baixar CSV e o pacote do contador |
| Gerenciar financeiro | criar, editar, excluir, baixar contas, conciliar, fechar e reabrir meses, importar vendas |

Se um botão de criar ou editar não aparece para você, falta a permissão de gerenciar. Peça a um administrador em Acessos > Permissões.

## Conceitos que você precisa conhecer

- **Data de caixa:** o dia em que o dinheiro realmente entrou ou saiu da conta.
- **Competência:** o mês a que o valor se refere. O aluguel de outubro pago em 5 de novembro tem data de caixa em novembro e competência em outubro.
- **Realizado:** já foi pago ou recebido. Conta no saldo e no resultado.
- **Previsto:** uma conta a pagar ou a receber em aberto. Não conta no saldo nem no resultado até ser baixada.
- **Lançamento automático:** criado pelo próprio sistema (vendas, taxas, estornos, pagamentos de repasse e baixas). Não pode ter valor, data ou conta alterados.
- **Transferência:** dinheiro que muda de uma conta da empresa para outra (por exemplo, o saque do AbacatePay para o banco). Muda os saldos das duas contas, mas não muda o resultado.

## Primeiro uso

Siga esta ordem uma única vez, quando começar a usar o financeiro. O sistema já vem com as contas **AbacatePay** e **Banco** (saldo zero), um plano de contas padrão, os centros de custo Administrativo, Marketing e Pedagógico e as taxas de pagamento zeradas.

1. Em [Contas](/admin/financeiro/contas), edite cada conta e informe o **Saldo inicial (R$)** e a **Data de abertura**: quanto havia na conta no dia em que você começa a usar o sistema. Renomeie "Banco" para o nome do banco real e cadastre outras contas, se houver (outro banco, caixa em dinheiro).
1. Em [Taxas de pagamento](/admin/financeiro/taxas), cadastre as taxas reais do contrato com o AbacatePay, uma por meio de pagamento (por exemplo, PIX a 0,99% sem valor fixo; cartão a 3,99% + R$ 0,50).
1. Em Ajustes > Globais > [Financeiro](/admin/configuracoes-globais/financeiro), confira a **Conta que recebe o PIX manual**, a **Conta do AbacatePay** e a **Conta padrão para pagar repasses**.
1. Em [Plano de contas](/admin/financeiro/categorias), peça ao contador a lista de códigos contábeis e preencha o **Código contábil** de cada categoria.
1. Em [Importar vendas](/admin/financeiro/importar-vendas), escolha a data inicial (por exemplo, 1º de janeiro ou a data combinada com o contador) e clique em **Iniciar importação**.
1. Cadastre seus [fornecedores e favorecidos](/admin/financeiro/favorecidos) e as [despesas recorrentes](/admin/financeiro/recorrencias), como aluguel e ferramentas.

> **Dica:** o passo 1 é o mais importante. Sem o saldo inicial correto, o saldo atual das contas e o fluxo de caixa ficam errados.

## Visão geral

Financeiro > [Visão geral](/admin/financeiro) é o painel do financeiro. Nele você encontra:

- os indicadores do período: **Entradas confirmadas**, **Pedidos confirmados**, **Ticket médio**, **Descontos concedidos**, **Repasses calculados**, **Líquido estimado**, **Pendências financeiras** e **Comprovantes em análise**;
- o bloco **Contas e lançamentos**, com os avisos de **A pagar vencidas**, **A pagar em 7 dias**, **A receber vencidas** e **Orçamento estourado**, cada um com link para a lista;
- o **Saldo atual** de cada conta (clique para ver os lançamentos dela) e os atalhos **Lançar despesa**, **Lançamentos** e **Exportar para o contador**;
- o gráfico **Receitas x despesas nos últimos 6 meses**, com a tabela dos números logo abaixo e o link **Ver DRE**;
- as **Pendências de estorno e contestação**: pedidos reembolsados ou contestados que ainda pedem uma decisão sobre o acesso do aluno e o ajuste do repasse;
- os **Filtros de entradas** (ano, mês, curso, turma e categoria), com as tabelas de entradas por mês, por curso/turma e os últimos pedidos confirmados, e o botão **Exportar CSV**.

As entradas confirmadas consideram os pedidos aprovados ou pagos, sem presentes nem pedidos de valor zero. A parte de apurações e perfis fiscais que aparece nesta tela é explicada no capítulo "Repasses, rateios e RPA".

## O que entra sozinho no financeiro

Você não precisa lançar as vendas. O sistema faz isto automaticamente:

| Quando acontece | O que é lançado | Categoria |
|---|---|---|
| Um pedido é confirmado (gateway, PIX manual ou aprovação manual) | uma receita por item, ligada ao curso e à turma | Venda de cursos ou Venda de eventos |
| O mesmo pedido | a despesa da taxa do meio de pagamento, pela tabela de taxas | Taxas de meios de pagamento |
| Um pedido é reembolsado | o estorno de cada receita, na data do reembolso | Estornos e reembolsos |
| Um pagamento de repasse é registrado | a despesa do repasse, na conta de saída escolhida | Repasse a professores |
| Uma conta a pagar ou a receber é baixada | o lançamento realizado da baixa (e outro para juros e multa) | a categoria da conta |

Regras importantes:

- Pedidos com desconto ou cupom são divididos entre os itens na proporção do valor de cada um, e a soma fecha exatamente com o total pago.
- Pedidos de valor zero e presentes não geram lançamento.
- No reembolso, a taxa não é estornada, porque o gateway não a devolve.
- A receita e a taxa entram na conta do AbacatePay ou na conta do PIX manual, conforme a configuração.

### Sincronização automática dos pedidos

Os lançamentos das vendas são criados no momento em que o pedido é confirmado ou reembolsado. Se algo falhar nessa hora, o pagamento do aluno **não** é desfeito: o pedido apenas fica sem lançamento.

Quando isso acontece, a Visão geral mostra o aviso **"N pedidos confirmados sem lançamento"** com o botão **Sincronizar**. Clique nele, depois em **Sincronizar pendentes**, e aguarde a barra de progresso terminar.

> **Dica:** antes de fechar um mês ou de mandar o arquivo ao contador, confira se não há pedidos sem lançamento.

## Lançamentos

Financeiro > [Lançamentos](/admin/financeiro/lancamentos) mostra receitas, despesas e transferências da empresa, com os totais do filtro no topo: **Receitas**, **Despesas** (inclui taxas, estornos e repasses) e **Resultado** (receitas menos despesas; transferências não entram).

### Como lançar uma despesa ou receita

1. Clique em **Nova despesa** ou **Nova receita**.
1. Em **Situação**, escolha **Realizado (já pago ou recebido)**. Para uma conta futura, veja "Contas a pagar e a receber".
1. Preencha **Valor (R$)**, **Data de caixa** (quando o dinheiro saiu ou entrou) e **Conta**.
1. Em **Competência**, informe o mês a que o valor se refere. Em branco, vale o mês da data de caixa.
1. Escolha a **Categoria**. Ela precisa ser do mesmo tipo do lançamento: o sistema recusa uma categoria de receita numa despesa.
1. Se quiser, preencha **Centro de custo**, **Favorecido**, **Curso/evento**, **Turma**, **Número do documento** e **Descrição**.
1. Em **Anexo**, envie a nota ou o recibo (PDF, imagem ou XML, até 20 MB).
1. Clique em **Salvar**, **Salvar e novo** ou **Salvar e sair**.

Ao escolher um favorecido com a categoria ainda vazia, a categoria padrão dele é preenchida sozinha. Se a despesa fizer a categoria passar do orçamento do mês, a mensagem de sucesso avisa; o lançamento é salvo mesmo assim.

> **Dica:** informe o curso e a turma nas despesas ligadas a um curso (anúncio, material, convidado). Assim o relatório Por curso mostra o resultado real de cada um.

### Como lançar uma transferência

1. Clique em **Transferência**.
1. Escolha a **Conta de origem** e a **Conta de destino**, o valor e a data.
1. Salve. O saldo das duas contas muda, mas o resultado não.

### Como editar um lançamento

Clique no lançamento na lista. Num lançamento **manual**, tudo pode ser alterado. Num lançamento **automático**, só a **Categoria** e o **Centro de custo** podem mudar.

> **Atenção:** para corrigir o valor de um lançamento automático, faça um lançamento manual de ajuste (por exemplo, uma despesa ou receita com a diferença).

### Como excluir um lançamento

1. Na lista, clique em **Excluir** na linha do lançamento manual.
1. Informe a **Justificativa**.
1. Clique em **Confirmar exclusão**. O registro vai para a lixeira.

Lançamentos automáticos não podem ser excluídos, e nenhum lançamento realizado de mês fechado pode ser alterado (veja "Fechamento de período").

### Filtros

Use **Período por** (Data de caixa ou Competência), as datas, **Tipo**, **Conta**, **Categoria**, **Centro de custo**, **Curso/evento**, **Turma**, **Favorecido** e **Origem** (Manual ou Automática), e clique em **Filtrar**. Filtrar por uma categoria de primeiro nível inclui as subcategorias.

Abaixo dos totais, a tabela **Total por categoria** mostra a soma de cada categoria com o código contábil e o grupo da DRE. A lista mostra os primeiros 1.000 lançamentos; os totais consideram todos.

## Contas a pagar e a receber

Financeiro > [Contas a pagar e a receber](/admin/financeiro/agenda) é a agenda de vencimentos, com as abas **A pagar** e **A receber**. Os atalhos do topo mostram as **Vencidas**, as que **Vencem em 7 dias** e o total **Em aberto**.

Use **Situação** (Vencidas, Vencem em 7 dias, Em aberto, Quitadas, Canceladas), o período de vencimento, o favorecido e a busca na descrição ou documento para filtrar.

> **Importante:** contas previstas não entram no saldo, no resultado nem na exportação para o contador. Elas só passam a contar quando são baixadas.

### Como cadastrar uma conta a pagar ou a receber

1. Clique em **Nova conta a pagar** (ou **Nova conta a receber**, na aba A receber). O formulário abre com a situação **Previsto (a pagar ou a receber)**.
1. Informe o **Valor (R$)** e o **Vencimento**.
1. Preencha conta, competência, categoria, favorecido e os demais campos, como num lançamento comum.
1. Para parcelar, informe o número de **Parcelas** (até 60).
1. Salve.

Com parcelas, o sistema cria uma conta por mês a partir do vencimento informado. Um vencimento no dia 31 vira o último dia do mês quando o mês não tem 31 dias. Os centavos que sobram na divisão vão para a última parcela. Todas recebem a competência informada, que você pode trocar depois, parcela a parcela.

### Como pagar ou receber (dar baixa)

1. Na linha da conta, clique em **Pagar** (ou **Receber**).
1. Informe a data, a **Conta** e o **Valor quitado (R$)**.
1. Se houver, informe **Juros e multa (R$)** e **Desconto (R$)**.
1. Se quiser, preencha a **Observação** e anexe o **Comprovante (PDF ou imagem, opcional)**.
1. Clique em **Registrar**.

A baixa vira um lançamento realizado. Detalhes:

- **Baixa parcial:** se o valor quitado for menor que o valor em aberto, o restante continua em aberto e a linha mostra "Pago em parte". Você pode dar outras baixas depois.
- **Juros e multa:** entram num lançamento separado, na categoria de tarifas bancárias e juros (ou de rendimentos financeiros, numa conta a receber), para não inflar a categoria da despesa.
- **Desconto:** é abatido do valor quitado.

### Como desfazer uma baixa

1. Na linha da conta, clique em **Ver baixas** (ou abra a tela de baixa).
1. Em **Baixas registradas**, clique em **Desfazer baixa** na baixa desejada.
1. Informe a **Justificativa** e clique em **Confirmar**.

Os lançamentos daquela baixa vão para a lixeira e o valor volta a ficar em aberto.

### Como cancelar uma conta

Use quando o serviço não será prestado ou a cobrança não existe mais.

1. Na linha da conta, clique em **Cancelar**.
1. Informe a **Justificativa** e clique em **Confirmar cancelamento**.

Só o valor em aberto é cancelado; as baixas já feitas continuam.

## Recorrentes

Financeiro > [Recorrentes](/admin/financeiro/recorrencias) cuida das contas que se repetem todo mês, como aluguel, ferramentas e salários.

### Como cadastrar uma recorrência

1. Clique em **Nova recorrência**.
1. Escolha o **Tipo**: **Despesa (a pagar)** ou **Receita (a receber)**.
1. Preencha **Descrição**, **Valor mensal (R$)**, **Dia do vencimento**, **Mês de início** e, se houver, **Mês final (opcional)**.
1. Escolha **Conta**, **Categoria**, **Centro de custo** e **Favorecido**.
1. Deixe marcado **Ativa (gera contas novas)** e salve.

O sistema gera as contas a pagar ou a receber até dois meses à frente, sem duplicar.

> **Atenção:** um mês de início no passado gera também as contas desses meses, que já aparecem como vencidas.

### Editar, desativar e excluir

- **Editar** atualiza as contas futuras que ainda não foram baixadas.
- **Desativar** (desmarcar "Ativa") para de gerar contas e cancela as futuras em aberto. As vencidas continuam na lista.
- **Excluir** só é possível se nenhuma conta da recorrência foi baixada; as contas em aberto são canceladas. Pede justificativa.

## Orçamento

Financeiro > [Orçamento](/admin/financeiro/orcamento) compara o orçado com o realizado, por categoria e por competência. Use as setas ← e → para trocar de ano.

### Como definir o orçamento do ano

1. Clique em **Editar orçamento de** (o ano exibido).
1. Na grade, informe o valor de cada categoria em cada mês. Em despesas, o valor é o limite de gasto; em receitas, é a meta.
1. Use **Repetir em todos os meses** para copiar o primeiro valor preenchido da linha.
1. Deixe em branco os meses que não quiser orçar.
1. Clique em **Salvar orçamento de** (o ano).

O orçamento de uma categoria-pai é comparado com o realizado dela e das subcategorias. Orce no pai ou nas filhas, conforme o detalhe que quiser acompanhar.

### Como ler o acompanhamento

Cada categoria orçada mostra **Orçado**, **Realizado**, **Previsto em aberto** (contas a pagar e a receber ainda em aberto na competência), **Usado** e **Situação**.

| Tipo | Situações possíveis |
|---|---|
| Despesa | Dentro, Atenção (a partir de 80%) ou Estourado (acima de 100%) |
| Receita | Meta atingida ou Abaixo da meta |

O aviso "Pode estourar" aparece quando o realizado somado ao previsto passa do orçado. A Visão geral mostra quantas categorias estouraram no mês atual.

## Relatórios

Financeiro > [Relatórios](/admin/financeiro/relatorios/dre) tem quatro abas. Em todas você escolhe o período (no máximo 12 meses) e clica em **Atualizar**; também pode **Baixar CSV** ou **Imprimir**.

### DRE gerencial

O resultado por competência, com uma coluna por mês. As linhas são: receita bruta, deduções (estornos), receita líquida, custos diretos (taxas e repasses), lucro bruto, despesas operacionais, resultado operacional, resultado financeiro (juros e rendimentos), resultado antes dos impostos, impostos sobre o lucro e resultado líquido. No fim, a **Margem líquida** (resultado líquido dividido pela receita bruta).

Cada categoria cai na linha do **Grupo da DRE** escolhido no plano de contas. Só entram lançamentos realizados: contas em aberto e transferências ficam de fora.

### Fluxo de caixa

O **Fluxo de caixa previsto x realizado**, por data de caixa e somando todas as contas: saldo inicial, entradas e saídas realizadas, entradas e saídas previstas (contas em aberto pelo vencimento) e saldo final de cada mês.

- O período padrão vai de 3 meses atrás a 3 meses à frente.
- Contas vencidas e ainda em aberto aparecem no mês atual, porque é quando ainda se espera pagar ou receber.
- Um saldo final negativo aparece marcado como caixa negativo.

### Por curso

Receitas, despesas, resultado e margem de cada curso/evento, com a abertura por turma. Vendas, taxas, estornos e repasses entram sozinhos; despesas manuais entram quando você informa o curso no lançamento. A linha "Sem curso" reúne as despesas gerais, para o total bater com a DRE.

### Por centro de custo

Onde o dinheiro é gasto: receitas, despesas, resultado e a participação de cada centro nas despesas. "Sem centro de custo" reúne os lançamentos sem centro, como as vendas automáticas.

## Cadastros

### Contas

Financeiro > [Contas](/admin/financeiro/contas) lista os bancos, o gateway e o caixa por onde o dinheiro passa. O **Saldo atual** é o saldo inicial mais as entradas menos as saídas lançadas.

Para cadastrar, clique em **Nova conta** e preencha **Nome**, **Tipo** (Banco, Gateway de pagamento ou Caixa), **Banco**, **Agência**, **Número da conta**, **Saldo inicial (R$)** e **Data de abertura**.

Só contas sem lançamentos podem ser excluídas (com justificativa). As demais podem ser **Arquivadas**: somem dos novos lançamentos e o histórico continua. Uma conta arquivada pode ser reativada com **Reativar**.

### Fornecedores e favorecidos

Financeiro > [Fornecedores e favorecidos](/admin/financeiro/favorecidos) guarda para quem a empresa paga (hospedagem, contador, designer, gráfica) e de quem recebe fora das vendas do site.

Clique em **Novo favorecido** e preencha **Tipo de pessoa**, **CPF ou CNPJ**, **Nome (razão social ou nome completo)**, **Nome fantasia**, **E-mail**, **Telefone**, a chave PIX, os dados bancários, a **Categoria padrão** e as **Observações**.

- O CPF ou CNPJ é opcional. Quando informado, precisa ser válido e não pode repetir: o sistema avisa quem já usa aquele documento.
- A lista mostra quanto foi **Pago (12 meses)** e **Recebido (12 meses)**. Clicar no nome abre os lançamentos daquele favorecido.
- Favorecido com lançamentos não é excluído: desmarque **Ativo** na edição. Ele some dos novos lançamentos e continua nos antigos.

### Plano de contas

Financeiro > [Plano de contas](/admin/financeiro/categorias) organiza as categorias de receita e despesa em até dois níveis (por exemplo, "Tecnologia" com a subcategoria "Hospedagem e software").

Use **Nova categoria** ou, na linha de uma categoria, **Nova subcategoria**. Cada uma tem:

- **Tipo** (Receita ou Despesa). A subcategoria herda o tipo da categoria superior.
- **Grupo da DRE**, que define em qual linha da DRE ela aparece.
- **Código contábil**, o código da conta no plano do contador (por exemplo, `4.1.02.005`). Ele sai em cada linha da exportação.
- **Ordem** e **Ativa (aparece em novos lançamentos)**.

As categorias marcadas como "usada pelos lançamentos automáticos" (venda de cursos, venda de eventos, estornos, taxas de meios de pagamento e repasse a professores) podem ser renomeadas e receber código contábil, mas não podem ser desativadas nem excluídas. Categoria com lançamentos não é excluída: desative-a.

### Centros de custo

Financeiro > [Centros de custo](/admin/financeiro/centros-custo) lista as áreas da empresa, como Administrativo, Marketing e Pedagógico, para ver onde o dinheiro é gasto. Clique em **Novo centro de custo**, dê um **Nome** e salve. Centros desativados continuam nos lançamentos antigos, mas não aparecem em novos.

### Taxas de pagamento

Financeiro > [Taxas de pagamento](/admin/financeiro/taxas) guarda a taxa de cada meio: **AbacatePay — PIX**, **AbacatePay — cartão**, **PIX manual** e **Outro meio**. Cada linha tem **Percentual (%)**, **Valor fixo por pedido (R$)** e **Vigente desde**.

O AbacatePay não informa a taxa cobrada, então o sistema a calcula por esta tabela. O valor fixo é cobrado uma vez por pedido.

> **Importante:** para mudar uma taxa, clique em **Nova vigência** e informe a data "Vigente desde". Não edite a antiga: as vendas antigas continuam com a taxa da época.

## Importar vendas

Financeiro > [Importar vendas](/admin/financeiro/importar-vendas) gera a receita, a taxa e, se houve reembolso, o estorno de cada pedido confirmado que ainda não está no financeiro. Exige a permissão de gerenciar.

1. Informe a data em **Importar pedidos confirmados a partir de**.
1. Clique em **Iniciar importação**.
1. Acompanhe o progresso. A tela processa 50 pedidos por vez.

Você pode clicar em **Parar** e recomeçar quando quiser: nenhum lançamento se repete. O link **Só os pendentes** troca para o modo de sincronização, que trata apenas os pedidos sem lançamento desde a primeira venda lançada.

## Conciliação bancária

Financeiro > [Conciliação bancária](/admin/financeiro/conciliacao) confere se o que está no sistema bate com o extrato do banco.

> **Atenção:** cadastre a conta financeira antes de importar extratos.

### Como importar o extrato

1. Escolha a **Conta**.
1. Em **Importar extrato**, envie o **Arquivo OFX ou CSV (até 5 MB)**. O OFX é o "extrato para Money/OFX" do internet banking.
1. Clique em **Importar na conta selecionada**.

O CSV pode ter as colunas `data; descrição; valor` (valor negativo para saída) ou `data; descrição; crédito; débito`. Reimportar o mesmo extrato não duplica linhas; duas tarifas iguais no mesmo dia continuam sendo duas linhas.

### Como conciliar as linhas

Cada linha **Pendente** mostra sugestões: lançamentos da mesma conta, na mesma direção (entrada ou saída), com até 5 dias de diferença e ainda não conciliados.

1. Marque um ou mais lançamentos cuja soma bata com o valor da linha (por exemplo, uma baixa somada aos juros).
1. Clique em **Conciliar**.

Para agilizar, use os botões do topo:

- **Conciliar automático:** junta linha e lançamento sozinho quando há exatamente um lançamento com o mesmo valor e até 3 dias de diferença.
- **Lançar pelas regras:** cria de uma vez os lançamentos das linhas pendentes que têm regra de classificação e nenhum lançamento de mesmo valor.

### Lançar o que falta, ignorar e desfazer

- **Lançar a partir da linha:** escolha a **Categoria**, o **Centro de custo**, o **Favorecido** e a **Descrição** e clique em **Lançar e conciliar**. O lançamento realizado é criado já conciliado. Mês fechado recusa o lançamento.
- **Ignorar:** para linhas que não entram no financeiro, como uma aplicação automática. Informe o **Motivo** e clique em **Ignorar linha**.
- **Desfazer:** volta a linha para pendente e libera o lançamento para outra linha.

Uma transferência entre contas é conciliada duas vezes: uma no extrato de cada conta.

### Regras de classificação

Em **Regras de classificação** você diz "quando a descrição contém X, é despesa ou receita da categoria Y". Por exemplo: "TARIFA" → Tarifas bancárias; "IOF" → Impostos.

1. Em **Nova regra**, preencha **Descrição contém**, o **Tipo** (Despesa ou Receita), a **Categoria**, o **Centro de custo** e o **Favorecido**.
1. Defina a **Prioridade (menor vale primeiro)** e deixe **Ativa** marcado.
1. Clique em **Salvar regra**.

A comparação não diferencia maiúsculas nem acentos, e vale a primeira regra que casar, pela prioridade. Excluir uma regra pede justificativa.

### Resumo do período

O resumo mostra quantas linhas estão pendentes, conciliadas e ignoradas; as entradas, saídas e a diferença entre o extrato e o sistema (pela data de caixa); e os lançamentos do sistema que não aparecem no extrato. Esses últimos são candidatos a erro de data, de conta ou de valor.

## Fechamento de período e pacote do contador

Financeiro > [Fechamento](/admin/financeiro/fechamento) mostra os últimos 12 meses com a situação (Aberto ou Fechado), a quantidade de lançamentos, o resultado e os anexos.

### Como fechar um mês

Feche o mês depois que o contador o receber.

1. Confira se a linha do mês não tem o aviso de pedidos sem lançamento. Se tiver, sincronize antes.
1. Se quiser, escreva uma **Observação (opcional)**.
1. Clique em **Fechar**.

Num mês fechado, nenhum lançamento **realizado** com competência ou data de caixa naquele mês pode ser criado, editado, reclassificado ou excluído, nem pelo sistema. Isso inclui baixas, "Desfazer baixa" e as vendas, taxas e estornos automáticos (a venda que ficar de fora aparece como pendência de sincronização).

Continuam livres as contas previstas. O pagamento de uma conta ou de um repasse de mês fechado entra na competência do mês do pagamento.

> **Dica:** para corrigir um mês fechado, faça um lançamento de ajuste num mês aberto. Reabra o mês só se for realmente necessário.

### Como reabrir um mês

Clique em **Reabrir**, informe a **Justificativa** e confirme. Fechar e reabrir ficam registrados na auditoria.

### Pacote do contador

O botão **Baixar pacote** (disponível para qualquer mês) baixa um arquivo ZIP com os lançamentos por competência e por caixa, a DRE do mês, as notas e comprovantes anexados e um índice que liga cada arquivo ao lançamento.

> **Atenção:** se o servidor não tiver suporte a ZIP, a tela avisa e só a exportação em CSV fica disponível.

## Exportar para o contador

Financeiro > [Exportar para o contador](/admin/financeiro/exportar-contador) gera o CSV mensal.

1. Escolha o **Mês**.
1. Em **Considerar**, escolha **Competência (mês a que o valor se refere)**, o habitual para a contabilidade, ou **Caixa (mês em que o dinheiro entrou ou saiu)**.
1. Clique em **Baixar CSV**.

O arquivo usa `;` como separador e abre direto no Excel. Traz uma linha por lançamento (data de caixa, competência, tipo, valor com sinal, conta, categoria, código contábil, grupo da DRE, centro de custo, curso/turma, favorecido e CPF/CNPJ, documento, descrição e origem) e um resumo por categoria. O link **Conferir códigos contábeis** leva ao plano de contas, e **Pacote do mês (ZIP com notas)** leva ao fechamento.

## Rotina sugerida

- **Toda semana:** veja os avisos da Visão geral, pague as contas da agenda e lance as despesas com anexo.
- **Todo mês:** importe o extrato e concilie, confira o orçamento e a DRE, mande o CSV ou o pacote ao contador e feche o mês.
- **Quando a taxa mudar:** cadastre uma nova vigência em Taxas de pagamento.

## Problemas comuns

| Problema | O que fazer |
|---|---|
| Aparece "pedidos confirmados sem lançamento" | Clique em **Sincronizar** na Visão geral e depois em **Sincronizar pendentes**. |
| O saldo da conta não bate com o banco | Confira o saldo inicial e a data de abertura da conta e faça a conciliação bancária. |
| Não consigo mudar o valor de uma venda | É um lançamento automático. Faça um lançamento manual de ajuste. |
| A mensagem diz que o mês está fechado | Lance o ajuste num mês aberto ou reabra o mês com justificativa. |
| A categoria não aparece no lançamento | Ela está desativada ou é do tipo errado (receita numa despesa). |
| Não consigo excluir uma conta, categoria ou favorecido | Já tem lançamentos. Arquive a conta, ou desative a categoria ou o favorecido. |
| A conta prevista não aparece no saldo | É o esperado: ela só conta depois de baixada. |
| A taxa das vendas está zerada | Cadastre as taxas reais em Taxas de pagamento. Vendas já lançadas mantêm a taxa da época. |

# Financeiro gerencial: guia de uso

Mudança OpenSpec: `openspec/changes/financeiro-gerencial-base`. Migration: `sql/085_financeiro_gerencial_base.sql`.

O `/admin/financeiro` agora registra **todo** o dinheiro que entra e sai da empresa: vendas, taxas do
gateway, estornos, repasses aos professores e as despesas do dia a dia. É um financeiro **gerencial**:
serve para saber saldo e resultado, e para mandar ao contador um arquivo mensal. A contabilidade
oficial continua com o contador.

Tudo fica no menu **Financeiro** do admin. Ver exige `financeiro.ver`; criar, editar e excluir
exigem `financeiro.gerenciar`.

## 1. Primeiro uso, depois do deploy

1. Aplicar a migration 085. Ela cria:
   - as contas **AbacatePay** (gateway) e **Banco** (banco), com saldo inicial zero;
   - o plano de contas padrão;
   - os centros de custo Administrativo, Marketing e Pedagógico;
   - as taxas dos meios de pagamento com valor zero.
2. **Contas** (Financeiro > Contas): para cada conta, informe o **saldo inicial** e a **data de
   abertura**, ou seja, quanto havia na conta no dia em que você começa a usar o sistema. Renomeie
   "Banco" para o nome do banco real e cadastre outras contas se houver (outro banco, caixa em
   dinheiro).
3. **Taxas** (Financeiro > Taxas de pagamento): cadastre as taxas reais do contrato do AbacatePay,
   uma linha por meio:
   - PIX, por exemplo 0,99% sem valor fixo;
   - cartão, por exemplo 3,99% + R$ 0,50.

   O webhook do AbacatePay não informa a taxa cobrada, por isso ela é calculada por esta tabela.
   Para mudar uma taxa, cadastre uma **nova vigência** (data "vigente desde"). As vendas antigas
   continuam com a taxa da época.
4. **Configurações financeiras** (Configurações > Financeiro): confira qual conta recebe o PIX
   manual, qual é a conta do AbacatePay e qual é a conta padrão para pagar repasses.
5. **Importar vendas antigas** (Financeiro > Importar vendas): escolha a data inicial (por exemplo,
   1º de janeiro, ou a data combinada com o contador) e clique em **Iniciar importação**.
   - A tela processa 50 pedidos por vez e mostra o progresso.
   - Pode parar e recomeçar quando quiser: nenhum lançamento se repete.

## 2. O que entra sozinho

| Evento | Lançamento | Conta | Categoria |
|---|---|---|---|
| Pedido confirmado (gateway, PIX manual, aprovação manual) | receita de cada item, ligada ao curso/turma | AbacatePay ou conta do PIX manual | Venda de cursos / Venda de eventos |
| O mesmo pedido | despesa da taxa do meio (pela tabela de taxas) | a mesma da receita | Taxas de meios de pagamento |
| Pedido reembolsado | estorno de cada receita, com a data do reembolso (a taxa fica, porque o gateway não devolve) | a mesma da receita | Estornos e reembolsos |
| Pagamento de repasse registrado | despesa com a competência da apuração e a data do pagamento | a conta de saída escolhida no pagamento | Repasse a professores |

Regras dos lançamentos automáticos:

- Pedidos com desconto ou cupom são divididos entre os itens na proporção do valor de cada um, e a
  soma fecha exatamente com o total pago.
- Pedidos de valor zero e presentes não geram lançamento.
- Um lançamento automático **não pode** ter valor, data ou conta alterados nem ser excluído. Só dá
  para trocar a categoria e o centro de custo. Para corrigir um valor, faça um lançamento manual de
  ajuste.
- O registro de pagamento de repasse agora **exige a conta de saída**. A conta padrão já vem
  marcada.
- Se alguma sincronização falhar (o pagamento do aluno nunca é desfeito por isso), o painel
  `/admin/financeiro` mostra **"N pedidos confirmados sem lançamento"** com o botão
  **Sincronizar**.

## 3. Lançar uma despesa (ou receita) manual

Financeiro > Lançamentos > **Nova despesa**.

- **Data de caixa**: quando o dinheiro saiu.
- **Competência**: o mês a que a despesa se refere. Por exemplo, o aluguel de outubro pago em 5 de
  novembro tem competência 2026-10. Em branco, vale o mês da data de caixa.
- **Valor**, **conta** e **categoria**. A categoria precisa ser de despesa, e o sistema recusa uma
  categoria de receita.
- Opcionais:
  - centro de custo;
  - curso/evento e turma, para medir o resultado por curso;
  - número do documento;
  - descrição;
  - **anexo** (PDF, imagem ou XML da nota, até 20 MB). O anexo fica fora da área pública e só abre
    pelo admin.

**Transferência** (por exemplo, o saque do AbacatePay para o banco): escolha a conta de origem e a
de destino. Ela muda os saldos das duas contas, mas não muda o resultado.

Para excluir um lançamento manual é preciso informar uma justificativa. O registro vai para a
lixeira.

A tela de lançamentos tem filtros:

- período por caixa ou por competência;
- tipo, conta, categoria, centro de custo e curso/turma;
- origem (manual ou automática).

Ela mostra o total de receitas, de despesas e o resultado do filtro, além da **soma por categoria**.
Filtrar por uma categoria de primeiro nível inclui as subcategorias.

## 3.1. Fornecedores e favorecidos (fase 2, migration 086)

Financeiro > Fornecedores e favorecidos. Aqui você cadastra para quem a empresa paga, como
hospedagem, contador, designer e gráfica, e de quem recebe fora das vendas do site. Cada cadastro
tem:

- pessoa física ou jurídica, com CPF ou CNPJ;
- nome e nome fantasia, e-mail e telefone;
- chave PIX e dados bancários;
- uma **categoria padrão**.

O CPF ou CNPJ é opcional. Quando informado, ele é validado e não pode repetir: o sistema avisa quem
já usa aquele documento.

Ao lançar uma despesa, escolha o **favorecido**. Se a categoria ainda estiver vazia, a categoria
padrão dele é preenchida sozinha.

A lista de favorecidos mostra quanto foi **pago** e **recebido** nos últimos 12 meses, e o nome
abre os lançamentos daquele favorecido. A lista de lançamentos filtra por favorecido, e a
exportação para o contador traz as colunas Favorecido e CPF/CNPJ.

Favorecido com lançamentos não é excluído: desative-o na edição. Ele some dos lançamentos novos e
continua nos antigos.

## 3.2. Contas a pagar e a receber (fase 3, migration 087)

Fica em Financeiro > **Contas a pagar e a receber**, com as abas "A pagar" e "A receber".

- **Nova conta a pagar:** é um lançamento com a situação **Previsto**. A data dele é o
  **vencimento**. Uma conta prevista **não** entra no saldo, no resultado nem na exportação até ser
  baixada.
- **Parcelas:** informe quantas são, até 60. O sistema:
  - cria uma parcela por mês a partir do vencimento informado (um dia 31 vira o último dia do mês
    quando ele não existe);
  - põe o resto dos centavos na última parcela;
  - dá a todas a competência informada, que pode ser trocada parcela a parcela.
- **Pagar ou receber (baixa):** informe:
  - a data, a conta e o valor quitado;
  - juros e multa;
  - desconto;
  - o comprovante, se quiser.

  Se o valor quitado for menor que o valor em aberto, a baixa é parcial e o restante continua em
  aberto.

  A baixa vira um lançamento realizado. Os juros e a multa entram num lançamento separado, em
  "Tarifas bancárias e juros" (ou "Rendimentos financeiros", numa conta a receber), para não
  inflar a categoria da despesa.
- **Desfazer baixa:** na tela de baixa, com justificativa. Os lançamentos da baixa vão para a
  lixeira e o valor volta a ficar em aberto.
- **Cancelar:** cancela o que ainda está em aberto, por exemplo um serviço que não foi prestado.
  As baixas já feitas continuam.
- **Recorrentes** (Financeiro > Recorrentes): aluguel, ferramentas, salários.
  - Cadastre uma vez com o valor, o dia de vencimento e o mês de início.
  - O sistema gera as contas até dois meses à frente, sem duplicar.
  - Editar atualiza as contas futuras que ainda não foram pagas.
  - Desativar cancela as futuras em aberto. As vencidas continuam na lista.
  - Atenção: um mês de início no passado gera também as contas desses meses, já vencidas.

O painel `/admin/financeiro` mostra as contas a pagar vencidas, as que vencem em 7 dias e as
contas a receber vencidas, com links para a lista.

## 3.3. Relatórios (fase 6, sem migration)

Os relatórios ficam em Financeiro > **Relatórios**, em abas. Todos permitem escolher o período, com
no máximo 12 meses, e podem ser impressos.

- **DRE gerencial:** o resultado por competência, com uma coluna por mês. A estrutura é:
  - Receita bruta;
  - Deduções (estornos);
  - Receita líquida;
  - Custos diretos (taxas, repasses);
  - Lucro bruto;
  - Despesas operacionais;
  - Resultado operacional;
  - Resultado financeiro (juros e rendimentos);
  - Resultado antes dos impostos;
  - Impostos sobre o lucro;
  - Resultado líquido.

  A DRE mostra também a margem líquida e pode ser baixada em CSV. Cada categoria cai na linha do
  "grupo da DRE" escolhido no plano de contas. Só entram os lançamentos realizados: contas em aberto
  e transferências ficam de fora.
- **Fluxo de caixa previsto x realizado:** o saldo inicial, as entradas e saídas realizadas, as
  previstas (contas a pagar e a receber em aberto) e o saldo final projetado de cada mês.
  - O padrão vai de 3 meses atrás a 3 meses à frente.
  - As contas vencidas e ainda em aberto entram no mês atual.
  - Um saldo final negativo aparece marcado como "caixa negativo".
- **Por curso:** receitas, despesas, resultado e margem de cada curso/evento, com a abertura por
  turma. A linha "Sem curso" reúne as despesas gerais, e por isso o total bate com a DRE.
- **Por centro de custo:** onde o dinheiro é gasto, com a participação de cada centro nas despesas.

O painel `/admin/financeiro` ganhou o gráfico "Receitas x despesas nos últimos 6 meses". Passe o
mouse sobre uma barra para ver o valor. Abaixo do gráfico há uma tabela com os mesmos números.

## 3.4. Ajustes de repasse por reembolso (fase 4, migration 088)

Quando um pedido é reembolsado, pelo AbacatePay ou pelo admin mudando o status para
"reembolsado", o sistema:
1. lança o estorno no caixa (fase 1);
2. **se a apuração da competência do pedido já gerou os repasses**, cria um **ajuste de repasse**
   para cada professor que recebeu por aquele curso.

O valor do ajuste é a parte líquida dele naquela venda.

- **Desconto automático:** o ajuste é descontado na próxima geração de repasses do professor. O
  repasse mostra "Ajustes de reembolso descontados: R$ X". O valor nunca fica negativo: o que não
  couber fica pendente para o repasse seguinte.
- **Pedido reembolsado antes da geração dos repasses:** não gera ajuste.
  - Se a competência ainda não foi apurada, o pedido já fica de fora da base.
  - Se já foi apurada mas ainda não tem repasses, o painel avisa para editar o rateio do curso e
    tirar o valor desse pedido antes de gerar.
- **Tela Financeiro > Ajustes de repasse:**
  - lista os ajustes pendentes, descontados e dispensados;
  - **Dispensar** perdoa um ajuste, por exemplo um valor pequeno ou um acordo com o professor. A
    justificativa é obrigatória e a ação não pode ser desfeita;
  - **Verificar reembolsos** cria os ajustes dos reembolsos antigos. Use uma vez depois do deploy.
- O desconto acontece só quando os repasses são gerados. Um repasse que já foi gerado não muda de
  valor, por exemplo depois que o professor PJ emitiu a nota.

## 3.5. Repasses 2.0 (fase 5, migration 089)

- **Regras de repasse** (Financeiro > Regras de repasse): o percentual de rateio por curso ou por
  turma.
  - **Dividir igualmente:** um percentual total, por exemplo 50%, dividido entre os professores
    vinculados.
  - **Percentual por professor:** cada professor listado recebe o dele, por exemplo o titular com
    40% e o assistente com 20%. Ele recebe mesmo que não esteja vinculado ao curso.
  - Nenhuma regra passa do teto de rateio configurado (no máximo 75%). Se o teto for reduzido
    depois, as partes são reduzidas na proporção.
  - A apuração usa a regra da turma; se não houver, a do curso. Sem nenhuma regra, continua o
    padrão: o teto dividido igualmente.
  - A regra vale para as apurações feitas depois de salva. As apurações já feitas não mudam.
- **Extrato do professor:** em "Meu financeiro" (área do professor) e em Financeiro > Extrato do
  professor (admin). Mostra:
  - cada repasse aberto por curso e turma, com a base, o percentual, o bruto, a retenção e o
    líquido;
  - os ajustes descontados naquele repasse;
  - o pagamento;
  - o que ainda será descontado.

  O professor só vê o próprio extrato.
- **Ajuste manual** (Financeiro > Ajustes de repasse > Novo ajuste manual): um débito avulso, por
  exemplo um adiantamento ou um valor pago a mais, com descrição obrigatória. Ele é descontado no
  próximo repasse, como o ajuste de reembolso.

## 3.6. Orçamento (fase 7, migration 090)

- **Definir o orçamento** (Financeiro > Orçamento > Editar orçamento do ano):
  - uma grade com as categorias nas linhas e os 12 meses nas colunas;
  - em despesas, o valor é o limite de gasto; em receitas, é a meta;
  - "Repetir em todos os meses" copia o primeiro valor preenchido da linha;
  - deixe em branco o mês que não quiser orçar;
  - orçar a categoria-pai compara com o realizado dela e das subcategorias.
- **Acompanhamento** (Financeiro > Orçamento): mês a mês, cada categoria orçada mostra:
  - o orçado e o realizado;
  - o previsto em aberto (contas a pagar e a receber);
  - o percentual usado e a situação.

  | Tipo | Situações |
  |---|---|
  | Despesa | **Dentro**, **Atenção** (80% ou mais) ou **Estourado** (acima de 100%) |
  | Receita | **Meta atingida** ou **Abaixo da meta** |

  "Pode estourar" avisa quando o realizado somado ao previsto passa do orçado.
- **Avisos:**
  - o painel mostra quantas categorias estouraram no mês atual;
  - ao salvar uma despesa que faz a categoria passar do orçamento, a mensagem avisa. O lançamento
    é salvo mesmo assim.

## 3.7. Fechamento de período e pacote do contador (fase 8, migration 091)

- **Fechar o mês** (Financeiro > Fechamento): depois que o contador recebe o mês, feche-o.
  - A tela mostra os últimos 12 meses, cada um com a situação, os lançamentos, o resultado e os
    anexos.
  - Ela avisa quando há pedidos confirmados sem lançamento: sincronize antes de fechar.
  - Fechar e reabrir ficam na auditoria. A reabertura exige justificativa.
- **O que a trava faz:** num mês fechado, nenhum lançamento **realizado** com competência ou data
  de caixa nesse mês pode ser criado, editado, reclassificado ou excluído. Isso vale também para:
  - as baixas;
  - "Desfazer baixa";
  - as vendas, taxas e estornos automáticos. A venda que ficar de fora aparece como pendência de
    sincronização.

  Para corrigir um mês fechado, faça um lançamento de ajuste num mês aberto, ou reabra o mês.
- **O que continua livre:** as contas previstas continuam editáveis. O pagamento de uma conta ou de
  um repasse de mês fechado entra na competência do mês do pagamento.
- **Pacote do contador** ("Baixar pacote", para qualquer mês): um ZIP com
  - os lançamentos por competência e os lançamentos por caixa (os mesmos CSVs da exportação);
  - a DRE do mês;
  - a pasta `anexos/`, com as notas e os comprovantes;
  - o arquivo `anexos/indice.csv`, que liga cada arquivo ao ID do lançamento.

  É preciso a extensão zip do PHP. Sem ela, a tela avisa e só a exportação em CSV fica disponível.

## 3.8. Retenções e RPA (fase 9, migration 092)

O cálculo é **informativo**: não muda o valor pago ao professor nem o rateio. A retenção que de
fato desconta continua sendo o percentual do perfil fiscal. Passar a reter INSS/IRRF de verdade é
uma decisão do responsável com o contador.

- **Perfil fiscal do professor PF** (Perfis fiscais), com campos novos:
  - NIT/PIS;
  - dependentes para o IRRF;
  - "já contribui pelo teto do INSS em outra fonte";
  - ISS retido (%), em geral 0%.
- **Tabelas de retenção** (Retenções e RPA > Tabelas de retenção): a migration cadastra a vigência
  de 01/2026.
  - **INSS:** 11%, com teto de R$ 8.475,55, e cota patronal de 20%.
  - **IRRF:** a tabela progressiva mensal, a dedução de R$ 189,59 por dependente e o desconto
    simplificado de R$ 607,20.
  - **Redução da Lei 15.270/2025:** isenção até R$ 5.000,00 e redução parcial até R$ 7.350,00.

  Quando a lei mudar, cadastre uma vigência nova em vez de editar a antiga. **Confira os valores
  com o contador antes de usar.**
- **Como é calculado:**
  - INSS: 11% do bruto, até o teto;
  - base do IRRF: o bruto menos o INSS e os dependentes, ou menos o desconto simplificado, o que
    for melhor para o professor;
  - IRRF: a tabela progressiva menos a redução;
  - ISS: o percentual do perfil;
  - cota patronal: custo da empresa, que no Simples Nacional (anexos I a III) em geral não se
    aplica.

  Professor PJ não tem cálculo: as retenções de PJ ficam com o contador.
- **Relatório do mês** (Retenções e RPA):
  - mostra, por professor, o bruto, o INSS, o IRRF, o ISS, o líquido estimado, a cota patronal e
    o líquido pago;
  - traz o passo a passo do cálculo e o CSV para o contador;
  - avisa quem está sem perfil fiscal.
- **Espelho de RPA:** agora traz o prestador, o cálculo estimado com o passo a passo, o valor
  efetivamente pago e o aviso de que os valores são informativos. "Regerar espelhos" atualiza os
  espelhos do mês depois de uma mudança na tabela ou no perfil, sem duplicar.

## 3.9. Conciliação bancária (fase 10, migration 093)

Financeiro > Conciliação bancária. Serve para conferir se o financeiro do sistema bate com o
banco.

1. **Importe o extrato** da conta, em OFX (o "extrato para Money/OFX" do internet banking) ou em
   CSV. O CSV pode ter as colunas `data; descrição; valor`, com valor negativo para saída, ou
   `data; descrição; crédito; débito`. Reimportar o mesmo extrato não duplica linhas. Duas
   tarifas iguais no mesmo dia continuam sendo duas linhas.
2. **Concilie as linhas.** Cada linha pendente mostra como sugestões os lançamentos da mesma conta
   que estão:
   - na mesma direção (entrada ou saída);
   - com até 5 dias de diferença;
   - ainda não conciliados.

   Marque um ou mais lançamentos cuja soma bata com a linha, por exemplo a baixa somada aos juros.
   "Conciliar automático" faz isso sozinho quando há exatamente um lançamento com o mesmo valor e
   até 3 dias de diferença.
3. **Lance o que falta.** "Lançar a partir da linha" cria o lançamento realizado já conciliado,
   com a categoria, o centro de custo e o favorecido. Ele respeita o fechamento de período: mês
   fechado recusa o lançamento.
4. **Ignore** as linhas que não entram no financeiro, como uma aplicação automática. O motivo é
   obrigatório.
5. **Desfazer** volta a linha a pendente e libera o lançamento para outra linha.

**Regras de classificação** (Conciliação > Regras de classificação). Uma regra diz "quando a
descrição contém X, é despesa ou receita da categoria Y". Por exemplo: "TARIFA" → Tarifas
bancárias, ou "IOF" → Impostos. Com a regra:
- a linha mostra a regra que se aplica;
- "Lançar pelas regras" lança de uma vez as linhas pendentes que têm regra e nenhum lançamento de
  mesmo valor.

**Resumo do período.** O resumo do extrato mostra:
- quantas linhas estão pendentes, conciliadas e ignoradas;
- as entradas e saídas do extrato e as do sistema, pela data de caixa;
- os lançamentos do sistema que não aparecem no extrato. São candidatos a erro de data, de conta
  ou de valor.

Uma transferência entre contas é conciliada duas vezes: uma no extrato de cada conta.

## 4. Plano de contas e código contábil

Financeiro > Plano de contas. As categorias têm até dois níveis, por exemplo "Tecnologia" com a
subcategoria "Hospedagem e software". Cada categoria tem:

- **tipo** (receita ou despesa). A subcategoria tem o mesmo tipo da categoria superior.
- **grupo da DRE**:
  - receita bruta;
  - deduções;
  - custos diretos;
  - despesas operacionais;
  - resultado financeiro;
  - impostos sobre o lucro.

  O grupo será usado na DRE da próxima fase.
- **código contábil**: o código da conta no plano do contador, por exemplo `4.1.02.005`. Peça a
  lista ao contador e preencha. Ele sai em cada linha da exportação.

As categorias usadas pela automação ("Venda de cursos", "Venda de eventos", "Estornos e
reembolsos", "Taxas de meios de pagamento" e "Repasse a professores") podem ser renomeadas e
receber código contábil, mas não podem ser desativadas nem excluídas.

Categoria ou conta com lançamentos não é excluída: **desative** a categoria ou **arquive** a conta.
Assim ela some dos novos lançamentos e o histórico continua.

## 5. Exportação mensal para o contador

Financeiro > Exportar para o contador. Escolha o mês e se a exportação considera:

- a **competência** (mês a que o valor se refere), que é o habitual para a contabilidade;
- o **caixa** (mês em que o dinheiro entrou ou saiu).

O CSV usa `;` como separador e UTF-8, e abre direto no Excel. Ele traz:

- uma linha por lançamento, com estas colunas:
  - data de caixa e competência;
  - tipo e valor com sinal (despesa negativa);
  - conta;
  - categoria, código contábil e grupo da DRE;
  - centro de custo e curso/turma;
  - documento, descrição, origem e ID;
- o **resumo por categoria**, com o total de receitas, de despesas e o resultado.

## 6. Opção "descontar taxas dos meios de pagamento no rateio"

Fica em Configurações > Financeiro e vem **desligada**.

- **Desligada**: o rateio dos professores usa como base o valor confirmado do pedido. É o
  comportamento de sempre.
- **Ligada a partir de uma competência**: nessa competência e nas seguintes, a base de cada venda
  passa a ser a receita menos a taxa lançada.
  - Exemplo: venda de R$ 300,00 com taxa de R$ 2,97 dá base de R$ 297,03.
  - O teto de 75% continua valendo.
  - Competências anteriores e apurações já feitas não mudam.
  - A apuração só roda se todos os pedidos da competência estiverem sincronizados. Se faltar algum,
    ela avisa e aponta o botão "Sincronizar".

**Ligar a opção muda o valor pago aos professores.** É uma decisão do responsável e deve ser
comunicada aos professores antes.

## 7. Reverter

Basta reverter o código. As tabelas `fin_*` e as colunas novas de `pagamentos_professores` e
`configuracoes_financeiras` ficam sem uso. Nenhuma tabela antiga depende delas, então dá para
removê-las com `DROP` se quiser.

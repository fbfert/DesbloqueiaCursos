# Repasses, rateios e RPA

Como calcular e pagar a parte dos professores nas vendas: perfis fiscais, regras de repasse, apuração mensal, rateios, repasses, ajustes por reembolso e o cálculo informativo de retenções com o espelho de RPA.

## Para que serve

Todo mês, o sistema soma as vendas confirmadas de cada curso e turma, calcula a parte de cada professor (o **rateio**) e gera um **repasse** por professor. Você confere o documento fiscal quando ele é exigido, registra o pagamento e o valor entra no financeiro como despesa.

## Onde fica e quem tem acesso

As telas ficam no grupo **Financeiro** do menu:

- [Regras de repasse](/admin/financeiro/regras-repasse): o percentual de cada curso ou turma;
- [Ajustes de repasse](/admin/financeiro/ajustes-repasse): descontos por reembolso e ajustes manuais;
- [Retenções e RPA](/admin/financeiro/retencoes): o cálculo informativo de INSS, IRRF e ISS;
- [Repasses](/admin/financeiro/repasses): geração, documentos e pagamentos;
- [Rateios](/admin/rateios): o detalhe do cálculo por curso e turma;
- [Professores fiscais](/admin/professores-fiscais): o perfil fiscal de cada professor.

A apuração mensal é feita na [Visão geral](/admin/financeiro) do financeiro.

| Permissão | O que libera |
|---|---|
| Ver financeiro | abrir as telas, ver repasses, documentos, comprovantes e relatórios |
| Gerenciar financeiro | apurar, gerar repasses, validar documentos, registrar pagamentos, editar regras, rateios, perfis e ajustes |

O professor vê só o que é dele em "Meu financeiro", na área do professor: o extrato dos repasses e os espelhos de RPA.

## As regras centrais

> **Importante:** o rateio é calculado sobre o **valor líquido recebido** de cada venda e nunca passa do **teto de 75%**.

- **Base líquida:** é o valor efetivamente pago pelo aluno, já com descontos e cupons. Quando um pedido tem vários itens, o valor é dividido entre eles na proporção de cada um.
- **Teto de rateio:** o percentual máximo é definido em Ajustes > Globais > [Financeiro](/admin/configuracoes-globais/financeiro), no campo **Percentual máximo de rateio**. Pode ser menor, mas nunca acima de 75%. Nenhuma regra ou rateio manual passa desse teto.
- **Taxas do meio de pagamento:** por padrão, elas **não** são descontadas da base. Existe a opção **Descontar as taxas dos meios de pagamento no rateio**, na mesma tela, mas ela fica **desligada**.
- **Retenções de INSS e IRRF:** são apenas **informativas**. Aparecem como estimativa no relatório de retenções e no espelho de RPA, mas **não alteram** o valor pago ao professor.
- **O que de fato desconta:** só a **Alíquota de retenção (%)** do perfil fiscal do professor reduz o valor líquido do repasse.

> **Atenção:** ligar a opção de descontar as taxas muda o valor pago aos professores a partir da competência escolhida. É uma decisão do responsável e deve ser comunicada aos professores antes. Competências já apuradas não mudam.

## O ciclo do mês

1. Mantenha os **perfis fiscais** dos professores em dia.
1. Confira as **regras de repasse** dos cursos e turmas.
1. Depois que o mês termina, **apure a competência** na Visão geral do financeiro.
1. Confira os **rateios** gerados e corrija o que for preciso.
1. Em Repasses, clique em **Gerar repasses** para a apuração.
1. Receba e **valide o documento fiscal** dos professores que precisam emitir nota.
1. **Registre o pagamento** de cada repasse.

## Professores fiscais

Financeiro > [Professores fiscais](/admin/professores-fiscais) guarda os dados fiscais de cada professor. Sem perfil fiscal ativo, o professor não pode ser incluído num rateio manual e não tem cálculo de retenções.

### Como cadastrar um perfil fiscal

1. Clique em **Novo perfil fiscal**.
1. Escolha o **Professor** e o **Tipo fiscal**: **PF** (pessoa física) ou **PJ** (pessoa jurídica).
1. Preencha o **CPF** ou o **CNPJ**, a **Razão social**, o **Nome fantasia** e a **Inscrição municipal**, conforme o caso.
1. Para PF, preencha **NIT/PIS (PF)**, **Dependentes para o IRRF (PF)** e marque **Já contribui pelo teto do INSS em outra fonte**, se for o caso.
1. Informe o **ISS retido (%)** (depende do município; em geral 0%) e a **Alíquota de retenção (%)**.
1. Preencha o **E-mail financeiro**, o **Status** (Ativo ou Inativo) e a **Observação**.
1. Marque **Exigir nota fiscal** se o repasse só puder ser pago com nota.
1. Clique em **Salvar**, **Salvar e novo** ou **Salvar e sair**.

> **Atenção:** a **Alíquota de retenção (%)** é descontada de verdade do valor do repasse. Os campos de NIT/PIS, dependentes, teto do INSS e ISS servem só para o cálculo informativo de retenções.

Professor **PJ**, ou com **Exigir nota fiscal** marcado, precisa ter o documento validado antes do pagamento.

### Como remover um perfil fiscal

Abra o perfil com **Ver**, informe a **Justificativa para lixeira** e clique em **Remover perfil fiscal**. O registro vai para a lixeira.

## Regras de repasse

Financeiro > [Regras de repasse](/admin/financeiro/regras-repasse) define o percentual de rateio por curso ou por turma. Na apuração, vale nesta ordem:

1. a regra da turma;
1. se não houver, a regra do curso;
1. sem nenhuma regra, o teto configurado dividido igualmente entre os professores vinculados ao curso ou à turma.

### Como cadastrar uma regra

1. Clique em **Nova regra**.
1. Escolha o **Curso/evento** e, se quiser uma regra só para uma turma, a **Turma (opcional)**. Com **Todas as turmas do curso**, a regra vale para o curso inteiro.
1. Em **Como dividir**, escolha uma das opções abaixo.
1. Se quiser, preencha as **Observações**, deixe **Regra ativa** marcado e clique em **Salvar regra**.

As opções de divisão são:

- **Dividir igualmente entre os professores vinculados:** informe o **Percentual total (%)**, por exemplo `50`, que é dividido entre os professores vinculados.
- **Percentual por professor:** em **Professores e percentuais**, informe cada professor e o percentual dele (por exemplo, o titular com 40% e o assistente com 20%). A tela mostra a **Soma** e o máximo permitido. Os professores listados recebem mesmo que não estejam vinculados ao curso.

Regras importantes:

- O percentual é sobre a base líquida do curso ou da turma na competência e nunca passa do teto.
- Se o teto for reduzido depois, as partes da regra são reduzidas na proporção.
- A regra vale para as apurações feitas **depois** de salva. Apurações já feitas não mudam.
- Excluir uma regra pede justificativa.

## Apuração da competência

A apuração calcula os rateios de um mês. Ela fica em Financeiro > [Visão geral](/admin/financeiro).

### Como apurar um mês

1. Na tabela **Entradas confirmadas por mês**, clique em **Apurar competência** na linha do mês. Ou use o bloco **Nova apuração**, informe o mês e clique em **Apurar**.
1. Aguarde a mensagem de sucesso. O sistema cria um rateio para cada curso e turma com vendas no mês.
1. Na linha do mês, clique em **Ver apuração** para ir aos repasses.

A apuração considera os pedidos aprovados ou pagos confirmados no mês. Cada competência só pode ser apurada uma vez, e a tabela **Apurações** mostra as bases, o rateio e o valor retido de cada uma.

> **Atenção:** se algum curso ou turma com vendas não tiver professor vinculado nem regra de repasse, a apuração é recusada e a mensagem indica qual. Vincule o professor ou crie a regra e apure de novo.

## Rateios

Financeiro > [Rateios](/admin/rateios) mostra, por curso e turma, a **Base líquida**, o **Percentual**, o **Restante empresa**, os **Participantes**, o **Valor rateado** e o **Status**. Use **Selecionar apuração** para filtrar e **Detalhar** para ver cada professor com base, retenção e líquido.

### Como editar um rateio

1. Clique em **Editar** na linha do rateio.
1. Ajuste as bases, o **Status** e as **Observações**, se preciso.
1. Em **Participantes**, informe para cada professor o **Tipo fiscal**, o **Percentual** e a **Retenção (%)**.
1. Salve.

Use **Novo rateio** para incluir manualmente um curso ou turma numa apuração. Regras da edição:

- A soma dos percentuais não pode passar do teto (no máximo 75% da base líquida).
- Só professores com perfil fiscal ativo podem participar, e o mesmo professor não pode se repetir.
- Depois que os repasses da apuração são gerados, o rateio **não pode mais ser alterado** nem excluído.

### Como excluir um rateio

Abra o rateio com **Detalhar**, informe a **Justificativa** e clique em **Enviar para a lixeira**. Só é possível antes de gerar os repasses.

## Repasses

Financeiro > [Repasses](/admin/financeiro/repasses) mostra um repasse por professor e apuração, com **Base líquida**, **Bruto**, **Retido**, **Líquido**, **Status**, **Documento** e **Pago em**. Use **Filtrar apuração** para ver um mês.

### Como gerar os repasses

1. Em **Gerar repasses**, escolha a apuração.
1. Clique em **Gerar repasses**.

Cada apuração gera os repasses uma única vez. Na geração, os ajustes pendentes do professor são descontados e o repasse mostra "Ajustes de reembolso descontados". Para professores PF, o espelho de RPA é criado junto.

### Situações do repasse

| Situação | O que significa |
|---|---|
| Pendente | pronto para pagar (não exige documento) |
| Aguardando documento | o professor é PJ ou exige nota; falta o documento |
| Documento recebido | o documento foi enviado e espera validação |
| Aprovado | documento validado; pode ser pago |
| Pago | pagamento registrado |
| Cancelado | não será pago |

### Como registrar o documento fiscal

1. No repasse, em **Enviar documento**, escolha o tipo: **Nota fiscal**, **RPA** ou **Outro**.
1. Informe o **Número**, anexe o **Arquivo** e, se quiser, uma **Observação**.
1. Clique em **Registrar documento**.

Em **Documentos enviados**, clique em **Ver documento** para conferir. Depois clique em **Validar** para aprovar, ou preencha o **Motivo da rejeição** e clique em **Rejeitar**. Um documento rejeitado volta o repasse para "Aguardando documento".

### Como registrar o pagamento

1. No repasse, em **Registrar pagamento**, informe a **Data**.
1. Confira o **Valor (igual ao líquido)**. O sistema só aceita exatamente o valor líquido do repasse.
1. Escolha a **Conta de saída** (a conta padrão para repasses já vem marcada).
1. Escolha o **Método** (PIX, TED, Transferência, Boleto ou Outro) e, se quiser, a **Referência** e o **Comprovante**.
1. Clique em **Registrar pagamento**.

O pagamento gera automaticamente a despesa "Repasse a professores" no financeiro, com a competência da apuração e a data do pagamento. Se a competência estiver fechada, a despesa entra no mês do pagamento.

> **Atenção:** um repasse que exige documento só pode ser pago depois que o documento for validado.

## Ajustes de repasse

Financeiro > [Ajustes de repasse](/admin/financeiro/ajustes-repasse) lista os valores a descontar dos próximos repasses dos professores, com os filtros de **Situação** (Pendente, Descontado, Dispensado) e professor.

### Ajuste por reembolso

Quando um pedido é reembolsado **depois** que a apuração da competência dele já gerou os repasses, o professor recebeu (ou vai receber) por uma venda devolvida. O sistema cria sozinho um ajuste com a parte líquida dele naquela venda.

- O ajuste é descontado na próxima geração de repasses do professor.
- O repasse nunca fica negativo: o que não couber fica pendente para o repasse seguinte.
- Um repasse já gerado não muda de valor.
- Pedido reembolsado **antes** da apuração não gera ajuste, porque já fica fora da base.
- Se a competência já foi apurada mas ainda não tem repasses, a Visão geral avisa em **Pendências de estorno e contestação** para editar o rateio do curso e tirar esse pedido antes de gerar.

O botão **Verificar reembolsos** cria os ajustes de reembolsos antigos que ainda não foram tratados.

### Ajuste manual

Use para um débito avulso, como um adiantamento ou um valor pago a mais.

1. Em **Novo ajuste manual**, escolha o **Professor**.
1. Informe o **Valor a descontar (R$)** e a **Descrição** (obrigatória).
1. Clique em **Criar ajuste**.

Ele é descontado no próximo repasse, como o de reembolso.

### Como dispensar um ajuste

Para perdoar um ajuste pendente (um valor pequeno ou um acordo com o professor), clique em **Dispensar**, informe a **Justificativa** e clique em **Dispensar ajuste**.

> **Atenção:** a dispensa não pode ser desfeita.

## Extrato do professor

Em Regras de repasse, o botão **Extrato do professor** abre o mesmo extrato que o professor vê em "Meu financeiro". Escolha o **Professor** e clique em **Ver extrato** para ver cada repasse aberto por curso e turma, com base, percentual, bruto, retenção e líquido, os ajustes descontados, o pagamento e o que ainda será descontado.

## Retenções e RPA

Financeiro > [Retenções e RPA](/admin/financeiro/retencoes) mostra, mês a mês (setas ← e →), o INSS, a cota patronal, o IRRF e o ISS **estimados** dos repasses de cada professor PF.

> **Importante:** este cálculo é informativo. Ele não muda o valor pago ao professor nem o rateio. Passar a reter INSS e IRRF de verdade é uma decisão do responsável com o contador.

### O que o relatório mostra

Para cada professor: **Bruto**, **INSS**, **IRRF**, **ISS**, **Líquido estimado**, **Cota patronal** e **Líquido pago**, com o passo a passo em **Como foi calculado**. Use **Baixar CSV** para mandar ao contador.

O cálculo segue estes passos:

- INSS: 11% do bruto, até o teto (zero se o professor já contribui pelo teto em outra fonte);
- base do IRRF: o bruto menos o INSS e os dependentes, ou menos o desconto simplificado, o que for melhor para o professor;
- IRRF: a tabela progressiva menos a redução da lei vigente, sobre o total do mês;
- ISS: o percentual do perfil fiscal;
- cota patronal: custo estimado da empresa, que no Simples Nacional em geral não se aplica.

Professor PJ não tem cálculo: as retenções de PJ ficam com o contador. Professor sem perfil fiscal aparece com aviso e o link **Cadastrar perfis fiscais**.

### Tabelas de retenção

Em **Tabelas de retenção** ficam os parâmetros do INSS e do IRRF. Cada tabela vale a partir do mês de início até a próxima.

1. Em **Nova vigência**, os campos já vêm com a vigência mais recente: ajuste só o que mudou.
1. Informe **Vale a partir de** e a **Fonte dos valores**.
1. Preencha o INSS (**Alíquota (%)**, **Teto (R$)**, **Cota patronal (%)**), as faixas do IRRF (**Até (R$)**, alíquota e **Parcela a deduzir (R$)**), a **Dedução por dependente (R$)**, o **Desconto simplificado mensal (R$)** e os campos da redução do IRRF.
1. Clique em **Salvar tabela**.

Deixe "Até" em branco na última faixa ("acima de"); as faixas precisam estar em ordem crescente.

> **Atenção:** quando a lei mudar, cadastre uma nova vigência em vez de editar a antiga, e confira os valores com o contador antes de usar.

### Espelho de RPA

Para cada repasse de professor PF é criado um espelho de RPA, com o prestador, o cálculo estimado passo a passo, o valor efetivamente pago e o aviso de que os valores são informativos. O professor vê o espelho em "Meu financeiro".

Depois de mudar a tabela de retenção ou o perfil fiscal de um professor, use **Regerar espelhos de RPA** do mês para atualizar os espelhos, sem duplicar.

## Problemas comuns

| Problema | O que fazer |
|---|---|
| "Já existe apuração para esta competência" | Cada mês é apurado uma vez. Use os rateios para corrigir antes de gerar os repasses. |
| A apuração diz que um curso está sem professor vinculado | Vincule o professor ao curso ou à turma, ou crie uma regra de repasse, e apure de novo. |
| "O rateio não pode mais ser alterado" | Os repasses já foram gerados. Use um ajuste manual para corrigir no próximo repasse. |
| O professor não aparece no rateio manual | Ele precisa de perfil fiscal ativo. |
| A soma dos percentuais foi recusada | Ela passou do teto de rateio configurado (no máximo 75%). |
| Não consigo registrar o pagamento | O repasse exige documento validado, ou o valor informado é diferente do líquido. |
| O INSS e o IRRF não foram descontados do repasse | É o esperado: esses valores são só estimativas informativas. |
| O relatório de retenções avisa que não há tabela vigente | Cadastre a tabela de retenção do período em Tabelas de retenção. |

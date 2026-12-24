# Proposal

## Why

Hoje a apuração dá a todo curso o mesmo percentual de rateio, o teto configurado (no máximo 75%),
dividido em partes iguais entre os professores vinculados ao curso ou à turma. Na prática:

- há cursos com percentual combinado menor, por exemplo 40%;
- há cursos em que um professor titular e um assistente têm partes diferentes;
- o professor vê só uma tabela de repasses, sem saber de quais cursos veio o valor nem o que foi
  descontado.

Para chegar ao valor certo, o admin precisa editar o rateio à mão em toda apuração. A fase 4
deixou de fora o ajuste manual avulso, que fica para esta fase.

Esta é a fase 5 do plano: repasses 2.0, com extrato do professor, ajuste e regra de repasse por
curso, sempre dentro do teto de 75%.

## What Changes

- **Regra de repasse por curso ou turma** (`/admin/financeiro/regras-repasse`):
  - **percentual total** do curso ou da turma, nunca acima do teto configurado;
  - **modo "dividir igualmente"** entre os professores vinculados, como é hoje, mas com o percentual
    da regra;
  - **modo "percentual por professor"**: cada professor listado recebe o seu percentual, e a soma
    não passa do teto;
  - a regra da turma vale antes da regra do curso; sem nenhuma regra, continua o comportamento atual
    (teto dividido igualmente).

  A apuração aplica a regra e grava no rateio a origem do percentual. As apurações já feitas não
  mudam.
- **Extrato do professor**, na área do professor e no admin
  (`/admin/financeiro/extrato-professor`):
  - cada repasse aberto por curso e turma (base, percentual, bruto, retenção, líquido);
  - os ajustes descontados naquele repasse;
  - a situação em português e a data de pagamento;
  - os ajustes pendentes que ainda serão descontados.
- **Ajuste manual avulso.** O admin cria um ajuste de débito para um professor, por exemplo um
  adiantamento ou um valor pago a mais, com descrição obrigatória. Ele é descontado no próximo
  repasse, como o ajuste de reembolso.
- A área do professor passa a mostrar as situações com rótulo em PT-BR ("Aguardando documento", e
  não `aguardando_documento`).

## Capabilities

### Modified Capabilities

- `apuracao-repasses`: regra de repasse por curso/turma, extrato do professor e ajuste manual.

## Impact

- **Migration `sql/089_financeiro_regras_repasse.sql`:**
  - tabela `fin_regras_repasse`;
  - tabela `fin_regras_repasse_participantes`;
  - `fin_ajustes_repasse.motivo` passa a aceitar `manual`, e a tabela ganha a coluna `descricao`;
  - coluna `cursos_rateio.regra_repasse_id`.
- **Código:**
  - `RegraRepasseService` e os models, novos;
  - `RateioService::apurarCompetencia`, que passa a aplicar a regra;
  - `AjusteRepasseService`, com o ajuste manual e o extrato;
  - views do admin e do professor.
- **Valores dos professores:** só mudam nos cursos em que o admin cadastrar uma regra.

## Out of Scope

- **Crédito avulso (bônus):** aumentaria o repasse sem venda. Se for preciso, fica para depois.
- **Regra com vigência por data:** a regra vale para as apurações feitas depois de salva. Para mudar
  o percentual de um mês já apurado, continua o caminho atual de editar o rateio antes de gerar os
  repasses.

# Design

## Context

`RateioService::apurarCompetencia` funciona assim:
1. agrupa os pedidos por curso e turma;
2. busca os professores vinculados (`carregarProfessoresDoContexto`);
3. usa `percentual_total` igual ao teto (`configuracoes_financeiras.percentual_rateio_maximo`, no
   máximo 75);
4. divide igualmente (`distribuirPercentuais`);
5. recusa a apuração se algum curso não tiver professor vinculado.

Os ajustes (fase 4) ficam em `fin_ajustes_repasse` e são descontados na geração dos repasses.

## Decisions

### D1. Tabelas

```sql
fin_regras_repasse (
  id, curso_evento_id BIGINT NOT NULL, turma_id BIGINT NULL,
  modo ENUM('igual','por_professor') DEFAULT 'igual',
  percentual_total DECIMAL(5,2) NOT NULL,
  observacoes TEXT, ativo TINYINT(1) DEFAULT 1,
  criado_por_usuario_id, created_at, updated_at, deleted_at
)
fin_regras_repasse_participantes (
  id, regra_id → fin_regras_repasse ON DELETE CASCADE, usuario_id BIGINT, percentual DECIMAL(5,2),
  UNIQUE(regra_id, usuario_id)
)
```

A unicidade por (`curso`, `turma`) entre as regras ativas e não excluídas fica no service. Uma
chave UNIQUE não funciona aqui, porque `turma_id` pode ser NULL e as regras excluídas continuam na
tabela.

A migration também faz:
- `cursos_rateio.regra_repasse_id BIGINT NULL`;
- `fin_ajustes_repasse.motivo` passa a `ENUM('reembolso','manual')`;
- `fin_ajustes_repasse.descricao VARCHAR(255) NULL`.

### D2. Validação da regra

- O curso é obrigatório e deve existir. A turma, se informada, deve ser do curso.
- `percentual_total` fica entre 0,01 e o teto configurado.
- No modo `por_professor`:
  - pelo menos um professor;
  - cada percentual maior que 0;
  - sem professor repetido;
  - a soma dos percentuais vira o `percentual_total` e também não pode passar do teto. A tela calcula
    a soma, e o servidor confere.
- No modo `igual`, os participantes são ignorados e apagados.
- Pode haver só uma regra ativa por curso e turma.

### D3. Aplicação na apuração

Para cada grupo (curso, turma):
1. procurar a regra ativa da turma e, se não houver, a regra ativa do curso com `turma_id IS NULL`;
2. aplicar conforme o caso:

| Caso | Percentual total | Quem recebe e quanto |
|---|---|---|
| Sem regra | O teto | Os vinculados, em partes iguais (como hoje) |
| Regra `igual` | `min(regra.percentual_total, teto)` | Os vinculados, em partes iguais |
| Regra `por_professor` | A soma dos percentuais | Os professores da regra, cada um com o seu percentual |

No modo `por_professor`, os professores da regra não precisam estar vinculados ao curso. Assim, o
erro de "curso sem professor vinculado" não se aplica quando a regra lista professores. Se a soma
passar do teto atual (por exemplo, o teto foi reduzido depois), os percentuais são reduzidos na
proporção até o teto.

O rateio grava `regra_repasse_id`, e a tela de rateio mostra "Regra do curso" ou "Padrão (teto
dividido igualmente)".

O cálculo de cada participante continua o mesmo: base × percentual, retenção pelo perfil fiscal.

A escolha fica num método puro e testável:
`RegraRepasseService::percentuaisDoGrupo($regra, $professoresVinculados, $teto)`. Ele devolve uma
lista de `{usuario_id, percentual}` e a origem.

### D4. Extrato do professor

`AjusteRepasseService::extratoProfessor($usuarioId)` devolve:
- os repasses do professor (`forProfessor`), cada um com:
  - `participacoes`: as linhas de `cursos_rateio_participantes` desse professor nos rateios da
    apuração (curso, turma, base do rateio, percentual, bruto, retido, líquido);
  - `ajustes`: os ajustes com `repasse_id` igual ao do repasse;
  - `pagamentos`: data e valor;
- `pendentes`: os ajustes pendentes, com o total;
- os rótulos de situação em PT-BR.

A mesma view parcial (`financeiro/_extrato-professor.php`) é usada na área do professor e no admin.
Ela não mostra dados de aluno nem comprovante.

**Escopo do professor.** O professor só vê o próprio extrato: o `usuario_id` vem da sessão. O admin,
com `financeiro.ver`, escolhe o professor numa lista.

### D5. Ajuste manual

`AjusteRepasseService::criarManual($usuarioId, $valor, $descricao, $actor)`:
- o professor deve existir;
- o valor fica entre 0,01 e 100.000;
- a descrição é obrigatória, com pelo menos 5 caracteres;
- grava com `motivo = manual`, sem pedido, e com a chave `manual:{uniqid}`;
- registra a auditoria `financeiro.ajuste_repasse.manual`.

O ajuste segue o mesmo fluxo: é descontado no próximo repasse e pode ser dispensado.

### D6. Telas e rotas

| Rota | Permissão | Uso |
|---|---|---|
| `GET /admin/financeiro/regras-repasse` | `financeiro.ver` | Lista |
| `GET /admin/financeiro/regras-repasse/criar` | `financeiro.gerenciar` | Formulário de criação |
| `POST /admin/financeiro/regras-repasse/criar` | `financeiro.gerenciar` | Salvar a regra nova |
| `GET /admin/financeiro/regras-repasse/editar?id=` | `financeiro.gerenciar` | Formulário de edição |
| `POST /admin/financeiro/regras-repasse/editar` | `financeiro.gerenciar` | Salvar a edição |
| `POST /admin/financeiro/regras-repasse/excluir` | `financeiro.gerenciar` | Exclusão, com justificativa e `TrashService` |
| `GET /admin/financeiro/extrato-professor?usuario_id=` | `financeiro.ver` | Extrato de qualquer professor |
| `POST /admin/financeiro/ajustes-repasse/manual` | `financeiro.gerenciar` | Formulário na tela de ajustes |

O menu ganha "Regras de repasse". A área `/professor/financeiro` passa a usar o extrato.

## Risks / Trade-offs

- **Regras gravadas e apurações antigas:** uma regra salva hoje só vale para as próximas apurações.
  A tela explica isso.
- **Professor da regra que deixou o curso:** continua recebendo pela regra até o admin editá-la. É
  intencional: a regra é explícita.

## Migration Plan

1. Aplicar a 089.
2. Publicar o código.
3. Cadastrar as regras dos cursos com percentual diferente antes da próxima apuração.

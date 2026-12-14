<?php
/**
 * Cria o curso "Nova Lei de Licitações para Concursos" (Lei 14.133/2021, com
 * os valores atualizados para 2026 pelo Decreto 12.807/2025) na categoria
 * "Concursos" (criada inativa se ainda não existir), com sua turma inicial
 * (planejada). Terceiro curso da categoria, no formato do curso 135.
 *
 * Estrutura: 6 módulos de 3 aulas tipo=html (2 de conteúdo + 1 de revisão com
 * questões comentadas no estilo de banca) e avaliação final com quiz de 30
 * questões em 3 blocos de 10, banco de 3× o sorteio (90).
 *
 * Idempotente: se o slug do curso já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_lei14133_concursos.php [--dry-run]
 */

declare(strict_types=1);

$raiz = realpath(__DIR__ . '/..');
if ($raiz === false) {
    fwrite(STDERR, "Nao foi possivel localizar a raiz do projeto.\n");
    exit(1);
}
define('BASE_PATH', $raiz);
define('PUBLIC_PATH', $raiz);

require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);
\App\Core\Env::load(BASE_PATH . '/.env');

$dryRun = in_array('--dry-run', $argv ?? [], true);
$pdo = \App\Core\Database::connection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$agora = date('Y-m-d H:i:s');
$hoje = date('Y-m-d');

const SLUG_CATEGORIA = 'concursos';
const NOME_CATEGORIA = 'Concursos';
const DESCRICAO_CATEGORIA = 'Cursos preparatórios para concursos públicos, com teoria objetiva, leitura da lei e questões comentadas no estilo das bancas.';
const SLUG_CURSO = 'concursos-lei-14133';
const NOME_CURSO = 'Nova Lei de Licitações para Concursos (Lei nº 14.133/2021)';
const PROFESSOR_ID = 7; // FELIPE BOECK FERT — mesmo professor do curso 125 (OAB)
const PROFESSOR_NOME = 'FELIPE BOECK FERT';
const NOTA_MINIMA = 70.00; // 21 acertos em 30
const CARGA_HORARIA = 20;
const QUESTOES_QUIZ = 30;

/**
 * Módulos de conteúdo. 'ha' = horas-aula. A última aula de cada módulo é a
 * revisão com questões comentadas no estilo de banca.
 */
$modulos = [
    [
        'titulo' => 'Fundamentos, agentes públicos e fase preparatória',
        'ha' => 3,
        'aulas' => [
            'Âmbito de aplicação, princípios e definições essenciais (arts. 1º a 6º)',
            'Agentes públicos, processo licitatório e fase preparatória: estudo técnico preliminar, termo de referência, matriz de riscos e pesquisa de preços (arts. 7º a 27)',
            'Revisão do módulo 1: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Modalidades, critérios de julgamento e regimes de execução',
        'ha' => 3,
        'aulas' => [
            'As cinco modalidades: pregão, concorrência, concurso, leilão e diálogo competitivo (arts. 28 a 32)',
            'Critérios de julgamento e regimes de execução (arts. 33 a 39 e 46)',
            'Revisão do módulo 2: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Fase externa: edital, julgamento, habilitação e recursos',
        'ha' => 3,
        'aulas' => [
            'Divulgação do edital, prazos mínimos, apresentação de propostas e julgamento (arts. 53 a 61)',
            'Habilitação, encerramento da licitação e recursos (arts. 62 a 71 e 165 a 168)',
            'Revisão do módulo 3: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Contratação direta: inexigibilidade e dispensa',
        'ha' => 3,
        'aulas' => [
            'O processo de contratação direta e a inexigibilidade de licitação (arts. 72 a 74)',
            'Dispensa de licitação e licitação dispensada nas alienações (arts. 75 e 76)',
            'Revisão do módulo 4: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Procedimentos auxiliares e formalização dos contratos',
        'ha' => 3,
        'aulas' => [
            'Procedimentos auxiliares: credenciamento, pré-qualificação, manifestação de interesse, registro de preços e registro cadastral (arts. 78 a 88)',
            'Formalização dos contratos, garantias e duração (arts. 89 a 114)',
            'Revisão do módulo 5: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Execução, alteração e extinção dos contratos, sanções, controle e crimes',
        'ha' => 3,
        'aulas' => [
            'Execução, alteração, extinção, recebimento e pagamento dos contratos (arts. 115 a 154)',
            'Infrações e sanções administrativas, controle das contratações e crimes em licitações (arts. 155 a 163, 169 a 173 e arts. 337-E a 337-P do Código Penal)',
            'Revisão do módulo 6: questões comentadas no estilo de banca',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['FUNDAMENTOS_MODALIDADES', 'Fundamentos, fase preparatória, modalidades e critérios de julgamento (módulos 1 e 2)', 10, 30],
    ['FASE_EXTERNA_DIRETA', 'Fase externa, habilitação, recursos e contratação direta (módulos 3 e 4)', 10, 30],
    ['CONTRATOS_SANCOES', 'Procedimentos auxiliares, contratos, sanções, controle e crimes (módulos 5 e 6)', 10, 30],
];

// ---------------------------------------------------------------- conferência
$totalAulas = 0;
$totalHa = 2; // avaliação final
foreach ($modulos as $m) {
    $totalAulas += count($m['aulas']);
    $totalHa += $m['ha'];
}
$totalSorteio = 0;
$totalBanco = 0;
foreach ($blocos as [$codigo, , $sorteia, $banco]) {
    $totalSorteio += $sorteia;
    $totalBanco += $banco;
    if ($banco < $sorteia * 3) {
        throw new RuntimeException("Banco do bloco {$codigo} insuficiente: 3 tentativas exigem " . ($sorteia * 3));
    }
}
if ($totalHa !== CARGA_HORARIA) {
    throw new RuntimeException("A soma das horas-aula deu {$totalHa}; a ementa fecha em " . CARGA_HORARIA . '.');
}
if ($totalSorteio !== QUESTOES_QUIZ) {
    throw new RuntimeException("O quiz final sorteia {$totalSorteio}; o plano pede " . QUESTOES_QUIZ . '.');
}

echo "Plano conferido:\n";
echo "  Módulos de conteúdo ..... " . count($modulos) . " (+ avaliação final)\n";
echo "  Aulas tipo=html ......... {$totalAulas}\n";
echo "  Horas-aula .............. {$totalHa}\n";
echo "  Questões por tentativa .. {$totalSorteio}\n";
echo "  Banco do quiz final ..... {$totalBanco}\n\n";

$existente = $pdo->prepare('SELECT id FROM cursos_eventos WHERE slug = ? LIMIT 1');
$existente->execute([SLUG_CURSO]);
if ($linha = $existente->fetch(PDO::FETCH_ASSOC)) {
    fwrite(STDERR, "Curso já existe (id {$linha['id']}). Nada foi gravado.\n");
    exit(1);
}

$st = $pdo->prepare('SELECT id, status FROM categorias WHERE slug = ? AND deleted_at IS NULL LIMIT 1');
$st->execute([SLUG_CATEGORIA]);
$categoria = $st->fetch(PDO::FETCH_ASSOC) ?: null;
echo $categoria
    ? "Categoria ............... já existe (id {$categoria['id']}, {$categoria['status']})\n\n"
    : "Categoria ............... será criada (inativa)\n\n";

if ($dryRun) {
    echo "--dry-run: nada foi gravado.\n";
    exit(0);
}

// ------------------------------------------------------------------- textos
$descricaoCurta = 'A Nova Lei de Licitações do jeito que as bancas cobram: princípios, fase preparatória, modalidades, julgamento, habilitação, contratação direta, contratos, sanções e crimes, com os valores de 2026 e questões comentadas.';

$descricaoCompleta = <<<TXT
Curso preparatório para candidatos a concursos públicos cujo edital cobra a Lei de Licitações e Contratos Administrativos (Lei nº 14.133/2021). O conteúdo é construído a partir do texto vigente da lei, com as alterações posteriores, e dos valores atualizados para 2026 pelo Decreto nº 12.807/2025.

O percurso parte do âmbito de aplicação, dos princípios e das definições, passa pelos agentes públicos e pela fase preparatória (estudo técnico preliminar, termo de referência, matriz de riscos e pesquisa de preços) e segue para as modalidades, os critérios de julgamento e os regimes de execução. Em seguida, trabalha a fase externa: divulgação do edital, prazos mínimos, julgamento, habilitação, encerramento e recursos. Depois vêm a contratação direta, com a inexigibilidade e a dispensa, e os procedimentos auxiliares, como o sistema de registro de preços. Fecha com a formalização, a duração, a alteração e a extinção dos contratos, as infrações e sanções administrativas, o controle das contratações e os crimes em licitações do Código Penal.

São 20 horas-aula a distância, em seis módulos e uma avaliação final. Cada aula combina explicação objetiva, trechos da lei destacados, quadros comparativos, mapas mentais, alertas sobre as pegadinhas mais comuns e exercícios com gabarito comentado. Cada módulo termina com uma aula de revisão com questões no estilo das principais bancas, nos formatos de múltipla escolha e de certo ou errado.
TXT;

$objetivosEspecificos = implode("\n", [
    'Identificar o âmbito de aplicação, os princípios e as definições da Lei nº 14.133/2021.',
    'Descrever os agentes públicos do processo licitatório e os documentos da fase preparatória.',
    'Distinguir as modalidades de licitação, os critérios de julgamento e os regimes de execução.',
    'Aplicar os prazos mínimos, as regras de julgamento, de habilitação e de recursos da fase externa.',
    'Diferenciar inexigibilidade, dispensa e licitação dispensada, com os valores atualizados para 2026.',
    'Reconhecer os procedimentos auxiliares e as regras de formalização, garantia, duração, alteração e extinção dos contratos.',
    'Identificar as infrações, as sanções administrativas, as linhas de defesa do controle e os crimes em licitações.',
]);

$preRequisitosItens = implode("\n", [
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 20 horas-aula de estudo a distância.',
    'Não é necessário conhecimento jurídico prévio.',
]);

$produtoFinal = implode("\n", [
    'Resolver questões sobre a Lei nº 14.133/2021 no estilo das bancas, nos formatos de múltipla escolha e de certo ou errado.',
    'Escolher a modalidade, o critério de julgamento e o prazo mínimo corretos para um caso concreto.',
    'Decidir se um caso é de licitação, de dispensa ou de inexigibilidade.',
    'Reconhecer as alterações de palavra, número ou prazo que tornam uma assertiva sobre a lei errada.',
]);

$avaliacao = 'Questionário final obrigatório com 30 questões objetivas de quatro alternativas e correção automática: 10 sobre fundamentos, fase preparatória, modalidades e critérios de julgamento, 10 sobre fase externa, habilitação, recursos e contratação direta e 10 sobre procedimentos auxiliares, contratos, sanções, controle e crimes. Após o envio, a correção apresenta a resposta esperada e um comentário. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm gabarito comentado e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'Âmbito de aplicação, princípios e definições da Lei nº 14.133/2021. Agentes públicos: agente de contratação, comissão de contratação, pregoeiro, gestor e fiscal de contrato, segregação de funções. O processo licitatório e suas fases. Fase preparatória: estudo técnico preliminar, termo de referência, anteprojeto, projeto básico, matriz de riscos, pesquisa de preços e orçamento. Modalidades: pregão, concorrência, concurso, leilão e diálogo competitivo. Critérios de julgamento e regimes de execução. Divulgação do edital, prazos mínimos, apresentação de propostas e lances, julgamento, habilitação, encerramento, anulação e revogação. Recursos e pedido de reconsideração. Contratação direta: inexigibilidade, dispensa e licitação dispensada; valores atualizados para 2026 pelo Decreto nº 12.807/2025. Tratamento diferenciado de microempresas e empresas de pequeno porte. Procedimentos auxiliares: credenciamento, pré-qualificação, procedimento de manifestação de interesse, sistema de registro de preços e registro cadastral. Contratos: formalização, garantias, duração, execução, alteração, extinção, recebimento e pagamento. Infrações e sanções administrativas. Controle das contratações. Crimes em licitações e contratos administrativos (Código Penal, arts. 337-E a 337-P).';

$metodologia = 'Percurso a distância de 20 horas-aula em seis módulos e uma avaliação final, integralmente escrito e visual, sem vídeos. As aulas partem do texto vigente da lei e combinam explicação objetiva, citação destacada dos dispositivos, quadros comparativos, mapas mentais, esquemas, alertas de pegadinhas de prova e exercícios com gabarito comentado, que o cursista abre depois de responder. Cada módulo termina com uma aula de revisão com questões comentadas no estilo das principais bancas.';

$programatico = [];
$ordem = 0;
foreach ($modulos as $m) {
    $ordem++;
    $programatico[] = ['titulo' => sprintf('%d. %s (%d h/a)', $ordem, $m['titulo'], $m['ha']), 'itens' => $m['aulas']];
}
$programatico[] = ['titulo' => 'Avaliação final (2 h/a)', 'itens' => ['Questionário final: 30 questões objetivas']];

// ------------------------------------------------------------------- gravação
$pdo->beginTransaction();
try {
    if ($categoria) {
        $categoriaId = (int) $categoria['id'];
    } else {
        $pdo->prepare('INSERT INTO categorias (nome, slug, descricao, thumbnail, parent_id, ordem, status, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([NOME_CATEGORIA, SLUG_CATEGORIA, DESCRICAO_CATEGORIA, null, null, 25, 'inativo', $agora, $agora]);
        $categoriaId = (int) $pdo->lastInsertId();
    }

    $sql = 'INSERT INTO cursos_eventos
        (categoria_id, nome, slug, tipo, modalidade, descricao_curta, descricao_completa,
         carga_horaria, valor, valor_promocional, usar_turmas, permite_compra_lote,
         permite_compra_terceiros, certificado_previsto, em_promocao, destaque, ordem, status,
         exige_presenca, percentual_minimo_presenca, percentual_minimo_conclusao, exige_avaliacao,
         nota_minima, progresso_base, created_at, updated_at, objetivo_geral, objetivos_especificos,
         publico_alvo, pre_requisitos_texto, pre_requisitos_itens, ementa,
         conteudo_programatico_tipo, conteudo_programatico_modulos, metodologia, produto_final, avaliacao)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';

    $pdo->prepare($sql)->execute([
        $categoriaId,
        NOME_CURSO,
        SLUG_CURSO,
        'curso',
        'sob_demanda',
        $descricaoCurta,
        $descricaoCompleta,
        CARGA_HORARIA,
        0.00,   // preço ainda não definido — o curso nasce em rascunho
        null,
        1, 1, 1, 1,
        0,      // em_promocao
        0,      // destaque
        1,
        'rascunho',
        0,      // exige_presenca
        75.00,
        100.00, // percentual_minimo_conclusao
        0,      // exige_avaliacao (a régua é a do quiz, que exige aprovação)
        NOTA_MINIMA,
        'conteudo',
        $agora, $agora,
        'Ao final do curso, o candidato deverá ser capaz de interpretar e aplicar os dispositivos da Lei de Licitações e Contratos Administrativos (Lei nº 14.133/2021) da forma como são cobrados em provas de concursos públicos, reconhecendo as fases do processo licitatório, as modalidades e os critérios de julgamento, as hipóteses de contratação direta, as regras dos contratos e o regime de sanções e de controle.',
        $objetivosEspecificos,
        'Candidatos a concursos públicos cujo edital inclua a Lei nº 14.133/2021 (carreiras administrativas, de controle, tribunais, tribunais de contas, Ministério Público, polícias e áreas fiscais) e servidores que atuam ou vão atuar em compras e contratos públicos.',
        'Não há pré-requisito formal. Nenhum conhecimento jurídico prévio é exigido.',
        $preRequisitosItens,
        $ementa,
        'modulos',
        json_encode($programatico, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $metodologia,
        $produtoFinal,
        $avaliacao,
    ]);
    $cursoId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO curso_pessoas_vinculadas
        (curso_evento_id, usuario_id, nome, tipo_pessoa, ordem, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$cursoId, PROFESSOR_ID, PROFESSOR_NOME, 'professor', 1, 'ativo', $agora, $agora]);

    $pdo->prepare('INSERT INTO turmas
        (curso_evento_id, nome, slug, codigo, data_inicio, data_fim, inscricoes_abrem_em,
         inscricoes_encerram_em, local_nome, observacoes_publicas, exige_presenca,
         percentual_minimo_presenca, percentual_minimo_conclusao, exige_avaliacao, nota_minima,
         progresso_base, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $cursoId,
            'LICCON01-2027A', 'liccon01-2027a', 'LICCON01-2027A',
            $hoje, '2027-12-31',
            $hoje . ' 00:00:00', '2027-12-31 23:59:59',
            'Ambiente virtual Desbloqueia Cursos',
            'Turma a distância com 20 horas-aula de conteúdos assíncronos, no seu ritmo. O curso encerra com um questionário de 30 questões objetivas, com até três tentativas.',
            0, 75.00, 100.00, 0, NOTA_MINIMA, 'conteudo', 'planejada',
            $agora, $agora,
        ]);
    $turmaId = (int) $pdo->lastInsertId();

    $insModulo = $pdo->prepare('INSERT INTO conteudo_modulos
        (curso_evento_id, titulo, ordem, status, created_at, updated_at) VALUES (?,?,?,?,?,?)');
    $insItem = $pdo->prepare('INSERT INTO conteudo_itens
        (curso_evento_id, modulo_id, tipo, titulo, obrigatorio, ordem, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?)');
    $insHtml = $pdo->prepare('INSERT INTO conteudo_htmls (item_id, conteudo, created_at, updated_at) VALUES (?,?,?,?)');
    $insQuiz = $pdo->prepare('INSERT INTO conteudo_quizzes
        (item_id, instrucoes, tentativas_maximas, percentual_minimo, duracao_minutos, modo_selecao,
         acao_ao_expirar, evitar_repeticao_tentativas, permitir_banco_insuficiente,
         limite_caracteres_discursiva, exige_aprovacao, exibir_resultado_apos_envio,
         exibir_gabarito_apos_envio, exibir_comentarios_apos_envio, embaralhar_perguntas,
         embaralhar_alternativas, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $insBloco = $pdo->prepare('INSERT INTO conteudo_quiz_blocos
        (quiz_id, codigo, titulo, tipo_questao, quantidade_sortear, distribuicao_dificuldade_json,
         conta_para_percentual, obrigatorio_para_envio, ordem, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');

    $placeholder = '<!-- Aula ainda não produzida. Conteúdo HTML será gravado na fase de produção. -->';
    $itensCriados = [];
    $ordemModulo = 0;

    foreach ($modulos as $m) {
        $ordemModulo++;
        $insModulo->execute([$cursoId, sprintf('%02d. %s', $ordemModulo, $m['titulo']), $ordemModulo, 'publicado', $agora, $agora]);
        $moduloId = (int) $pdo->lastInsertId();
        $ordemItem = 0;
        foreach ($m['aulas'] as $aula) {
            $ordemItem++;
            $insItem->execute([$cursoId, $moduloId, 'html', $aula, 1, $ordemItem, 'rascunho', $agora, $agora]);
            $itemId = (int) $pdo->lastInsertId();
            $insHtml->execute([$itemId, $placeholder, $agora, $agora]);
            $itensCriados[] = [$ordemModulo, $itemId, $aula];
        }
    }

    $ordemModulo++;
    $insModulo->execute([$cursoId, sprintf('%02d. Avaliação final', $ordemModulo), $ordemModulo, 'publicado', $agora, $agora]);
    $moduloId = (int) $pdo->lastInsertId();
    $insItem->execute([$cursoId, $moduloId, 'quiz', 'Questionário final', 1, 1, 'rascunho', $agora, $agora]);
    $itemQuiz = (int) $pdo->lastInsertId();
    $insQuiz->execute([
        $itemQuiz,
        'Questionário final obrigatório: 30 questões objetivas de quatro alternativas — 10 sobre fundamentos, fase preparatória, modalidades e critérios de julgamento, 10 sobre fase externa, habilitação, recursos e contratação direta e 10 sobre procedimentos auxiliares, contratos, sanções, controle e crimes. Responda a todas. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
        3, NOTA_MINIMA, null, 'blocos', 'enviar', 1, 0, 5000,
        1, // exige_aprovacao
        1, 1, 1, 1, 1, $agora, $agora,
    ]);
    $quizId = (int) $pdo->lastInsertId();

    // Sem cota por dificuldade: com banco = 3x o sorteio, cotas arredondadas
    // fazem a 3a tentativa repetir questoes (ver seed do curso 130). O
    // equilibrio 20/60/20 fica garantido no banco, nao por tentativa.
    $ordemBloco = 0;
    foreach ($blocos as [$codigo, $titulo, $sorteia]) {
        $ordemBloco++;
        $insBloco->execute([$quizId, $codigo, $titulo, 'multipla_escolha', $sorteia, null, 1, 1, $ordemBloco, 'ativo', $agora, $agora]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Falhou, nada foi gravado: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Categoria ............ {$categoriaId}\n";
echo "Curso ................ {$cursoId} (rascunho)\n";
echo "Turma ................ {$turmaId} (LICCON01-2027A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

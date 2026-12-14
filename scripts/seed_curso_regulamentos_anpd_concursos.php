<?php
/**
 * Cria o curso "Regulamentos da ANPD para Concursos" (categoria Concursos, id 16),
 * com sua turma inicial (planejada). Quarto curso da categoria.
 *
 * Estrutura: 6 módulos de 4 aulas tipo=html (3 de conteúdo + 1 de revisão com
 * questões comentadas no estilo de banca, incluindo itens certo/errado) e avaliação
 * final com quiz de 30 questões em 3 blocos de 10, banco de 3× o sorteio (90).
 *
 * Idempotente: se o slug do curso já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_regulamentos_anpd_concursos.php [--dry-run]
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
const SLUG_CURSO = 'concursos-regulamentos-anpd';
const NOME_CURSO = 'Regulamentos da ANPD para Concursos';
const PROFESSOR_ID = 7; // FELIPE BOECK FERT — mesmo professor do curso 125 (OAB)
const PROFESSOR_NOME = 'FELIPE BOECK FERT';
const NOTA_MINIMA = 70.00; // 21 acertos em 30
const CARGA_HORARIA = 30;
const QUESTOES_QUIZ = 30;

/**
 * Módulos de conteúdo. 'ha' = horas-aula. A última aula de cada módulo é a
 * revisão com questões comentadas no estilo de banca.
 */
$modulos = [
    [
        'titulo' => 'A ANPD como agência reguladora',
        'ha' => 4,
        'aulas' => [
            'A Agência Nacional de Proteção de Dados: natureza, autonomia, estrutura e competências',
            'Como a ANPD regula: Lei das Agências Reguladoras, análise de impacto, consulta pública e avaliação de resultado regulatório',
            'A agenda regulatória 2025-2026 e o Enunciado CD/ANPD nº 1/2023',
            'Revisão do módulo 1: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Fiscalização',
        'ha' => 4,
        'aulas' => [
            'O Regulamento de Fiscalização: definições, deveres dos agentes regulados e regras processuais (Res. CD/ANPD nº 1/2021)',
            'Orientação, atuação preventiva e requerimentos',
            'Ciclo de monitoramento e mapa de temas prioritários (Res. CD/ANPD nº 10/2023 e nº 30/2025)',
            'Revisão do módulo 2: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Processo administrativo sancionador',
        'ha' => 5,
        'aulas' => [
            'Atuação repressiva e procedimento preparatório',
            'Instauração, instrução e decisão em primeira instância',
            'Recurso, cumprimento da decisão e revisão',
            'Revisão do módulo 3: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Sanções e dosimetria',
        'ha' => 5,
        'aulas' => [
            'O Regulamento de Dosimetria: sanções e classificação das infrações (Res. CD/ANPD nº 4/2023)',
            'Advertência, multas e demais sanções: critérios de aplicação e proporcionalidade',
            'O cálculo da multa simples passo a passo (Apêndices I e II)',
            'Revisão do módulo 4: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Obrigações dos agentes de tratamento',
        'ha' => 6,
        'aulas' => [
            'Comunicação de incidente de segurança (Res. CD/ANPD nº 15/2024)',
            'O encarregado pelo tratamento de dados pessoais (Res. CD/ANPD nº 18/2024)',
            'Agentes de tratamento de pequeno porte (Res. CD/ANPD nº 2/2022)',
            'Revisão do módulo 5: questões comentadas no estilo de banca',
        ],
    ],
    [
        'titulo' => 'Transferência internacional de dados',
        'ha' => 4,
        'aulas' => [
            'O Regulamento de Transferência Internacional: conceitos, requisitos e mecanismos (Res. CD/ANPD nº 19/2024)',
            'Cláusulas-padrão contratuais, cláusulas específicas e normas corporativas globais',
            'Decisão de adequação e o reconhecimento da União Europeia (Res. CD/ANPD nº 32/2026)',
            'Revisão do módulo 6: questões comentadas no estilo de banca',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['REGULACAO_FISCALIZACAO', 'A ANPD como reguladora e a fiscalização (módulos 1 e 2)', 10, 30],
    ['SANCIONADOR_DOSIMETRIA', 'Processo sancionador, sanções e dosimetria (módulos 3 e 4)', 10, 30],
    ['AGENTES_TRANSFERENCIA', 'Obrigações dos agentes e transferência internacional (módulos 5 e 6)', 10, 30],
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
$descricaoCurta = 'Os regulamentos da ANPD do jeito que as bancas cobram: fiscalização, processo sancionador, dosimetria, incidentes, encarregado, pequeno porte e transferência internacional.';

$descricaoCompleta = <<<TXT
Curso preparatório para candidatos a concursos na área de proteção de dados, em especial o concurso da própria Agência Nacional de Proteção de Dados (ANPD). Enquanto a LGPD é a base de qualquer edital da área, quem vai trabalhar na agência precisa dominar também as normas que ela edita. Este curso trata só desses regulamentos, a partir do texto oficial vigente.

O percurso começa pela ANPD como agência reguladora, depois da Lei nº 15.352/2026: natureza, autonomia, competências e o modo como ela edita normas, com análise de impacto regulatório, consulta pública, agenda regulatória e avaliação de resultado regulatório. Em seguida, percorre o Regulamento de Fiscalização e do Processo Administrativo Sancionador (Resolução CD/ANPD nº 1/2021), com o ciclo de monitoramento e o mapa de temas prioritários, e o Regulamento de Dosimetria (Resolução CD/ANPD nº 4/2023), com o cálculo da multa passo a passo. Fecha com as obrigações dos agentes de tratamento (comunicação de incidente de segurança, encarregado e agentes de pequeno porte) e com a transferência internacional de dados, incluindo as cláusulas-padrão contratuais e o reconhecimento da União Europeia.

São 30 horas-aula a distância, em seis módulos e uma avaliação final. Cada aula combina explicação objetiva, trechos das resoluções destacados, quadros comparativos, mapas mentais, alertas sobre as pegadinhas mais comuns e exercícios com gabarito comentado. Cada módulo termina com uma aula de revisão com questões de múltipla escolha e itens de certo ou errado no estilo Cebraspe, além de uma lei seca anotada das resoluções estudadas. Recomenda-se ter estudado antes a LGPD, tema do curso Fundamentos da LGPD para Concursos.
TXT;

$objetivosEspecificos = implode("\n", [
    'Descrever a natureza, a autonomia, a estrutura e as competências da ANPD como agência reguladora.',
    'Explicar como a ANPD edita normas: análise de impacto regulatório, consulta pública, agenda regulatória e avaliação de resultado regulatório.',
    'Aplicar as regras de fiscalização da Resolução CD/ANPD nº 1/2021: deveres dos agentes regulados, monitoramento, orientação e atuação preventiva.',
    'Percorrer as fases do processo administrativo sancionador, com seus prazos e recursos.',
    'Classificar infrações e calcular a multa simples segundo o Regulamento de Dosimetria.',
    'Aplicar os regulamentos de comunicação de incidente, do encarregado e dos agentes de pequeno porte.',
    'Identificar os mecanismos de transferência internacional de dados e os efeitos de uma decisão de adequação.',
]);

$preRequisitosItens = implode("\n", [
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 30 horas-aula de estudo a distância.',
    'Recomendável conhecer a LGPD (Lei nº 13.709/2018).',
]);

$produtoFinal = implode("\n", [
    'Resolver questões sobre os regulamentos da ANPD no estilo das bancas, nos formatos de múltipla escolha e de certo ou errado.',
    'Calcular o valor-base e o valor final de uma multa simples a partir dos apêndices do Regulamento de Dosimetria.',
    'Reconhecer as alterações de palavra que tornam uma assertiva sobre um regulamento errada.',
    'Localizar nas resoluções os dispositivos mais cobrados de cada tema.',
]);

$avaliacao = 'Questionário final obrigatório com 30 questões objetivas de quatro alternativas e correção automática: 10 sobre a ANPD como reguladora e a fiscalização, 10 sobre o processo sancionador, as sanções e a dosimetria e 10 sobre as obrigações dos agentes de tratamento e a transferência internacional. Após o envio, a correção apresenta a resposta esperada e um comentário. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm gabarito comentado e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'A ANPD como agência reguladora: natureza, autonomia, estrutura e competências (LGPD e Lei nº 15.352/2026). Processo normativo das agências reguladoras (Lei nº 13.848/2019): análise de impacto regulatório, consulta pública e agenda regulatória; agenda de avaliação de resultado regulatório (Resolução CD/ANPD nº 5/2023); agenda regulatória 2025-2026 (Resoluções CD/ANPD nº 23/2024 e nº 31/2025); Enunciado CD/ANPD nº 1/2023. Regulamento do Processo de Fiscalização e do Processo Administrativo Sancionador (Resolução CD/ANPD nº 1/2021): deveres dos agentes regulados, monitoramento, orientação, atuação preventiva, atuação repressiva, instauração, instrução, decisão, recurso, cumprimento e revisão; mapas de temas prioritários (Resoluções CD/ANPD nº 10/2023 e nº 30/2025). Regulamento de Dosimetria e Aplicação de Sanções Administrativas (Resolução CD/ANPD nº 4/2023). Regulamento de Comunicação de Incidente de Segurança (Resolução CD/ANPD nº 15/2024). Regulamento sobre a atuação do encarregado (Resolução CD/ANPD nº 18/2024). Regulamento para agentes de tratamento de pequeno porte (Resolução CD/ANPD nº 2/2022). Regulamento de Transferência Internacional de Dados e cláusulas-padrão contratuais (Resolução CD/ANPD nº 19/2024) e reconhecimento da União Europeia (Resolução CD/ANPD nº 32/2026).';

$metodologia = 'Percurso a distância de 30 horas-aula em seis módulos e uma avaliação final, integralmente escrito e visual, sem vídeos. As aulas partem do texto vigente das resoluções da ANPD e combinam explicação objetiva, citação destacada dos dispositivos, quadros comparativos, mapas mentais, esquemas, alertas de pegadinhas de prova e exercícios com gabarito comentado, que o cursista abre depois de responder. Cada módulo termina com uma aula de revisão com questões de múltipla escolha e itens de certo ou errado no estilo Cebraspe.';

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
        'Ao final do curso, o candidato deverá ser capaz de interpretar e aplicar os regulamentos da Agência Nacional de Proteção de Dados da forma como são cobrados em provas de concursos públicos, em especial no concurso da própria agência, reconhecendo o processo normativo, as regras de fiscalização e do processo sancionador, a dosimetria das sanções, as obrigações dos agentes de tratamento e a transferência internacional de dados.',
        $objetivosEspecificos,
        'Candidatos a concursos na área de proteção de dados, em especial o da Agência Nacional de Proteção de Dados (ANPD), e candidatos a concursos cujo edital inclua os regulamentos da ANPD.',
        'Não há pré-requisito formal. Recomenda-se conhecer a LGPD antes de iniciar.',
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
            'ANPDCON01-2027A', 'anpdcon01-2027a', 'ANPDCON01-2027A',
            $hoje, '2027-12-31',
            $hoje . ' 00:00:00', '2027-12-31 23:59:59',
            'Ambiente virtual Desbloqueia Cursos',
            'Turma a distância com 30 horas-aula de conteúdos assíncronos, no seu ritmo. O curso encerra com um questionário de 30 questões objetivas, com até três tentativas.',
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
        'Questionário final obrigatório: 30 questões objetivas de quatro alternativas — 10 sobre fundamentos, conceitos e princípios, 10 sobre bases legais, direitos e agentes de tratamento e 10 sobre governança, segurança, ANPD e sanções. Responda a todas. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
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
echo "Turma ................ {$turmaId} (ANPDCON01-2027A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

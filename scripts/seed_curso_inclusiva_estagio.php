<?php
/**
 * Cria o curso "Prepare-se para o estágio | Introdução à Educação Inclusiva" e sua
 * turma inicial (planejada). Terceiro curso da coleção (130 TEA, 131 TDAH).
 *
 * Estrutura: 4 módulos de conteúdo (17 aulas tipo=html) e o módulo de avaliação
 * final com um quiz de 20 questões em 3 blocos de sorteio: 7 cenas de Educação
 * Infantil, 7 de Anos Iniciais e 6 de fundamentos (panorama, princípios e
 * recursos). Banco de 3× o sorteio em cada bloco, para 3 tentativas sem repetir.
 *
 * Idempotente: se o slug já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_inclusiva_estagio.php [--dry-run]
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

const SLUG_CURSO = 'estagio-introducao-educacao-inclusiva';
const NOME_CURSO = 'Prepare-se para o estágio | Introdução à Educação Inclusiva';
const PROFESSOR_ID = 46; // NORMA RODRIGUES DOS SANTOS — mesma dos cursos 116 e 130
const PROFESSOR_NOME = 'NORMA RODRIGUES DOS SANTOS';
const CATEGORIA_ID = 3;  // Cursos Formativos
const NOTA_MINIMA = 70.00; // 14 acertos em 20

/**
 * Módulos de conteúdo. 'ha' = horas-aula da ementa; o número de aulas é
 * proporcional (6 h/a → 3 aulas, 10 h/a → 4, 12 h/a → 5). A última aula de
 * cada módulo é a atividade de aplicação descrita na ementa.
 */
$modulos = [
    [
        'titulo' => 'Panorama da educação especial no Brasil e no mundo',
        'ha' => 8,
        'aulas' => [
            'Boas-vindas: o que é educação inclusiva e por que ela chega ao estágio',
            'Da exclusão à inclusão: segregação, integração e inclusão na história da escola',
            'Marcos internacionais e brasileiros: das declarações às leis',
            'Atividade de aplicação: a mesma sala vista como integração e como inclusão',
        ],
    ],
    [
        'titulo' => 'Princípios que fundamentam a educação inclusiva',
        'ha' => 8,
        'aulas' => [
            'Direito de todos à educação: estar, participar e aprender',
            'Deficiência e barreiras: o que a escola pode remover',
            'Diferença, equidade e expectativas altas para todos',
            'Atividade de aplicação: reconhecer barreiras e reescrever falas que limitam',
        ],
    ],
    [
        'titulo' => 'Como colocar a inclusão em prática na educação',
        'ha' => 14,
        'aulas' => [
            'Planejar para todos desde o início: o Desenho Universal para a Aprendizagem',
            'Adaptar sem empobrecer: preservar o objetivo de aprendizagem',
            'Quem faz o quê: regente, AEE, profissional de apoio, família e estagiário',
            'Educação Infantil: brincar, participar e conviver',
            'Atividade de aplicação: o convite da turma e a história que todos podem tocar',
        ],
    ],
    [
        'titulo' => 'Recursos e tecnologias de apoio à inclusão',
        'ha' => 8,
        'aulas' => [
            'Tecnologia assistiva: da baixa à alta tecnologia',
            'Comunicação e acesso: Libras, Braille, comunicação alternativa e recursos visuais',
            'Sala de recursos multifuncionais e o atendimento educacional especializado',
            'Atividade de aplicação: escolher um recurso, combinar com o regente e verificar se ajudou',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['EDUCACAO_INFANTIL', 'Cenas da Educação Infantil', 7, 21],
    ['ANOS_INICIAIS', 'Cenas dos Anos Iniciais', 7, 21],
    ['CONCEITOS', 'Panorama, princípios e recursos da educação inclusiva', 6, 18],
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
if ($totalHa !== 40) {
    throw new RuntimeException("A soma das horas-aula deu {$totalHa}; a ementa fecha em 40.");
}
if ($totalSorteio !== 20) {
    throw new RuntimeException("O quiz final sorteia {$totalSorteio}; a ementa pede 20.");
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

if ($dryRun) {
    echo "--dry-run: nada foi gravado.\n";
    exit(0);
}

// ------------------------------------------------------------------- textos
$descricaoCurta = 'Fundamentos, marcos legais e práticas para incluir todas as crianças desde o primeiro dia de estágio.';

$descricaoCompleta = <<<TXT
Curso de preparação para estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental e querem entender o que é educação inclusiva e como ela acontece na sala de aula.

O percurso vai da história à prática. Primeiro, como a escola passou da exclusão e da segregação à integração e, depois, à inclusão, e quais declarações internacionais e leis brasileiras sustentam esse caminho. Em seguida, os princípios: o direito de todos de estar, participar e aprender, e a ideia de que a deficiência se manifesta no encontro com barreiras que a escola pode remover. Na prática, situações do estágio: numa roda de história, uma criança de quatro anos com baixa visão fica olhando o chão enquanto o livro passa; no 3º ano, enquanto a turma escreve um convite, um aluno com deficiência intelectual recebe uma folha de colorir. Em cada cena, o cursista identifica a barreira, propõe ao professor regente um apoio que preserve o objetivo de aprendizagem e define como verificar se a criança participou. Por fim, os recursos: tecnologia assistiva de baixa e alta tecnologia, Libras, Braille, comunicação alternativa e o atendimento educacional especializado.

São 40 horas-aula a distância, em quatro módulos e uma avaliação final, com textos, ilustrações, mapas mentais, cards, esquemas, casos práticos e exercícios com devolutiva comentada. O percurso é integralmente escrito e visual, sem vídeos, e pode ser concluído antes do início do estágio.
TXT;

$objetivosEspecificos = implode("\n", [
    'Distinguir exclusão, segregação, integração e inclusão e situar os principais marcos internacionais e brasileiros da educação inclusiva.',
    'Explicar os princípios da educação inclusiva: o direito de todos à educação, a deficiência compreendida a partir das barreiras e a equidade com expectativas altas para todos.',
    'Planejar e adaptar atividades com apoio nos princípios do Desenho Universal para a Aprendizagem, preservando o objetivo de aprendizagem.',
    'Reconhecer as atribuições do professor regente, do atendimento educacional especializado, do profissional de apoio, da família e do estagiário.',
    'Selecionar recursos e tecnologias de apoio, da baixa à alta tecnologia, e verificar se favoreceram a participação e a autonomia da criança.',
]);

$preRequisitosItens = implode("\n", [
    'Estar cursando licenciatura ou prestes a iniciar o estágio supervisionado.',
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 40 horas-aula de estudo a distância.',
]);

$produtoFinal = implode("\n", [
    'Identificar, numa situação de sala, a barreira que impede uma criança de participar.',
    'Distinguir uma prática de integração de uma prática de inclusão.',
    'Propor ao professor regente um apoio ou recurso que preserve o objetivo de aprendizagem.',
    'Indicar que evidência permitiria verificar se o apoio favoreceu a participação e a autonomia.',
]);

$avaliacao = 'Questionário final obrigatório com 20 questões objetivas e correção automática: 7 com situações da Educação Infantil, 7 com situações dos Anos Iniciais e 6 sobre panorama, princípios e recursos da educação inclusiva. Após o envio, a correção apresenta a resposta esperada e uma breve justificativa. A aprovação exige pelo menos 14 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm devolutiva comentada e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'Panorama da educação especial no Brasil e em outros países: exclusão, segregação, integração e inclusão; marcos internacionais e legislação brasileira. Princípios que fundamentam a educação inclusiva: direito à educação, modelo social da deficiência, remoção de barreiras, equidade e participação. Práticas inclusivas na Educação Infantil e nos Anos Iniciais: planejamento com base no Desenho Universal para a Aprendizagem, adaptações que preservam o objetivo de aprendizagem, trabalho colaborativo entre professor regente, atendimento educacional especializado, profissional de apoio, família e estagiário. Recursos e tecnologias de apoio à inclusão: tecnologia assistiva, Libras, Braille, comunicação alternativa e sala de recursos multifuncionais.';

$metodologia = 'Percurso a distância de 40 horas-aula em quatro módulos e uma avaliação final, integralmente escrito e visual, sem vídeos. Cada aula combina texto explicativo, cenas escolares, ilustrações, cards de síntese, mapas mentais, esquemas e exercícios com devolutiva comentada, que o cursista abre depois de responder. Cada módulo termina com uma atividade de aplicação baseada em caso prático. As análises partem sempre da barreira que impede a participação, do objetivo de aprendizagem da turma e do efeito do apoio oferecido. Todas as atividades podem ser realizadas antes do início do estágio.';

$programatico = [];
$ordem = 0;
foreach ($modulos as $m) {
    $ordem++;
    $programatico[] = ['titulo' => sprintf('%d. %s (%d h/a)', $ordem, $m['titulo'], $m['ha']), 'itens' => $m['aulas']];
}
$programatico[] = ['titulo' => 'Avaliação final (2 h/a)', 'itens' => ['Questionário final: 20 questões objetivas']];

// ------------------------------------------------------------------- gravação
$pdo->beginTransaction();
try {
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
        CATEGORIA_ID,
        NOME_CURSO,
        SLUG_CURSO,
        'curso',
        'sob_demanda',
        $descricaoCurta,
        $descricaoCompleta,
        40,     // horas-aula; duração em minutos da hora-aula ainda a definir
        0.00,   // preço ainda não definido — o curso nasce em rascunho
        null,
        1, 1, 1, 1,
        0,      // em_promocao
        0,      // destaque
        32,
        'rascunho',
        0,      // exige_presenca
        75.00,
        100.00, // percentual_minimo_conclusao
        0,      // exige_avaliacao (a régua é a do quiz, que exige aprovação)
        NOTA_MINIMA,
        'conteudo',
        $agora, $agora,
        'Ao final do curso, o licenciando deverá ser capaz de reconhecer as barreiras que impedem uma criança de participar, propor ao professor regente um apoio ou recurso que preserve o objetivo de aprendizagem e verificar se esse apoio favoreceu a participação e a autonomia.',
        $objetivosEspecificos,
        'Estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental.',
        'Não há pré-requisito formal além de estar cursando licenciatura. Nenhum conhecimento prévio sobre educação especial é exigido.',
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
            'INCEST01-2026A', 'incest01-2026a', 'INCEST01-2026A',
            $hoje, '2027-06-30',
            $hoje . ' 00:00:00', '2027-06-30 23:59:59',
            'Ambiente virtual Desbloqueia Cursos',
            'Turma a distância com 40 horas-aula de conteúdos assíncronos, que podem ser concluídos antes do primeiro dia de estágio. O curso encerra com um questionário de 20 questões objetivas, com até três tentativas.',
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
        'Questionário final obrigatório: 20 questões objetivas — 7 situações da Educação Infantil, 7 situações dos Anos Iniciais e 6 sobre panorama, princípios e recursos da educação inclusiva. Responda a todas. A aprovação exige pelo menos 14 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
        3, NOTA_MINIMA, null, 'blocos', 'enviar', 1, 0, 5000,
        1, // exige_aprovacao
        1, 1, 1, 1, 1, $agora, $agora,
    ]);
    $quizId = (int) $pdo->lastInsertId();

    // Sem cota por dificuldade. Com banco = 3x o sorteio, as cotas arredondadas
    // (3/7/2 em 12) nao fecham com o banco 7/22/7, e a 3a tentativa repetia 6
    // questoes (simulado com QuizSorteioService em 2026-11-30). Sem cota, o
    // sorteio usa o bloco inteiro priorizando ineditas: 90 distintas em 3
    // tentativas. O equilibrio 20/60/20 fica garantido no banco, nao por tentativa.
    $dificuldade = null;
    $ordemBloco = 0;
    foreach ($blocos as [$codigo, $titulo, $sorteia]) {
        $ordemBloco++;
        $insBloco->execute([$quizId, $codigo, $titulo, 'multipla_escolha', $sorteia, $dificuldade, 1, 1, $ordemBloco, 'ativo', $agora, $agora]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Falhou, nada foi gravado: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Curso ................ {$cursoId} (rascunho)\n";
echo "Turma ................ {$turmaId} (INCEST01-2026A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

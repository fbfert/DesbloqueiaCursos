<?php
/**
 * Cria o curso "Prepare-se para o estágio | Transtornos Psiquiátricos na Infância e
 * Adolescência" e sua turma inicial (planejada). Quarto curso da coleção (130 TEA,
 * 131 TDAH, 132 Educação Inclusiva). Lente escolar: sem critérios diagnósticos,
 * sem medicação, sem conduta clínica.
 *
 * Estrutura: 4 módulos (17 aulas tipo=html) e avaliação final com quiz de 20
 * questões em 3 blocos (7 EI, 7 AI, 6 fundamentos), banco de 3× o sorteio.
 *
 * Idempotente: se o slug já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_transtornos_estagio.php [--dry-run]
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

const SLUG_CURSO = 'estagio-transtornos-psiquiatricos-infancia-adolescencia';
const NOME_CURSO = 'Prepare-se para o estágio | Transtornos Psiquiátricos na Infância e Adolescência';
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
        'titulo' => 'Psiquiatria infantil e neurodesenvolvimento',
        'ha' => 8,
        'aulas' => [
            'Boas-vindas: saúde mental na infância e o que ela tem a ver com o estágio',
            'Neurodesenvolvimento: o que muda com a idade na atenção, na linguagem, no comportamento e nas emoções',
            'Fase, dificuldade ou transtorno: quem diagnostica e qual é o papel da escola',
            'Atividade de aplicação: da preocupação ao registro, sem rótulo',
        ],
    ],
    [
        'titulo' => 'Deficiência intelectual, TEA, TDAH e alterações da linguagem',
        'ha' => 12,
        'aulas' => [
            'Deficiência intelectual: aprender com apoio e com expectativas altas',
            'Transtorno do espectro autista: comunicação, interação, interesses e sensorialidade na escola',
            'TDAH: atenção, atividade e autorregulação na rotina da sala',
            'Alterações da linguagem e da fala: quando a comunicação pede atenção',
            'Atividade de aplicação: quatro crianças, a mesma roda e a mesma folha',
        ],
    ],
    [
        'titulo' => 'Transtornos que afetam a aprendizagem',
        'ha' => 8,
        'aulas' => [
            'Dificuldade ou transtorno de aprendizagem: o que a escola precisa saber',
            'Leitura e escrita: dislexia e outras dificuldades na alfabetização',
            'Matemática: discalculia e dificuldades com números e cálculo',
            'Atividade de aplicação: o caderno de Bianca, ajustar sem rebaixar',
        ],
    ],
    [
        'titulo' => 'Transtornos de conduta, quadros de ansiedade e fobias',
        'ha' => 10,
        'aulas' => [
            'Comportamentos desafiadores e transtornos de conduta: o que o comportamento comunica',
            'Ansiedade na infância: preocupação, medo e evitação na escola',
            'Medos, fobias e ansiedade de separação: acolher sem reforçar a evitação',
            'Atividade de aplicação: a criança que não quer entrar e o colega que empurra',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['EDUCACAO_INFANTIL', 'Cenas da Educação Infantil', 7, 21],
    ['ANOS_INICIAIS', 'Cenas dos Anos Iniciais', 7, 21],
    ['CONCEITOS', 'Neurodesenvolvimento, quadros e papel da escola', 6, 18],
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
$descricaoCurta = 'O que são os transtornos mais comuns na infância e como a escola acolhe, observa e apoia, sem diagnosticar.';

$descricaoCompleta = <<<TXT
Curso de preparação para estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental e querem entender os transtornos mentais e do neurodesenvolvimento mais presentes na infância, e o que a escola pode fazer diante deles.

O percurso começa pelo neurodesenvolvimento: o que muda com a idade e como distinguir uma fase do desenvolvimento, uma dificuldade e um transtorno, lembrando que o diagnóstico é tarefa de profissionais de saúde. Depois apresenta, em linguagem acessível, a deficiência intelectual, o transtorno do espectro autista, o TDAH, as alterações da linguagem, os transtornos que afetam a aprendizagem, os comportamentos desafiadores e os transtornos de conduta, a ansiedade e as fobias. Para cada quadro, o curso mostra como ele pode aparecer na escola, o que ele não é e que apoios pedagógicos favorecem a participação. Em situações do estágio, como a criança de cinco anos que chora na porta todas as manhãs ou o aluno do 4º ano que empurra os colegas no recreio, o cursista separa o que viu do que supõe, propõe ao professor regente um apoio e define como verificar se ele ajudou.

São 40 horas-aula a distância, em quatro módulos e uma avaliação final, com textos, ilustrações, mapas mentais, cards, esquemas, casos práticos e exercícios com devolutiva comentada. O percurso é integralmente escrito e visual, sem vídeos, e pode ser concluído antes do início do estágio. O curso não forma para diagnóstico nem para intervenção clínica: forma para a atuação pedagógica do estagiário, em parceria com o professor regente e a equipe escolar.
TXT;

$objetivosEspecificos = implode("\n", [
    'Relacionar psiquiatria infantil e neurodesenvolvimento e distinguir fase do desenvolvimento, dificuldade e transtorno, reconhecendo que o diagnóstico cabe a profissionais de saúde.',
    'Explicar, em linguagem acessível, a deficiência intelectual, o transtorno do espectro autista, o TDAH e as alterações da linguagem, e como cada um pode aparecer na escola.',
    'Diferenciar dificuldades de aprendizagem de transtornos que afetam a aprendizagem e propor ajustes que preservem o objetivo da atividade.',
    'Compreender comportamentos desafiadores, transtornos de conduta, ansiedade e fobias como formas de sofrimento ou comunicação, e responder com acolhimento, previsibilidade e apoio, sem punição nem exposição.',
    'Registrar o que foi observado, propor ao professor regente um apoio e reconhecer quando a situação deve ser levada imediatamente à equipe escolar.',
]);

$preRequisitosItens = implode("\n", [
    'Estar cursando licenciatura ou prestes a iniciar o estágio supervisionado.',
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 40 horas-aula de estudo a distância.',
]);

$produtoFinal = implode("\n", [
    'Descrever uma situação de sala separando o que foi observado das hipóteses, sem rótulo nem diagnóstico.',
    'Reconhecer como os quadros estudados podem aparecer na Educação Infantil e nos Anos Iniciais.',
    'Propor ao professor regente um apoio pedagógico que preserve o objetivo de aprendizagem.',
    'Identificar situações que exigem comunicação imediata ao regente e à equipe escolar.',
]);

$avaliacao = 'Questionário final obrigatório com 20 questões objetivas e correção automática: 7 com situações da Educação Infantil, 7 com situações dos Anos Iniciais e 6 sobre neurodesenvolvimento, características dos quadros e papel da escola. Após o envio, a correção apresenta a resposta esperada e uma breve justificativa. A aprovação exige pelo menos 14 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm devolutiva comentada e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'Relação entre psiquiatria infantil e neurodesenvolvimento: desenvolvimento típico, fase, dificuldade e transtorno; diagnóstico como atribuição de profissionais de saúde e papel da escola. Deficiência intelectual, transtorno do espectro autista, transtorno do déficit de atenção com hiperatividade e alterações da linguagem e da fala. Transtornos que afetam a aprendizagem: leitura, escrita e matemática. Comportamentos desafiadores e transtornos de conduta, quadros de ansiedade, medos e fobias na infância. Observação, registro, acolhimento e apoio pedagógico em parceria com o professor regente, a equipe escolar e a família.';

$metodologia = 'Percurso a distância de 40 horas-aula em quatro módulos e uma avaliação final, integralmente escrito e visual, sem vídeos. Cada aula combina texto explicativo, cenas escolares, ilustrações, cards de síntese, mapas mentais, esquemas e exercícios com devolutiva comentada, que o cursista abre depois de responder. Cada módulo termina com uma atividade de aplicação baseada em caso prático. As análises partem sempre do que foi observado na rotina escolar, do que a própria criança comunica e do efeito do apoio oferecido sobre a participação e o bem-estar. Todas as atividades podem ser realizadas antes do início do estágio.';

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
        33,
        'rascunho',
        0,      // exige_presenca
        75.00,
        100.00, // percentual_minimo_conclusao
        0,      // exige_avaliacao (a régua é a do quiz, que exige aprovação)
        NOTA_MINIMA,
        'conteudo',
        $agora, $agora,
        'Ao final do curso, o licenciando deverá ser capaz de reconhecer como os transtornos mais frequentes na infância podem aparecer na escola, registrar o que observa sem rotular nem diagnosticar, propor ao professor regente um apoio pedagógico e verificar se esse apoio favoreceu a participação e o bem-estar da criança.',
        $objetivosEspecificos,
        'Estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental.',
        'Não há pré-requisito formal além de estar cursando licenciatura. Nenhum conhecimento prévio de psicologia ou psiquiatria é exigido.',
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
            'TPIEST01-2026A', 'tpiest01-2026a', 'TPIEST01-2026A',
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
        'Questionário final obrigatório: 20 questões objetivas — 7 situações da Educação Infantil, 7 situações dos Anos Iniciais e 6 sobre neurodesenvolvimento, características dos quadros e papel da escola. Responda a todas. A aprovação exige pelo menos 14 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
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
echo "Turma ................ {$turmaId} (TPIEST01-2026A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

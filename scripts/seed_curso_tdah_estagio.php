<?php
/**
 * Cria o curso "Prepare-se para o estágio | TDAH na Educação Infantil e nos Anos
 * Iniciais" e sua turma inicial (planejada). Mesma estrutura do curso 130 (TEA).
 *
 * Estrutura: 6 módulos de conteúdo (25 aulas tipo=html, carga proporcional às
 * horas-aula de cada módulo) e o módulo de avaliação final com um quiz de 30
 * questões em 3 blocos de sorteio: 12 cenas de Educação Infantil, 12 cenas de
 * Anos Iniciais e 6 de conceitos/observação/atribuições do estagiário. Banco de
 * 3× o sorteio em cada bloco, para 3 tentativas sem repetir questão.
 *
 * Os exercícios com devolutiva comentada ficam DENTRO das aulas (<details>),
 * sem nota e sem correção humana — mesma decisão do curso 130.
 *
 * Idempotente: se o slug já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_tdah_estagio.php [--dry-run]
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

const SLUG_CURSO = 'estagio-tdah-educacao-infantil-anos-iniciais';
const NOME_CURSO = 'Prepare-se para o estágio | TDAH na Educação Infantil e nos Anos Iniciais';
const PROFESSOR_ID = 46; // NORMA RODRIGUES DOS SANTOS — mesma dos cursos 116 e 130
const PROFESSOR_NOME = 'NORMA RODRIGUES DOS SANTOS';
const CATEGORIA_ID = 3;  // Cursos Formativos
const NOTA_MINIMA = 70.00; // 21 acertos em 30

/**
 * Módulos de conteúdo. 'ha' = horas-aula da ementa; o número de aulas é
 * proporcional (6 h/a → 3 aulas, 10 h/a → 4, 12 h/a → 5). A última aula de
 * cada módulo é a atividade de aplicação descrita na ementa.
 */
$modulos = [
    [
        'titulo' => 'Compreender o TDAH na infância',
        'ha' => 6,
        'aulas' => [
            'Boas-vindas: o que é o TDAH visto da sala de aula',
            'Desatenção, hiperatividade e impulsividade: idade, exigência da atividade e impacto',
            'Atividade de aplicação: duas cenas de sala e as perguntas sobre o que cada criança já consegue fazer',
        ],
    ],
    [
        'titulo' => 'Aprender a observar no estágio',
        'ha' => 12,
        'aulas' => [
            'Observar não é avaliar: observação pedagógica e avaliação clínica',
            'Antes, durante e depois: onde a dificuldade aparece na atividade',
            'Instruções, espera, materiais, início e retomada: o que observar em cada momento',
            'Idade, instrução oferecida e efeito na participação: o contexto do registro',
            'Atividade de aplicação: transformar “ele nunca presta atenção” em um registro útil',
        ],
    ],
    [
        'titulo' => 'Organizar o ambiente, o tempo e as instruções',
        'ha' => 10,
        'aulas' => [
            'Começar, acompanhar e concluir: apoios para cada etapa da atividade',
            'Instruções em etapas e lembretes visuais',
            'Movimento com propósito e devolutivas específicas',
            'Atividade de aplicação: reescrever uma orientação de quatro ações e criar o card do próximo passo',
        ],
    ],
    [
        'titulo' => 'Educação Infantil: brincar, esperar a vez e mudar de atividade',
        'ha' => 12,
        'aulas' => [
            'Rodas e jogos: tempo de espera e necessidade de movimento',
            'Esperar a vez: organizar a espera para que a criança continue no jogo',
            'Transições: do parque para a sala e de uma atividade para outra',
            'Mediar conflitos para que todos continuem brincando',
            'Atividade de aplicação: quando é a minha vez? O jogo de percurso e a volta do parque',
        ],
    ],
    [
        'titulo' => 'Anos Iniciais: apoiar a organização e a aprendizagem',
        'ha' => 12,
        'aulas' => [
            'Onde está a dificuldade: compreender o conteúdo, organizar os materiais ou seguir a sequência',
            'Leitura e escrita: apresentar a proposta e apoiar a organização',
            'Matemática: do raciocínio oral ao registro na folha',
            'Retomar depois de uma interrupção',
            'Atividade de aplicação: ela sabe resolver, mas a folha fica em branco',
        ],
    ],
    [
        'titulo' => 'Trabalhar com o regente e acompanhar o que funcionou',
        'ha' => 6,
        'aulas' => [
            'Quem oferece o apoio, como ouvir a criança e quando rever a estratégia',
            'Registros que contribuem para o diálogo da equipe escolar com a família',
            'Atividade de aplicação: a professora atende vários grupos e o aluno pede ajuda a cada etapa',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['EDUCACAO_INFANTIL', 'Cenas da Educação Infantil', 12, 36],
    ['ANOS_INICIAIS', 'Cenas dos Anos Iniciais', 12, 36],
    ['CONCEITOS', 'Fundamentos do TDAH, observação pedagógica e papel do estagiário', 6, 18],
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
if ($totalHa !== 60) {
    throw new RuntimeException("A soma das horas-aula deu {$totalHa}; a ementa fecha em 60.");
}
if ($totalSorteio !== 30) {
    throw new RuntimeException("O quiz final sorteia {$totalSorteio}; a ementa pede 30.");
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
$descricaoCurta = 'Como organizar a rotina, orientar as atividades e apoiar crianças com TDAH na sala de aula.';

$descricaoCompleta = <<<TXT
Curso de preparação para estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental e querem chegar ao primeiro dia sabendo observar e apoiar crianças com Transtorno do Déficit de Atenção com Hiperatividade (TDAH).

O percurso parte da rotina escolar. Em um jogo de percurso, uma criança de cinco anos pega o dado antes da sua vez e, enquanto ele passa por outras sete crianças, sai da roda. No 3º ano, uma aluna explica oralmente como resolver um problema, vai buscar a régua, volta, folheia o caderno e pergunta o que deve fazer: ela sabe resolver, mas a folha fica em branco. Em cada cena, o exercício é o mesmo: identificar em que momento da atividade a criança encontra dificuldade, propor ao professor regente um apoio que preserve o objetivo de aprendizagem e verificar se esse apoio favoreceu a participação e a autonomia.

São 60 horas-aula a distância, em seis módulos e uma avaliação final, com textos, mapas mentais, cards, esquemas, casos práticos e exercícios com devolutiva comentada. O percurso é integralmente escrito e visual, sem vídeos, e pode ser concluído antes do início do estágio.

O curso toma como referência conceitual o material do Ministério da Saúde sobre TDAH e, para a atuação da escola, a Lei 14.254/2021, que prevê acompanhamento integral aos educandos com TDAH e articulação entre escola, família e serviços de saúde. Ele não forma para diagnóstico nem para intervenção clínica: forma para a atuação pedagógica do estagiário, em parceria com o professor regente.
TXT;

$objetivosEspecificos = implode("\n", [
    'Explicar o TDAH em linguagem acessível e reconhecer que as dificuldades de atenção podem passar despercebidas, inclusive em crianças que permanecem quietas.',
    'Registrar o que aconteceu antes, durante e depois de uma dificuldade, considerando a idade, a instrução oferecida e o efeito sobre a participação, e distinguir a observação pedagógica da avaliação clínica.',
    'Selecionar apoios para começar, acompanhar e concluir uma atividade: instruções em etapas, lembretes visuais, oportunidades de movimento e devolutivas específicas.',
    'Planejar rodas, jogos e transições na Educação Infantil levando em conta o tempo de espera e a necessidade de movimento, e mediar conflitos para que todos continuem brincando.',
    'Adaptar a apresentação de propostas de leitura, escrita e matemática nos Anos Iniciais e identificar se a dificuldade surgiu ao compreender o conteúdo, organizar os materiais ou acompanhar a sequência da tarefa.',
    'Combinar com o regente quem oferece o apoio, como ouvir a criança e quando rever a estratégia, e preparar registros que contribuam para o diálogo da equipe escolar com a família.',
]);

$preRequisitosItens = implode("\n", [
    'Estar cursando licenciatura ou prestes a iniciar o estágio supervisionado.',
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 60 horas-aula de estudo a distância.',
]);

$produtoFinal = implode("\n", [
    'Identificar em que momento de uma atividade a criança encontra dificuldade: ao receber a instrução, ao esperar, ao organizar o material, ao começar ou ao retomar depois de uma interrupção.',
    'Produzir registros pedagógicos que descrevam antes, durante e depois, sem confundir observação com avaliação clínica.',
    'Propor ao professor regente um apoio que preserve o objetivo de aprendizagem.',
    'Criar instruções em etapas e cards de consulta que a criança use para descobrir o próximo passo.',
    'Indicar que evidência permitiria verificar se o apoio favoreceu a participação e a autonomia.',
]);

$avaliacao = 'Questionário final obrigatório com 30 questões objetivas e correção automática: 12 com situações da Educação Infantil, 12 com situações dos Anos Iniciais e 6 sobre fundamentos do TDAH, observação pedagógica e papel do estagiário. Após o envio, a correção apresenta a resposta esperada e uma breve justificativa. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm devolutiva comentada e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'Estudo do Transtorno do Déficit de Atenção com Hiperatividade (TDAH) a partir de situações da rotina escolar. Manifestações de desatenção, hiperatividade e impulsividade, considerando a idade da criança, as exigências da atividade e o impacto na aprendizagem e na convivência. Observação de dificuldades para acompanhar instruções, esperar a vez, organizar materiais, iniciar uma tarefa e retomá-la após uma interrupção. Planejamento de brincadeiras, transições e atividades de alfabetização e matemática com apoios adequados. Mediação de conflitos entre colegas, escuta da criança e registro pedagógico em parceria com o professor regente. Referência conceitual do Ministério da Saúde sobre TDAH.';

$metodologia = 'Percurso a distância de 60 horas-aula em seis módulos e uma avaliação final, integralmente escrito e visual, sem vídeos. Cada aula combina texto explicativo, cenas escolares, cards de síntese, mapas mentais, esquemas e exercícios com devolutiva comentada, que o cursista abre depois de responder. Cada módulo termina com uma atividade de aplicação baseada em caso prático. As análises partem sempre do momento da atividade em que a dificuldade aparece, do que a própria criança explica e do efeito do apoio oferecido sobre a participação e a autonomia. Todas as atividades podem ser realizadas antes do início do estágio.';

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
        60,     // horas-aula; duração em minutos da hora-aula ainda a definir
        0.00,   // preço ainda não definido — o curso nasce em rascunho
        null,
        1, 1, 1, 1,
        0,      // em_promocao
        0,      // destaque
        31,
        'rascunho',
        0,      // exige_presenca
        75.00,
        100.00, // percentual_minimo_conclusao
        0,      // exige_avaliacao (a régua é a do quiz, que exige aprovação)
        NOTA_MINIMA,
        'conteudo',
        $agora, $agora,
        'Ao final do curso, o licenciando deverá ser capaz de identificar em que momento de uma atividade a criança encontra dificuldade, propor ao regente um apoio que preserve o objetivo de aprendizagem e verificar se esse apoio favoreceu a participação e a autonomia.',
        $objetivosEspecificos,
        'Estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental.',
        'Não há pré-requisito formal além de estar cursando licenciatura. Nenhum conhecimento prévio sobre TDAH é exigido.',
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
            'TDAHEST01-2026A', 'tdahest01-2026a', 'TDAHEST01-2026A',
            $hoje, '2027-06-30',
            $hoje . ' 00:00:00', '2027-06-30 23:59:59',
            'Ambiente virtual Desbloqueia Cursos',
            'Turma a distância com 60 horas-aula de conteúdos assíncronos, que podem ser concluídos antes do primeiro dia de estágio. O curso encerra com um questionário de 30 questões objetivas, com até três tentativas.',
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
        'Questionário final obrigatório: 30 questões objetivas — 12 situações da Educação Infantil, 12 situações dos Anos Iniciais e 6 sobre fundamentos do TDAH, observação pedagógica e papel do estagiário. Responda a todas. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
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
echo "Turma ................ {$turmaId} (TDAHEST01-2026A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

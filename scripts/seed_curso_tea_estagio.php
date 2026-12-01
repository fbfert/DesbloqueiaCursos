<?php
/**
 * Cria o curso "Prepare-se para o estágio | Autismo na Educação Infantil e nos
 * Anos Iniciais" e sua turma inicial (planejada).
 *
 * Estrutura: 6 módulos de conteúdo (25 aulas tipo=html, carga proporcional às
 * horas-aula de cada módulo) e o módulo de avaliação final com um quiz de 30
 * questões em 3 blocos de sorteio: 12 cenas de Educação Infantil, 12 cenas de
 * Anos Iniciais e 6 de conceitos/observação/atribuições do estagiário. Banco de
 * 3× o sorteio em cada bloco, para 3 tentativas sem repetir questão.
 *
 * Os exercícios com devolutiva comentada ficam DENTRO das aulas (<details>),
 * sem nota e sem correção humana — decisão registrada em 2026-11-30.
 *
 * Idempotente: se o slug já existir, aborta sem gravar nada.
 * Uso: php scripts/seed_curso_tea_estagio.php [--dry-run]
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

const SLUG_CURSO = 'estagio-autismo-educacao-infantil-anos-iniciais';
const NOME_CURSO = 'Prepare-se para o estágio | Autismo na Educação Infantil e nos Anos Iniciais';
const PROFESSOR_ID = 46; // NORMA RODRIGUES DOS SANTOS — mesma do curso 116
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
        'titulo' => 'Conhecer a criança autista no início do estágio',
        'ha' => 6,
        'aulas' => [
            'Boas-vindas: o que é o TEA visto da sala de aula',
            'Cada criança autista é uma: interesses, comunicação e necessidades de apoio',
            'Atividade de aplicação: dois perfis da mesma idade e as perguntas para o primeiro encontro com o regente',
        ],
    ],
    [
        'titulo' => 'Reconhecer possíveis sinais de sobrecarga',
        'ha' => 12,
        'aulas' => [
            'Sobrecarga: o que é e como pode aparecer na participação da criança',
            'Observado ou hipótese? Descrever antes de interpretar',
            'Cenas do cotidiano: recreio, roda de conversa e fila',
            'O registro pedagógico: o que aconteceu antes, durante e depois',
            'Atividade de aplicação: reescrever registros como “não quis participar”',
        ],
    ],
    [
        'titulo' => 'Ajustar o ambiente e a comunicação',
        'ha' => 10,
        'aulas' => [
            'Barreiras no espaço, no ruído e no tempo de espera',
            'Instruções, transições e antecipação da rotina',
            'Combinar com a criança como pedir ajuda, pausa ou mais tempo',
            'Atividade de aplicação: o esquema da sala, a rotina da turma e um ajuste para testar',
        ],
    ],
    [
        'titulo' => 'Educação Infantil: acolher, brincar e participar',
        'ha' => 12,
        'aulas' => [
            'Chegada e acolhimento: os primeiros minutos do dia',
            'Brincar junto: interesses, escolhas e interação com os colegas',
            'Rodas, refeições e trocas de atividade',
            'Planejar apoios sem tirar a criança do grupo',
            'Atividade de aplicação: a roda musical e os instrumentos',
        ],
    ],
    [
        'titulo' => 'Anos Iniciais: garantir acesso à atividade e à aprendizagem',
        'ha' => 12,
        'aulas' => [
            'Ajustar a tarefa sem mudar o que a turma está aprendendo',
            'Alfabetização: leitura e escrita com ruído, tempo e formas de resposta',
            'Matemática: apresentar a tarefa e deixar a criança mostrar o que sabe',
            'Trabalhos em dupla e em grupo',
            'Atividade de aplicação: replanejar a leitura em dupla e uma atividade de matemática',
        ],
    ],
    [
        'titulo' => 'Agir em parceria com o professor regente',
        'ha' => 6,
        'aulas' => [
            'O papel do estagiário: o que é seu, o que é do regente e o que é da equipe',
            'Diante do desconforto: quando agir, quando chamar o regente e como retomar',
            'Atividade de aplicação: a turma em andamento e o registro para a conversa após a aula',
        ],
    ],
];

/** Blocos do quiz final: [codigo, titulo, sorteia por tentativa, banco]. */
$blocos = [
    ['EDUCACAO_INFANTIL', 'Cenas da Educação Infantil', 12, 36],
    ['ANOS_INICIAIS', 'Cenas dos Anos Iniciais', 12, 36],
    ['CONCEITOS', 'Conceitos, observação e atribuições do estagiário', 6, 18],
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
$descricaoCurta = 'Como reconhecer sinais de sobrecarga, ajustar o ambiente e apoiar a participação da criança em sala de aula.';

$descricaoCompleta = <<<TXT
Curso de preparação para estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental e querem chegar ao primeiro dia sabendo observar, acolher e apoiar crianças autistas.

O percurso parte do cotidiano escolar. Em vez de listas de características, você vai trabalhar com cenas: uma roda musical em que a criança cobre os ouvidos quando entram os instrumentos, mas continua fazendo os gestos da cantiga; uma leitura em duplas em que várias crianças falam ao mesmo tempo e um aluno fecha o livro. Em cada uma, o exercício é o mesmo: descrever o que aconteceu, separar o que foi observado do que ainda é hipótese, considerar o que a própria criança comunica, propor um ajuste ao professor regente e decidir como verificar se ele ajudou.

São 60 horas-aula a distância, em seis módulos e uma avaliação final, com textos, mapas mentais, cards, esquemas, casos práticos e exercícios com devolutiva comentada. Todas as atividades podem ser feitas antes do primeiro dia de estágio.

O curso adota como referência o direito à participação e à aprendizagem em um sistema educacional inclusivo, nos termos da Lei Brasileira de Inclusão (Lei 13.146/2015, arts. 27 e 28) e da Política Nacional de Proteção dos Direitos da Pessoa com Transtorno do Espectro Autista (Lei 12.764/2012). Ele não forma para diagnóstico nem para intervenção clínica: forma para a atuação pedagógica do estagiário, em parceria com o professor regente.
TXT;

$objetivosEspecificos = implode("\n", [
    'Explicar o que significa TEA e reconhecer diferenças de interesses, comunicação e necessidades de apoio entre crianças autistas.',
    'Descrever mudanças na participação da criança, relacioná-las ao contexto e distinguir o que foi observado do que ainda é hipótese.',
    'Escolher ajustes viáveis no espaço, no ritmo, nas instruções e nas transições, e combinar com a criança formas acessíveis de pedir ajuda, pausa ou mais tempo.',
    'Planejar apoios para a chegada, as brincadeiras, as rodas, as refeições e as trocas de atividade na Educação Infantil, preservando as escolhas da criança e a interação com os colegas.',
    'Ajustar a apresentação das tarefas e as formas de resposta em alfabetização, matemática e trabalhos coletivos nos Anos Iniciais, mantendo claro o que a turma está aprendendo.',
    'Decidir o que fazer diante de sinais de desconforto, quando chamar o regente e como organizar a retomada da atividade respeitando o tempo e a comunicação da criança.',
]);

$preRequisitosItens = implode("\n", [
    'Estar cursando licenciatura ou prestes a iniciar o estágio supervisionado.',
    'Acesso à internet e dispositivo capaz de exibir conteúdos em HTML.',
    'Disponibilidade para cumprir 60 horas-aula de estudo a distância.',
]);

$produtoFinal = implode("\n", [
    'Analisar uma situação de sala de aula e descrever o que foi observado, sem confundir descrição com interpretação.',
    'Considerar o que a criança comunica, inclusive sem palavras, antes de decidir um apoio.',
    'Propor ao professor regente um ajuste viável no espaço, no tempo, nas instruções ou na forma de resposta.',
    'Indicar que evidência permitiria verificar se o ajuste ajudou.',
    'Produzir registros pedagógicos breves, descritivos e úteis para a conversa com o regente.',
]);

$avaliacao = 'Questionário final obrigatório com 30 questões objetivas e correção automática: 12 baseadas em cenas da Educação Infantil, 12 em cenas dos Anos Iniciais e 6 sobre conceitos essenciais, observação pedagógica e atribuições do estagiário. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Os exercícios dentro das aulas têm devolutiva comentada e não contam nota. A conclusão exige 100% dos conteúdos obrigatórios e a aprovação no questionário final.';

$ementa = 'Introdução ao transtorno do espectro autista (TEA) a partir do cotidiano escolar. Diversidade nas formas de brincar, aprender, comunicar preferências e pedir ajuda. Observação de possíveis sinais de sobrecarga em situações como rodas de conversa, recreio, mudanças de rotina e atividades em grupo. Identificação de barreiras relacionadas ao espaço, ao ruído, ao tempo de espera e à apresentação das tarefas. Planejamento de ajustes que preservem os objetivos de aprendizagem e ofereçam à criança escolhas sobre como participar. Atuação do estagiário em parceria com o professor regente, com ênfase no acolhimento, no registro pedagógico e na avaliação dos apoios oferecidos.';

$metodologia = 'Percurso a distância de 60 horas-aula em seis módulos e uma avaliação final, com carga proporcional ao peso de cada tema. Cada aula combina texto explicativo, cenas escolares, cards de síntese, mapas mentais, esquemas e exercícios com devolutiva comentada, que o cursista abre depois de responder. Cada módulo termina com uma atividade de aplicação baseada em caso prático. As análises partem sempre do contexto, do que a própria criança comunica e do que acontece depois que o adulto oferece apoio, porque um gesto isolado pode ter vários significados. Todas as atividades podem ser realizadas antes do primeiro dia de estágio.';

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
        30,
        'rascunho',
        0,      // exige_presenca
        75.00,
        100.00, // percentual_minimo_conclusao
        0,      // exige_avaliacao (a régua é a do quiz, que exige aprovação)
        NOTA_MINIMA,
        'conteudo',
        $agora, $agora,
        'Ao concluir o curso, o licenciando deverá ser capaz de analisar uma situação de sala de aula, descrever o que observou, considerar o que a criança comunica, propor um ajuste ao professor regente e indicar como verificar se esse ajuste ajudou.',
        $objetivosEspecificos,
        'Estudantes de licenciatura que vão iniciar o estágio na Educação Infantil ou do 1º ao 5º ano do Ensino Fundamental.',
        'Não há pré-requisito formal além de estar cursando licenciatura. Nenhum conhecimento prévio sobre autismo é exigido.',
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
            'TEAEST01-2026A', 'teaest01-2026a', 'TEAEST01-2026A',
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
        'Questionário final obrigatório: 30 questões objetivas — 12 cenas da Educação Infantil, 12 cenas dos Anos Iniciais e 6 sobre conceitos, observação pedagógica e atribuições do estagiário. Responda a todas. A aprovação exige pelo menos 21 acertos (70%). São até três tentativas, e cada uma traz questões inteiramente diferentes das anteriores. Depois do envio, você vê o gabarito e o comentário de cada questão.',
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
echo "Turma ................ {$turmaId} (TEAEST01-2026A, planejada)\n";
echo "Quiz final ........... {$quizId} (item {$itemQuiz})\n";
echo "Aulas:\n";
foreach ($itensCriados as [$mod, $id, $titulo]) {
    echo sprintf("  M%d  item %-5d %s\n", $mod, $id, $titulo);
}

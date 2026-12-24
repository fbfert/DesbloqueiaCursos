<?php

/**
 * Assistente de IA do admin: permissões, privacidade, propostas e o ciclo com
 * uma OpenAI de mentira (nenhuma chamada real ao provedor).
 *
 *   php tests/Unit/admin_assistente.php
 */

require_once __DIR__ . '/_bootstrap.php';
require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

use App\Services\AssistenteAdminService;
use App\Services\AssistenteAdminToolsService;
use App\Services\RbacService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT 1 FROM assistente_propostas LIMIT 1');
    $pdo->query('SELECT 1 FROM fin_extrato_linhas LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa das migrations 085 a 094.\n";
    exit(0);
}

class RbacFalsoAssistente extends RbacService
{
    private $permissoes;

    public function __construct(array $permissoes)
    {
        $this->permissoes = $permissoes;
    }

    public function isSuperAdmin($usuarioId)
    {
        return false;
    }

    public function userHasAnyPermission($usuarioId, array $permissions)
    {
        return (bool) array_intersect($permissions, $this->permissoes);
    }
}

/** OpenAI de mentira: devolve as respostas da fila e guarda os pedidos. */
class OpenAIFalsa
{
    public $fila = array();
    public $pedidos = array();

    public function isEnabled() { return true; }
    public function hasApiKey() { return true; }

    public function gerar(array $pedido)
    {
        $this->pedidos[] = $pedido;
        $r = array_shift($this->fila);

        return $r ?: array('ok' => false, 'error_code' => 'fila_vazia', 'status' => 500);
    }

    public static function texto($t)
    {
        return array('ok' => true, 'message' => $t, 'function_calls' => array(), 'model' => 'gpt-5-mini',
            'usage' => array('input_tokens' => 100, 'cached_input_tokens' => 0, 'output_tokens' => 20), 'latencia_ms' => 5);
    }

    public static function chamada($nome, array $args, $id = 'call_1')
    {
        $item = array('type' => 'function_call', 'call_id' => $id, 'name' => $nome, 'arguments' => json_encode($args));

        return array('ok' => true, 'message' => '', 'function_calls' => array(array('call_id' => $id, 'name' => $nome, 'arguments' => $item['arguments'], 'item' => $item)),
            'model' => 'gpt-5-mini', 'usage' => array('input_tokens' => 300, 'cached_input_tokens' => 100, 'output_tokens' => 30), 'latencia_ms' => 5);
    }
}

$usuarioId = (int) $pdo->query('SELECT id FROM usuarios WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetchColumn();
$outroUsuario = (int) $pdo->query('SELECT id FROM usuarios WHERE deleted_at IS NULL AND id <> ' . $usuarioId . ' ORDER BY id LIMIT 1')->fetchColumn();
$conta = (int) $pdo->query('SELECT id FROM fin_contas WHERE deleted_at IS NULL AND arquivada = 0 ORDER BY id LIMIT 1')->fetchColumn();
$catDespesa = (int) $pdo->query('SELECT id FROM fin_categorias WHERE ativa = 1 AND tipo = "despesa" AND parent_id IS NOT NULL ORDER BY id LIMIT 1')->fetchColumn();
$catReceita = (int) $pdo->query('SELECT id FROM fin_categorias WHERE ativa = 1 AND tipo = "receita" AND parent_id IS NOT NULL ORDER BY id LIMIT 1')->fetchColumn();

$cfgOriginal = $pdo->query('SELECT chave, valor FROM tutor_configuracoes WHERE chave IN ("assistente_admin_ativo", "assistente_admin_teto_usd")')->fetchAll(PDO::FETCH_KEY_PAIR);
$maxLancamento = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM fin_lancamentos')->fetchColumn();
$maxConversa = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM assistente_conversas')->fetchColumn();
$marca = 'Teste assistente ' . uniqid();

$todas = array('financeiro.ver', 'financeiro.gerenciar', 'pedidos.ver', 'conteudo.ver', 'assistente.usar');
$rbacTudo = new RbacFalsoAssistente($todas);
$nomes = function (array $esquemas) {
    return array_map(function ($e) { return $e['name']; }, $esquemas);
};

describe('Privacidade');

it('mascara CPF, CNPJ, e-mail e telefone em texto livre', function () {
    $t = AssistenteAdminToolsService::mascarar('Ana 123.456.789-09, cnpj 12.345.678/0001-90, ana@x.com.br, (11) 98765-4321');
    expect(strpos($t, '123.456') === false && strpos($t, '0001') === false && strpos($t, '@') === false && strpos($t, '98765') === false)->toBeTrue();
    expect($t)->toContain('[CPF]');
    expect($t)->toContain('[e-mail]');
    expect($t)->toContain('[telefone]');
});

it('não estraga valores em reais nem datas', function () {
    $t = AssistenteAdminToolsService::mascarar('Despesa de R$ 1.234,56 em 2026-12-24, nº 3');
    expect($t)->toBe('Despesa de R$ 1.234,56 em 2026-12-24, nº 3');
});

it('buscar_pedido não devolve documento nem contato', function () use ($rbacTudo, $usuarioId, $pdo) {
    $codigo = (string) $pdo->query('SELECT codigo FROM pedidos WHERE deleted_at IS NULL AND status <> "rascunho" ORDER BY id DESC LIMIT 1')->fetchColumn();
    $r = (new AssistenteAdminToolsService($rbacTudo))->executar('buscar_pedido', json_encode(array('termo' => $codigo)), $usuarioId, 0);
    $json = json_encode($r);
    expect(isset($r['pedidos']))->toBeTrue();
    expect(strpos($json, 'cpf') === false && strpos($json, 'email') === false && strpos($json, 'telefone') === false && strpos($json, '@') === false)->toBeTrue();
});

describe('Permissões das ferramentas');

it('sem permissão nenhuma, só manual e pendências', function () use ($nomes, $usuarioId) {
    $n = $nomes((new AssistenteAdminToolsService(new RbacFalsoAssistente(array())))->esquemas($usuarioId));
    sort($n);
    expect($n)->toEqual(array('buscar_no_manual', 'pendencias'));
});

it('financeiro.ver lê o financeiro mas não propõe gravação', function () use ($nomes, $usuarioId) {
    $n = $nomes((new AssistenteAdminToolsService(new RbacFalsoAssistente(array('financeiro.ver'))))->esquemas($usuarioId));
    expect(in_array('resumo_financeiro', $n, true) && in_array('contas_a_pagar_receber', $n, true))->toBeTrue();
    expect(in_array('propor_lancamento', $n, true) || in_array('propor_baixa', $n, true))->toBeFalse();
    expect(in_array('buscar_pedido', $n, true))->toBeFalse();
});

it('executar recusa ferramenta fora da permissão mesmo se o modelo pedir', function () use ($usuarioId) {
    $r = (new AssistenteAdminToolsService(new RbacFalsoAssistente(array('conteudo.ver'))))->executar('resumo_financeiro', '{}', $usuarioId, 0);
    expect(isset($r['erro']))->toBeTrue();
});

it('sem assistente.usar o serviço recusa', function () use ($usuarioId) {
    $s = new AssistenteAdminService(new RbacFalsoAssistente(array('financeiro.ver')), new OpenAIFalsa());
    expect($s->podeUsar($usuarioId))->toBeFalse();
    $r = $s->enviar($usuarioId, 'oi');
    expect($r['ok'])->toBeFalse();
});

describe('Propostas');

$ferramentas = new AssistenteAdminToolsService($rbacTudo);
$servico = new AssistenteAdminService($rbacTudo, new OpenAIFalsa(), $ferramentas);
$conversa = $servico->novaConversa($usuarioId);
$argsValidos = array('tipo' => 'despesa', 'situacao' => 'realizado', 'valor' => 89.9, 'data' => date('Y-m-d'),
    'descricao' => $marca, 'conta_id' => $conta, 'categoria_id' => $catDespesa);

it('propor_lancamento inválido devolve os motivos e não cria proposta', function () use ($ferramentas, $usuarioId, $conversa, $argsValidos, $catReceita, $pdo) {
    $antes = (int) $pdo->query('SELECT COUNT(*) FROM assistente_propostas')->fetchColumn();
    $r = $ferramentas->executar('propor_lancamento', json_encode(array('categoria_id' => $catReceita) + $argsValidos), $usuarioId, $conversa);
    expect(isset($r['erro']) && !empty($r['motivos']))->toBeTrue();
    expect((int) $pdo->query('SELECT COUNT(*) FROM assistente_propostas')->fetchColumn())->toBe($antes);
});

$proposta = 0;
it('propor_lancamento válido cria proposta e não grava lançamento', function () use ($ferramentas, $usuarioId, $conversa, $argsValidos, $pdo, $maxLancamento, $marca, &$proposta) {
    $r = $ferramentas->executar('propor_lancamento', json_encode($argsValidos), $usuarioId, $conversa);
    expect(!empty($r['proposta_id']))->toBeTrue();
    $proposta = (int) $r['proposta_id'];
    expect($r['resumo']['titulo'])->toBe('Despesa realizada');
    $st = $pdo->prepare('SELECT COUNT(*) FROM fin_lancamentos WHERE id > :m AND descricao = :d');
    $st->execute(array('m' => $maxLancamento, 'd' => $marca));
    expect((int) $st->fetchColumn())->toBe(0);
});

it('outro usuário não confirma a proposta', function () use ($servico, $outroUsuario, &$proposta) {
    $r = $servico->confirmar($outroUsuario, $proposta);
    expect($r['ok'])->toBeFalse();
});

it('o autor confirma: grava uma vez, e a segunda confirmação é recusada', function () use ($servico, $usuarioId, $pdo, $maxLancamento, $marca, &$proposta) {
    $r = $servico->confirmar($usuarioId, $proposta);
    expect($r['ok'])->toBeTrue();
    $st = $pdo->prepare('SELECT COUNT(*) FROM fin_lancamentos WHERE id > :m AND descricao = :d AND status = "realizado" AND deleted_at IS NULL');
    $st->execute(array('m' => $maxLancamento, 'd' => $marca));
    expect((int) $st->fetchColumn())->toBe(1);
    $outra = $servico->confirmar($usuarioId, $proposta);
    expect($outra['ok'])->toBeFalse();
    $st->execute(array('m' => $maxLancamento, 'd' => $marca));
    expect((int) $st->fetchColumn())->toBe(1);
});

it('confirmação grava auditoria com origem assistente', function () use ($pdo, &$proposta) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM auditoria_logs WHERE acao = "assistente.proposta.confirmada" AND entidade_id = :id AND metadados LIKE "%\"origem\":\"assistente\"%"');
    $st->execute(array('id' => $proposta));
    expect((int) $st->fetchColumn())->toBe(1);
});

it('proposta expirada não é confirmada', function () use ($ferramentas, $servico, $usuarioId, $conversa, $argsValidos, $pdo) {
    $r = $ferramentas->executar('propor_lancamento', json_encode($argsValidos), $usuarioId, $conversa);
    $pdo->prepare('UPDATE assistente_propostas SET expira_em = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = :id')->execute(array('id' => $r['proposta_id']));
    $c = $servico->confirmar($usuarioId, $r['proposta_id']);
    expect($c['ok'])->toBeFalse();
    expect($c['message'])->toContain('expirou');
    expect((string) $pdo->query('SELECT status FROM assistente_propostas WHERE id = ' . (int) $r['proposta_id'])->fetchColumn())->toBe('expirada');
});

it('cancelar não grava nada', function () use ($ferramentas, $servico, $usuarioId, $conversa, $argsValidos, $pdo) {
    $r = $ferramentas->executar('propor_lancamento', json_encode($argsValidos), $usuarioId, $conversa);
    $c = $servico->cancelar($usuarioId, $r['proposta_id']);
    expect($c['ok'])->toBeTrue();
    $depois = $servico->confirmar($usuarioId, $r['proposta_id']);
    expect($depois['ok'])->toBeFalse();
});

describe('Ciclo com a IA (OpenAI de mentira)');

$pdo->exec('INSERT INTO tutor_configuracoes (chave, valor, atualizado_em) VALUES ("assistente_admin_ativo", "1", NOW()), ("assistente_admin_teto_usd", "0", NOW())
            ON DUPLICATE KEY UPDATE valor = VALUES(valor)');

it('executa a ferramenta pedida, devolve o resultado ao modelo e grava a resposta', function () use ($rbacTudo, $usuarioId, $pdo) {
    $ia = new OpenAIFalsa();
    $ia->fila = array(OpenAIFalsa::chamada('resumo_financeiro', array()), OpenAIFalsa::texto('O resultado do mês é **R$ 10,00**.'));
    $s = new AssistenteAdminService($rbacTudo, $ia);
    $r = $s->enviar($usuarioId, 'Como está o mês? Meu CPF é 123.456.789-09');
    expect($r['ok'])->toBeTrue();
    expect(count($ia->pedidos))->toBe(2);
    $saida = end($ia->pedidos[1]['input']);
    expect($saida['type'])->toBe('function_call_output');
    expect(json_decode($saida['output'], true))->toHaveKey('resultado');
    expect(strpos(json_encode($ia->pedidos[0]['input']), '123.456.789') === false)->toBeTrue();
    $ultima = end($r['mensagens']);
    expect($ultima['texto'])->toContain('R$ 10,00');
    $st = $pdo->prepare('SELECT input_tokens, cached_input_tokens, output_tokens, ferramentas_json FROM assistente_mensagens WHERE conversa_id = :c AND papel = "assistente" ORDER BY id DESC LIMIT 1');
    $st->execute(array('c' => $r['conversa_id']));
    $m = $st->fetch(PDO::FETCH_ASSOC);
    expect((int) $m['input_tokens'])->toBe(400);
    expect((int) $m['cached_input_tokens'])->toBe(100);
    expect((int) $m['output_tokens'])->toBe(50);
    expect($m['ferramentas_json'])->toContain('resumo_financeiro');
});

it('proposta feita pelo modelo volta como cartão pendente na resposta', function () use ($rbacTudo, $usuarioId, $argsValidos) {
    $ia = new OpenAIFalsa();
    $ia->fila = array(OpenAIFalsa::chamada('propor_lancamento', $argsValidos), OpenAIFalsa::texto('Preparei o lançamento; confira o cartão.'));
    $r = (new AssistenteAdminService($rbacTudo, $ia))->enviar($usuarioId, 'Lance a despesa');
    $ultima = end($r['mensagens']);
    expect(count($ultima['propostas']))->toBe(1);
    expect($ultima['propostas'][0]['status'])->toBe('pendente');
});

it('o último ciclo proíbe novas ferramentas', function () use ($rbacTudo, $usuarioId) {
    $ia = new OpenAIFalsa();
    for ($i = 0; $i < AssistenteAdminService::MAX_CICLOS; $i++) {
        $ia->fila[] = OpenAIFalsa::chamada('indicadores_gerais', array(), 'call_' . $i);
    }
    $r = (new AssistenteAdminService($rbacTudo, $ia))->enviar($usuarioId, 'loop');
    expect($r['ok'])->toBeTrue();
    expect(end($ia->pedidos)['tool_choice'])->toBe('none');
});

it('falha do provedor vira aviso, sem inventar resposta', function () use ($rbacTudo, $usuarioId) {
    $ia = new OpenAIFalsa();
    $r = (new AssistenteAdminService($rbacTudo, $ia))->enviar($usuarioId, 'oi');
    $ultima = end($r['mensagens']);
    expect($ultima['texto'])->toContain('Não consegui falar');
});

it('desligado ou com teto atingido, não chama o provedor', function () use ($rbacTudo, $usuarioId, $pdo) {
    $ia = new OpenAIFalsa();
    $s = new AssistenteAdminService($rbacTudo, $ia);
    $pdo->exec('UPDATE tutor_configuracoes SET valor = "0" WHERE chave = "assistente_admin_ativo"');
    expect($s->enviar($usuarioId, 'oi')['ok'])->toBeFalse();
    $pdo->exec('UPDATE tutor_configuracoes SET valor = "1" WHERE chave = "assistente_admin_ativo"');
    $pdo->exec('UPDATE tutor_configuracoes SET valor = "0.0000001" WHERE chave = "assistente_admin_teto_usd"');
    $r = $s->enviar($usuarioId, 'oi');
    expect($r['ok'])->toBeFalse();
    expect($r['message'])->toContain('limite mensal');
    expect(count($ia->pedidos))->toBe(0);
});

// Limpeza: nada do teste fica no banco.
foreach ($cfgOriginal as $chave => $valor) {
    $pdo->prepare('UPDATE tutor_configuracoes SET valor = :v WHERE chave = :c')->execute(array('v' => $valor, 'c' => $chave));
}
$st = $pdo->prepare('SELECT id FROM fin_lancamentos WHERE id > :m AND descricao = :d');
$st->execute(array('m' => $maxLancamento, 'd' => $marca));
foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $pdo->prepare('DELETE FROM fin_lancamentos WHERE id = :id')->execute(array('id' => $id));
}
$pdo->prepare('DELETE FROM assistente_mensagens WHERE conversa_id > :m')->execute(array('m' => $maxConversa));
$pdo->prepare('DELETE FROM assistente_propostas WHERE conversa_id > :m')->execute(array('m' => $maxConversa));
$pdo->prepare('DELETE FROM assistente_conversas WHERE id > :m')->execute(array('m' => $maxConversa));

exit(testes_resumo());

<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

require_once BASE_PATH . '/resources/views/backoffice/_form.php';

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$base = is_array($lancamento) ? $lancamento : $padrao;
$value = function ($key, $default = '') use ($oldData, $base) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return array_key_exists($key, $base) && $base[$key] !== null ? $base[$key] : $default;
};
$id = is_array($lancamento) ? (int) $lancamento['id'] : 0;
$automatico = is_array($lancamento) && $lancamento['origem'] !== 'manual';
$tipo = (string) $value('tipo', 'despesa');
$action = $id > 0 ? '/admin/financeiro/lancamentos/editar' : '/admin/financeiro/lancamentos/criar';
$sel = function ($a, $b) { return (string) $a === (string) $b ? 'selected' : ''; };
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$valorAtual = $value('valor', '');
if ($valorAtual !== '' && is_numeric($valorAtual)) {
    $valorAtual = number_format((float) $valorAtual, 2, ',', '.');
}
// Fase 3: previsto (conta a pagar/receber). Na criação escolhe; na edição vale o status gravado.
$situacao = is_array($lancamento)
    ? ($lancamento['status'] === 'realizado' ? 'realizado' : 'previsto')
    : (string) $value('situacao', 'realizado');
$comBaixa = is_array($lancamento) && $lancamento['status'] === 'previsto' && $lancamento['valor_original'] !== null
    && (float) $lancamento['valor'] < (float) $lancamento['valor_original'];
$contaPorId = array();
$saldoPorId = array();
foreach ($opcoes['contas'] as $c) {
    $contaPorId[(int) $c['id']] = $c['nome'];
    $saldoPorId[(int) $c['id']] = isset($c['saldo_atual']) ? (float) $c['saldo_atual'] : 0.0;
}
$contaEscolhida = (int) $value('conta_id', 0);
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">
            <?php if ($automatico): ?>
                Lançamento gerado pelo sistema (<?php echo Helpers::e(FG::ORIGENS[$lancamento['origem']]); ?>). Só a categoria e o centro de custo podem mudar; para corrigir o valor, faça um lançamento de ajuste.
            <?php else: ?>
                Data de caixa é quando o dinheiro entrou ou saiu; competência é o mês a que o valor se refere.
            <?php endif; ?>
        </p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<form method="post" action="<?php echo $action; ?>" class="bo-form" enctype="multipart/form-data" id="form-lancamento">
    <?php echo \App\Core\Csrf::field(); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>">

    <div class="bo-form__principal">
    <?php if ($automatico): ?>
        <?php bo_secao_abrir(1, 'O lançamento'); ?>
            <p class="bo-campo--inteiro">
                <strong><?php echo Helpers::e(FG::TIPOS_LANCAMENTO[$lancamento['tipo']]); ?></strong>
                de <?php echo $brl($lancamento['valor']); ?>
                em <?php echo Helpers::e(date('d/m/Y', strtotime($lancamento['data_caixa']))); ?>
                (competência <?php echo Helpers::e($lancamento['competencia']); ?>),
                conta <?php echo Helpers::e(isset($contaPorId[(int) $lancamento['conta_id']]) ? $contaPorId[(int) $lancamento['conta_id']] : '#' . $lancamento['conta_id']); ?>.
                <?php echo Helpers::e($lancamento['descricao']); ?>
            </p>
            <?php require __DIR__ . '/_campos-classificacao.php'; ?>
        <?php bo_secao_fechar(); ?>
    <?php else: ?>
        <?php bo_secao_abrir(1, 'O quê'); ?>
            <?php bo_escolha('tipo', FG::TIPOS_LANCAMENTO, $tipo, 'Tipo', array(
                'id' => 'lanc-tipo',
                'tons' => array('despesa' => 'vermelho', 'receita' => 'verde', 'transferencia' => 'tinta'),
            )); ?>
            <?php if (!is_array($lancamento)): ?>
                <?php bo_escolha('situacao', array(
                    'realizado' => 'Já pago ou recebido',
                    'previsto' => 'A pagar ou a receber',
                ), $situacao, 'Situação', array('id' => 'lanc-situacao', 'atributos' => 'data-sem-transferencia')); ?>
            <?php elseif ($situacao === 'previsto'): ?>
                <p class="bo-campo--inteiro">
                    <strong>Conta <?php echo $lancamento['tipo'] === 'despesa' ? 'a pagar' : 'a receber'; ?></strong>
                    (<?php echo Helpers::e(FG::STATUS[$lancamento['status']]); ?>).
                    <?php if ($comBaixa): ?>
                        Já tem baixa: valor em aberto, conta e tipo não mudam aqui. <a href="/admin/financeiro/agenda/baixar?id=<?php echo $id; ?>">Ver baixas</a>.
                    <?php else: ?>
                        Para registrar o pagamento, use <a href="/admin/financeiro/agenda/baixar?id=<?php echo $id; ?>">Baixar</a>.
                    <?php endif; ?>
                </p>
            <?php endif; ?>
            <label>
                <span data-rotulo-valor><?php echo $situacao === 'previsto' && is_array($lancamento) ? 'Valor em aberto (R$)' : 'Valor (R$)'; ?></span>
                <input type="text" name="valor" id="lanc-valor" inputmode="decimal" placeholder="0,00" value="<?php echo Helpers::e($valorAtual); ?>" required <?php echo $comBaixa ? 'readonly' : ''; ?>>
            </label>
            <?php if (!is_array($lancamento)): ?>
                <label data-so-previsto>
                    Parcelas
                    <input type="number" name="parcelas" min="1" max="<?php echo FG::MAX_PARCELAS; ?>" value="<?php echo (int) $value('parcelas', 1); ?>">
                    <small>Mais de uma divide o valor em parcelas mensais a partir do vencimento.</small>
                </label>
            <?php endif; ?>
            <label class="bo-campo--inteiro">
                Descrição
                <input type="text" name="descricao" maxlength="255" value="<?php echo Helpers::e($value('descricao')); ?>" placeholder="Ex.: Internet do escritório — dezembro">
            </label>
            <?php require __DIR__ . '/_campos-classificacao.php'; ?>
            <?php
            $favorecidos = isset($opcoes['favorecidos']) ? $opcoes['favorecidos'] : array();
            $favAtual = (string) $value('favorecido_id');
            $temFavAtual = $favAtual === '';
            foreach ($favorecidos as $fv) {
                $temFavAtual = $temFavAtual || (string) $fv['id'] === $favAtual;
            }
            ?>
            <label>
                <span>Favorecido (opcional) · <a href="/admin/financeiro/favorecidos/criar" target="_blank" rel="noopener">cadastrar</a></span>
                <select name="favorecido_id" id="lanc-favorecido">
                    <option value="">Nenhum</option>
                    <?php if (!$temFavAtual && is_array($lancamento) && !empty($lancamento['favorecido_id'])): ?>
                        <option value="<?php echo (int) $lancamento['favorecido_id']; ?>" selected>Favorecido atual (desativado)</option>
                    <?php endif; ?>
                    <?php foreach ($favorecidos as $fv): ?>
                        <option value="<?php echo (int) $fv['id']; ?>" data-categoria="<?php echo (int) $fv['categoria_padrao_id']; ?>" <?php echo $sel($favAtual, $fv['id']); ?>>
                            <?php echo Helpers::e($fv['nome'] . (!empty($fv['documento']) ? ' — ' . \App\Services\FinFavorecidoService::formatarDocumento($fv['documento']) : '')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(2, 'Quando e onde'); ?>
            <label>
                <span id="lanc-data-rotulo"><?php echo $situacao === 'previsto' ? 'Vencimento' : 'Data de caixa'; ?></span>
                <input type="date" name="data_caixa" value="<?php echo Helpers::e($value('data_caixa', date('Y-m-d'))); ?>" required>
            </label>
            <label>
                Competência
                <input type="month" name="competencia" value="<?php echo Helpers::e($value('competencia', '')); ?>">
                <small>Em branco, usa o mês da data de caixa.</small>
            </label>
            <label>
                <span id="lanc-conta-rotulo"><?php echo $tipo === 'transferencia' ? 'Conta de origem' : 'Conta'; ?></span>
                <select name="conta_id" id="lanc-conta" required>
                    <option value="">Selecione</option>
                    <?php foreach ($opcoes['contas'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" data-saldo="<?php echo Helpers::e(number_format($saldoPorId[(int) $c['id']], 2, '.', '')); ?>" <?php echo $sel($value('conta_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label data-so-transferencia>
                Conta de destino
                <select name="conta_destino_id">
                    <option value="">Selecione</option>
                    <?php foreach ($opcoes['contas'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('conta_destino_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Curso/evento (opcional)
                <select name="curso_evento_id">
                    <option value="">Nenhum</option>
                    <?php foreach ($opcoes['cursos'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('curso_evento_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Turma (opcional)
                <select name="turma_id">
                    <option value="">Nenhuma</option>
                    <?php foreach ($opcoes['turmas'] as $t): ?>
                        <option value="<?php echo (int) $t['id']; ?>" <?php echo $sel($value('turma_id'), $t['id']); ?>><?php echo Helpers::e($t['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(3, 'Comprovante'); ?>
            <label>
                Número do documento
                <input type="text" name="numero_documento" maxlength="80" value="<?php echo Helpers::e($value('numero_documento')); ?>" placeholder="Nota fiscal, boleto, recibo">
            </label>
            <label class="bo-campo--inteiro">
                Anexo (PDF, imagem ou XML, até 20 MB)
                <input type="file" name="anexo" accept=".pdf,.jpg,.jpeg,.png,.webp,.xml">
                <?php if (is_array($lancamento) && !empty($lancamento['anexo_caminho'])): ?>
                    <small>Anexo atual: <a href="/admin/financeiro/lancamentos/anexo?id=<?php echo $id; ?>" target="_blank" rel="noopener"><?php echo Helpers::e($lancamento['anexo_nome_original']); ?></a>. Enviar outro arquivo substitui o atual.</small>
                <?php endif; ?>
            </label>
        <?php bo_secao_fechar(); ?>
    <?php endif; ?>
    </div>

    <aside class="bo-form__lado">
        <div class="bo-postit">
            <b>Dica</b>
            <?php if ($automatico): ?>
                Vendas, taxas, estornos e repasses entram sozinhos. Para corrigir um valor, lance um ajuste em vez de mudar este.
            <?php else: ?>
                Já saiu do caixa? Marque <em>Já pago ou recebido</em>. Ainda vai vencer? Escolha <em>A pagar ou a receber</em>: a conta aparece em Contas a pagar e a receber e só mexe no saldo quando for baixada.
            <?php endif; ?>
        </div>
        <?php if (!$automatico): ?>
            <section class="bo-resumo" id="bo-antes-salvar" aria-live="polite"
                     data-novo="<?php echo $id > 0 ? '0' : '1'; ?>">
                <h2>Antes de salvar</h2>
                <dl>
                    <dt>Conta</dt>
                    <dd data-resumo="conta"><?php echo Helpers::e($contaEscolhida && isset($contaPorId[$contaEscolhida]) ? $contaPorId[$contaEscolhida] : '—'); ?></dd>
                    <dt>Saldo atual</dt>
                    <dd data-resumo="saldo"><?php echo $contaEscolhida && isset($saldoPorId[$contaEscolhida]) ? $brl($saldoPorId[$contaEscolhida]) : '—'; ?></dd>
                    <dt>Este lançamento</dt>
                    <dd data-resumo="valor">—</dd>
                    <dt>Saldo depois</dt>
                    <dd data-resumo="depois">—</dd>
                </dl>
                <p class="bo-resumo__nota" data-resumo="nota"><?php echo $id > 0 ? 'O saldo atual já inclui este lançamento.' : ''; ?></p>
            </section>
        <?php endif; ?>
    </aside>

    <?php $cancel_url = '/admin/financeiro/lancamentos'; ?>
    <?php $show_save_and_new = !$automatico; ?>
    <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
</form>
</div>

<?php if (!$automatico): ?>
<script>
(function () {
    var form = document.getElementById('form-lancamento');
    var categoria = document.getElementById('lanc-categoria');
    var rotuloConta = document.getElementById('lanc-conta-rotulo');
    if (!form || !categoria) { return; }

    function marcado(nome, padrao) {
        var r = form.querySelector('input[name="' + nome + '"]:checked');
        return r ? r.value : padrao;
    }
    function tipoAtual() { return marcado('tipo', 'despesa'); }
    function aoMudar(nome, fn) {
        form.querySelectorAll('input[name="' + nome + '"]').forEach(function (r) { r.addEventListener('change', fn); });
    }

    function atualizar() {
        var t = tipoAtual();
        var transferencia = t === 'transferencia';
        form.querySelectorAll('[data-so-transferencia]').forEach(function (el) { el.hidden = !transferencia; });
        form.querySelectorAll('[data-sem-transferencia]').forEach(function (el) { el.hidden = transferencia; });
        rotuloConta.textContent = transferencia ? 'Conta de origem' : 'Conta';
        Array.prototype.forEach.call(categoria.options, function (op) {
            if (!op.value) { return; }
            var mostrar = op.getAttribute('data-tipo') === t;
            op.hidden = !mostrar;
            op.disabled = !mostrar;
            if (!mostrar && op.selected) { categoria.value = ''; }
        });
    }
    aoMudar('tipo', atualizar);
    atualizar();

    // Previsto: mostra parcelas e troca o rótulo da data para "Vencimento".
    var temSituacao = !!form.querySelector('input[name="situacao"]');
    var rotuloData = document.getElementById('lanc-data-rotulo');
    function previsto() { return temSituacao && marcado('situacao', 'realizado') === 'previsto' && tipoAtual() !== 'transferencia'; }
    function atualizarSituacao() {
        form.querySelectorAll('[data-so-previsto]').forEach(function (el) { el.hidden = !previsto(); });
        if (temSituacao && rotuloData) { rotuloData.textContent = previsto() ? 'Vencimento' : 'Data de caixa'; }
    }
    if (temSituacao) {
        aoMudar('situacao', atualizarSituacao);
        aoMudar('tipo', atualizarSituacao);
        atualizarSituacao();
    }

    // Sugere a categoria padrão do favorecido quando a categoria ainda está vazia.
    var favorecido = document.getElementById('lanc-favorecido');
    if (favorecido) {
        favorecido.addEventListener('change', function () {
            var op = favorecido.options[favorecido.selectedIndex];
            var sugerida = op ? op.getAttribute('data-categoria') : '';
            if (!sugerida || sugerida === '0' || categoria.value) { return; }
            var alvo = categoria.querySelector('option[value="' + sugerida + '"]');
            if (alvo && !alvo.disabled) { categoria.value = sugerida; }
        });
    }

    // Quadro "Antes de salvar": saldo da conta antes e depois deste lançamento.
    var resumo = document.getElementById('bo-antes-salvar');
    var conta = document.getElementById('lanc-conta');
    var valor = document.getElementById('lanc-valor');
    if (!resumo || !conta || !valor) { return; }
    var novo = resumo.getAttribute('data-novo') === '1';
    var campo = function (nome) { return resumo.querySelector('[data-resumo="' + nome + '"]'); };
    var brl = function (n) { return (n < 0 ? '−' : '') + 'R$ ' + Math.abs(n).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    function lerValor() {
        var t = String(valor.value || '').replace(/\s|R\$/g, '');
        if (t.indexOf(',') !== -1) { t = t.replace(/\./g, '').replace(',', '.'); }
        var n = parseFloat(t);
        return isNaN(n) ? null : n;
    }
    function atualizarResumo() {
        var op = conta.options[conta.selectedIndex];
        var temConta = op && op.value;
        var saldo = temConta ? parseFloat(op.getAttribute('data-saldo') || '0') : null;
        var v = lerValor();
        var t = tipoAtual();
        var sinal = t === 'receita' ? 1 : -1;
        campo('conta').textContent = temConta ? op.textContent : '—';
        campo('saldo').textContent = saldo === null ? '—' : brl(saldo);
        campo('valor').textContent = v === null ? '—' : (t === 'transferencia' ? 'sai ' : (sinal > 0 ? '+ ' : '− ')) + brl(Math.abs(v)).replace('−', '');
        var depois = campo('depois');
        var nota = campo('nota');
        depois.classList.remove('bo-neg', 'bo-pos');
        if (!novo) {
            depois.textContent = '—';
            nota.textContent = 'O saldo atual já inclui este lançamento.';
            return;
        }
        if (previsto()) {
            depois.textContent = saldo === null ? '—' : brl(saldo);
            nota.textContent = 'Conta prevista: o saldo só muda quando ela for baixada.';
            return;
        }
        if (saldo === null || v === null) {
            depois.textContent = '—';
            nota.textContent = '';
            return;
        }
        var resultado = saldo + sinal * Math.abs(v);
        depois.textContent = brl(resultado);
        depois.classList.add(resultado < 0 ? 'bo-neg' : 'bo-pos');
        nota.textContent = resultado < 0 ? 'Atenção: a conta fica negativa.' : '';
    }
    conta.addEventListener('change', atualizarResumo);
    valor.addEventListener('input', atualizarResumo);
    aoMudar('tipo', atualizarResumo);
    aoMudar('situacao', atualizarResumo);
    atualizarResumo();
})();
</script>
<?php endif; ?>

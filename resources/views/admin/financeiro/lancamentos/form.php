<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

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
foreach ($opcoes['contas'] as $c) {
    $contaPorId[(int) $c['id']] = $c['nome'];
}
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

<section class="status-card">
    <form method="post" action="<?php echo $action; ?>" class="form-grid" enctype="multipart/form-data" id="form-lancamento">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <?php if ($automatico): ?>
            <p class="full">
                <strong><?php echo Helpers::e(FG::TIPOS_LANCAMENTO[$lancamento['tipo']]); ?></strong>
                de R$ <?php echo number_format((float) $lancamento['valor'], 2, ',', '.'); ?>
                em <?php echo Helpers::e(date('d/m/Y', strtotime($lancamento['data_caixa']))); ?>
                (competência <?php echo Helpers::e($lancamento['competencia']); ?>),
                conta <?php echo Helpers::e(isset($contaPorId[(int) $lancamento['conta_id']]) ? $contaPorId[(int) $lancamento['conta_id']] : '#' . $lancamento['conta_id']); ?>.
                <?php echo Helpers::e($lancamento['descricao']); ?>
            </p>
        <?php else: ?>
            <label>
                Tipo
                <select name="tipo" id="lanc-tipo" required>
                    <?php foreach (FG::TIPOS_LANCAMENTO as $v => $r): ?>
                        <option value="<?php echo $v; ?>" <?php echo $sel($tipo, $v); ?>><?php echo Helpers::e($r); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (!is_array($lancamento)): ?>
                <label data-sem-transferencia>
                    Situação
                    <select name="situacao" id="lanc-situacao">
                        <option value="realizado" <?php echo $sel($situacao, 'realizado'); ?>>Realizado (já pago ou recebido)</option>
                        <option value="previsto" <?php echo $sel($situacao, 'previsto'); ?>>Previsto (a pagar ou a receber)</option>
                    </select>
                </label>
                <label data-so-previsto>
                    Parcelas
                    <input type="number" name="parcelas" min="1" max="<?php echo FG::MAX_PARCELAS; ?>" value="<?php echo (int) $value('parcelas', 1); ?>">
                    <small>Mais de uma divide o valor em parcelas mensais a partir do vencimento.</small>
                </label>
            <?php elseif ($situacao === 'previsto'): ?>
                <p class="full">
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
                <input type="text" name="valor" inputmode="decimal" placeholder="0,00" value="<?php echo Helpers::e($valorAtual); ?>" required <?php echo $comBaixa ? 'readonly' : ''; ?>>
            </label>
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
                <select name="conta_id" required>
                    <option value="">Selecione</option>
                    <?php foreach ($opcoes['contas'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('conta_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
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
        <?php endif; ?>

        <label data-sem-transferencia>
            Categoria
            <select name="categoria_id" id="lanc-categoria">
                <option value="">Selecione</option>
                <?php foreach ($opcoes['categorias'] as $c): ?>
                    <?php if ($automatico && $c['tipo'] !== $lancamento['tipo']) { continue; } ?>
                    <option value="<?php echo (int) $c['id']; ?>" data-tipo="<?php echo Helpers::e($c['tipo']); ?>" <?php echo $sel($value('categoria_id'), $c['id']); ?>>
                        <?php echo Helpers::e((!empty($c['parent_id']) ? '— ' : '') . $c['nome'] . ($c['tipo'] === 'receita' ? ' (receita)' : ' (despesa)')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Centro de custo
            <select name="centro_custo_id">
                <option value="">Nenhum</option>
                <?php foreach ($opcoes['centros'] as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('centro_custo_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php if (!$automatico): ?>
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
            <label>
                Número do documento
                <input type="text" name="numero_documento" maxlength="80" value="<?php echo Helpers::e($value('numero_documento')); ?>" placeholder="Nota fiscal, boleto, recibo">
            </label>
            <label class="full">
                Descrição
                <input type="text" name="descricao" maxlength="255" value="<?php echo Helpers::e($value('descricao')); ?>">
            </label>
            <label class="full">
                Anexo (PDF, imagem ou XML, até 20 MB)
                <input type="file" name="anexo" accept=".pdf,.jpg,.jpeg,.png,.webp,.xml">
                <?php if (is_array($lancamento) && !empty($lancamento['anexo_caminho'])): ?>
                    <small>Anexo atual: <a href="/admin/financeiro/lancamentos/anexo?id=<?php echo $id; ?>" target="_blank" rel="noopener"><?php echo Helpers::e($lancamento['anexo_nome_original']); ?></a>. Enviar outro arquivo substitui o atual.</small>
                <?php endif; ?>
            </label>
        <?php endif; ?>

        <?php $cancel_url = '/admin/financeiro/lancamentos'; ?>
        <?php $show_save_and_new = !$automatico; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

<?php if (!$automatico): ?>
<script>
(function () {
    var tipo = document.getElementById('lanc-tipo');
    var categoria = document.getElementById('lanc-categoria');
    var rotuloConta = document.getElementById('lanc-conta-rotulo');
    if (!tipo || !categoria) { return; }

    function atualizar() {
        var t = tipo.value;
        var transferencia = t === 'transferencia';
        document.querySelectorAll('[data-so-transferencia]').forEach(function (el) { el.hidden = !transferencia; });
        document.querySelectorAll('[data-sem-transferencia]').forEach(function (el) { el.hidden = transferencia; });
        rotuloConta.textContent = transferencia ? 'Conta de origem' : 'Conta';
        Array.prototype.forEach.call(categoria.options, function (op) {
            if (!op.value) { return; }
            var mostrar = op.getAttribute('data-tipo') === t;
            op.hidden = !mostrar;
            op.disabled = !mostrar;
            if (!mostrar && op.selected) { categoria.value = ''; }
        });
    }

    tipo.addEventListener('change', atualizar);
    atualizar();

    // Previsto: mostra parcelas e troca o rótulo da data para "Vencimento".
    var situacao = document.getElementById('lanc-situacao');
    var rotuloData = document.getElementById('lanc-data-rotulo');
    function atualizarSituacao() {
        var previsto = situacao && situacao.value === 'previsto' && tipo.value !== 'transferencia';
        document.querySelectorAll('[data-so-previsto]').forEach(function (el) { el.hidden = !previsto; });
        if (situacao && rotuloData) { rotuloData.textContent = previsto ? 'Vencimento' : 'Data de caixa'; }
    }
    if (situacao) {
        situacao.addEventListener('change', atualizarSituacao);
        tipo.addEventListener('change', atualizarSituacao);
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
})();
</script>
<?php endif; ?>

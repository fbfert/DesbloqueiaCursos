<?php
use App\Core\Helpers;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$base = is_array($recorrencia) ? $recorrencia : array('tipo' => 'despesa', 'inicio' => date('Y-m'), 'dia_vencimento' => 10, 'ativa' => 1);
$value = function ($key, $default = '') use ($oldData, $base) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return array_key_exists($key, $base) && $base[$key] !== null ? $base[$key] : $default;
};
$id = is_array($recorrencia) ? (int) $recorrencia['id'] : 0;
$sel = function ($a, $b) { return (string) $a === (string) $b ? 'selected' : ''; };
$ativa = !empty($oldData) ? !empty($oldData['ativa']) : !empty($base['ativa']);
$valor = $value('valor');
if ($valor !== '' && is_numeric($valor)) {
    $valor = number_format((float) $valor, 2, ',', '.');
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">
            <?php echo $id > 0
                ? 'Ao salvar, as contas futuras desta recorrência que ainda não foram baixadas recebem os novos dados. Desativar cancela as contas futuras em aberto; as vencidas continuam para você pagar.'
                : 'O sistema gera uma conta por mês, do mês de início até dois meses à frente. Se o dia não existir no mês (ex.: 31 em fevereiro), vale o último dia.'; ?>
        </p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/recorrencias/editar' : '/admin/financeiro/recorrencias/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>
            Tipo
            <select name="tipo" id="rec-tipo" required>
                <option value="despesa" <?php echo $sel($value('tipo'), 'despesa'); ?>>Despesa (a pagar)</option>
                <option value="receita" <?php echo $sel($value('tipo'), 'receita'); ?>>Receita (a receber)</option>
            </select>
        </label>
        <label>Descrição <input type="text" name="descricao" maxlength="200" required placeholder="Ex.: Aluguel da sala" value="<?php echo Helpers::e($value('descricao')); ?>"></label>
        <label>Valor mensal (R$) <input type="text" name="valor" inputmode="decimal" required value="<?php echo Helpers::e($valor); ?>"></label>
        <label>Dia do vencimento <input type="number" name="dia_vencimento" min="1" max="31" required value="<?php echo (int) $value('dia_vencimento', 10); ?>"></label>
        <label>Mês de início <input type="month" name="inicio" required value="<?php echo Helpers::e($value('inicio')); ?>"></label>
        <label>Mês final (opcional) <input type="month" name="fim" value="<?php echo Helpers::e($value('fim')); ?>"></label>
        <label>
            Conta
            <select name="conta_id" required>
                <option value="">Selecione</option>
                <?php foreach ($opcoes['contas'] as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('conta_id'), $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Categoria
            <select name="categoria_id" id="rec-categoria" required>
                <option value="">Selecione</option>
                <?php foreach ($opcoes['categorias'] as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" data-tipo="<?php echo Helpers::e($c['tipo']); ?>" <?php echo $sel($value('categoria_id'), $c['id']); ?>>
                        <?php echo Helpers::e((!empty($c['parent_id']) ? '— ' : '') . $c['nome']); ?>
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
        <label>
            Favorecido
            <select name="favorecido_id">
                <option value="">Nenhum</option>
                <?php foreach ($opcoes['favorecidos'] as $fv): ?>
                    <option value="<?php echo (int) $fv['id']; ?>" <?php echo $sel($value('favorecido_id'), $fv['id']); ?>><?php echo Helpers::e($fv['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="checkbox-inline"><input type="checkbox" name="ativa" value="1" <?php echo $ativa ? 'checked' : ''; ?>> Ativa (gera contas novas)</label>
        <?php $cancel_url = '/admin/financeiro/recorrencias'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>
<script>
(function () {
    var tipo = document.getElementById('rec-tipo');
    var categoria = document.getElementById('rec-categoria');
    if (!tipo || !categoria) { return; }
    function filtrar() {
        Array.prototype.forEach.call(categoria.options, function (op) {
            if (!op.value) { return; }
            var mostrar = op.getAttribute('data-tipo') === tipo.value;
            op.hidden = !mostrar;
            op.disabled = !mostrar;
            if (!mostrar && op.selected) { categoria.value = ''; }
        });
    }
    tipo.addEventListener('change', filtrar);
    filtrar();
})();
</script>

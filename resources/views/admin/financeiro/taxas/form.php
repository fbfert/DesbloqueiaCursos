<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$value = function ($key, $default = '') use ($oldData, $taxa) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return is_array($taxa) && array_key_exists($key, $taxa) && $taxa[$key] !== null ? $taxa[$key] : $default;
};
$id = is_array($taxa) ? (int) $taxa['id'] : 0;
$percentual = $value('percentual', '0');
if (is_numeric($percentual)) {
    $percentual = rtrim(rtrim(number_format((float) $percentual, 4, ',', ''), '0'), ',');
}
$fixo = $value('valor_fixo', '0');
if (is_numeric($fixo)) {
    $fixo = number_format((float) $fixo, 2, ',', '');
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">Exemplo: PIX a 0,99% sem valor fixo; cartão a 3,99% + R$ 0,50. O valor fixo é cobrado uma vez por pedido.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/taxas/editar' : '/admin/financeiro/taxas/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>
            Meio de pagamento
            <select name="meio" required>
                <?php foreach (FG::MEIOS as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo (string) $value('meio') === $v ? 'selected' : ''; ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Percentual (%) <input type="text" name="percentual" inputmode="decimal" value="<?php echo Helpers::e($percentual); ?>"></label>
        <label>Valor fixo por pedido (R$) <input type="text" name="valor_fixo" inputmode="decimal" value="<?php echo Helpers::e($fixo); ?>"></label>
        <label>Vigente desde <input type="date" name="vigente_desde" required value="<?php echo Helpers::e($value('vigente_desde', date('Y-m-d'))); ?>"></label>
        <?php $cancel_url = '/admin/financeiro/taxas'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

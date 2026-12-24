<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$value = function ($key, $default = '') use ($oldData, $conta) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return is_array($conta) && array_key_exists($key, $conta) && $conta[$key] !== null ? $conta[$key] : $default;
};
$id = is_array($conta) ? (int) $conta['id'] : 0;
$saldo = $value('saldo_inicial', '0');
if (is_numeric($saldo)) {
    $saldo = number_format((float) $saldo, 2, ',', '.');
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">Informe o saldo que a conta tinha na data de abertura no sistema; os lançamentos fazem o resto.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/contas/editar' : '/admin/financeiro/contas/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>Nome <input type="text" name="nome" maxlength="120" required value="<?php echo Helpers::e($value('nome')); ?>"></label>
        <label>
            Tipo
            <select name="tipo" required>
                <?php foreach (FG::TIPOS_CONTA as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo (string) $value('tipo', 'banco') === $v ? 'selected' : ''; ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Banco <input type="text" name="banco" maxlength="120" value="<?php echo Helpers::e($value('banco')); ?>"></label>
        <label>Agência <input type="text" name="agencia" maxlength="30" value="<?php echo Helpers::e($value('agencia')); ?>"></label>
        <label>Número da conta <input type="text" name="numero" maxlength="40" value="<?php echo Helpers::e($value('numero')); ?>"></label>
        <label>Saldo inicial (R$) <input type="text" name="saldo_inicial" inputmode="decimal" value="<?php echo Helpers::e($saldo); ?>"></label>
        <label>Data de abertura <input type="date" name="data_abertura" value="<?php echo Helpers::e($value('data_abertura')); ?>"></label>
        <?php $cancel_url = '/admin/financeiro/contas'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

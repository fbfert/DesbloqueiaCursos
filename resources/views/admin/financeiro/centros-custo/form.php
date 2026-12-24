<?php
use App\Core\Helpers;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$id = is_array($centro) ? (int) $centro['id'] : 0;
$nome = array_key_exists('nome', $oldData) ? $oldData['nome'] : (is_array($centro) ? $centro['nome'] : '');
$ativo = !empty($oldData) ? !empty($oldData['ativo']) : (!is_array($centro) || !empty($centro['ativo']));
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">Centros desativados continuam nos lançamentos antigos, mas não aparecem em novos.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/centros-custo/editar' : '/admin/financeiro/centros-custo/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>Nome <input type="text" name="nome" maxlength="120" required value="<?php echo Helpers::e($nome); ?>"></label>
        <label class="checkbox-inline"><input type="checkbox" name="ativo" value="1" <?php echo $ativo ? 'checked' : ''; ?>> Ativo</label>
        <?php $cancel_url = '/admin/financeiro/centros-custo'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

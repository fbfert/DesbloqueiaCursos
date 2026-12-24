<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$padraoPai = null;
foreach ($pais as $p) {
    if ((int) $p['id'] === (int) $parent_id_padrao) {
        $padraoPai = $p;
    }
}
$base = is_array($categoria) ? $categoria : array(
    'parent_id' => $padraoPai ? $padraoPai['id'] : '',
    'tipo' => $padraoPai ? $padraoPai['tipo'] : 'despesa',
    'grupo_dre' => $padraoPai ? $padraoPai['grupo_dre'] : 'despesas_operacionais',
    'ativa' => 1,
);
$value = function ($key, $default = '') use ($oldData, $base) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return array_key_exists($key, $base) && $base[$key] !== null ? $base[$key] : $default;
};
$id = is_array($categoria) ? (int) $categoria['id'] : 0;
$sistema = is_array($categoria) && !empty($categoria['chave_sistema']);
$ativa = !empty($oldData) ? !empty($oldData['ativa']) : !empty($base['ativa']);
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">
            <?php echo $sistema
                ? 'Esta categoria é usada pelos lançamentos automáticos: pode ser renomeada e receber código contábil, mas não pode ser desativada nem mudar de tipo.'
                : 'Subcategorias precisam ser do mesmo tipo da categoria superior.'; ?>
        </p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/categorias/editar' : '/admin/financeiro/categorias/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>Nome <input type="text" name="nome" maxlength="120" required value="<?php echo Helpers::e($value('nome')); ?>"></label>
        <label>
            Tipo
            <select name="tipo" required>
                <option value="receita" <?php echo $value('tipo') === 'receita' ? 'selected' : ''; ?>>Receita</option>
                <option value="despesa" <?php echo $value('tipo') === 'despesa' ? 'selected' : ''; ?>>Despesa</option>
            </select>
        </label>
        <label>
            Categoria superior
            <select name="parent_id">
                <option value="">Nenhuma (primeiro nível)</option>
                <?php foreach ($pais as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>" <?php echo (string) $value('parent_id') === (string) $p['id'] ? 'selected' : ''; ?>>
                        <?php echo Helpers::e($p['nome'] . ($p['tipo'] === 'receita' ? ' (receita)' : ' (despesa)')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Grupo da DRE
            <select name="grupo_dre" required>
                <?php foreach (FG::GRUPOS_DRE as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo (string) $value('grupo_dre') === $v ? 'selected' : ''; ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Código contábil <input type="text" name="codigo_contabil" maxlength="40" value="<?php echo Helpers::e($value('codigo_contabil')); ?>" placeholder="Ex.: 4.1.02.005"></label>
        <label>Ordem <input type="number" name="ordem" value="<?php echo (int) $value('ordem', 0); ?>"></label>
        <label class="checkbox-inline">
            <input type="checkbox" name="ativa" value="1" <?php echo $ativa ? 'checked' : ''; ?> <?php echo $sistema ? 'disabled' : ''; ?>>
            Ativa (aparece em novos lançamentos)
        </label>
        <?php if ($sistema): ?><input type="hidden" name="ativa" value="1"><?php endif; ?>
        <?php $cancel_url = '/admin/financeiro/categorias'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

<?php
use App\Core\Helpers;
use App\Services\FinFavorecidoService as FV;

$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$base = is_array($favorecido) ? $favorecido : array('tipo_pessoa' => 'pj', 'ativo' => 1);
$value = function ($key, $default = '') use ($oldData, $base) {
    if (array_key_exists($key, $oldData)) {
        return $oldData[$key];
    }
    return array_key_exists($key, $base) && $base[$key] !== null ? $base[$key] : $default;
};
$id = is_array($favorecido) ? (int) $favorecido['id'] : 0;
$sel = function ($a, $b) { return (string) $a === (string) $b ? 'selected' : ''; };
$ativo = !empty($oldData) ? !empty($oldData['ativo']) : !empty($base['ativo']);
$documento = $value('documento');
if (preg_match('/^\d+$/', (string) $documento)) {
    $documento = FV::formatarDocumento($documento);
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">O CPF/CNPJ é opcional, mas quando informado precisa ser válido e não pode repetir. A categoria padrão é sugerida ao lançar uma despesa ou receita para este favorecido.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="<?php echo $id > 0 ? '/admin/financeiro/favorecidos/editar' : '/admin/financeiro/favorecidos/criar'; ?>" class="form-grid">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <label>
            Tipo de pessoa
            <select name="tipo_pessoa" required>
                <?php foreach (FV::TIPOS_PESSOA as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo $sel($value('tipo_pessoa'), $v); ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>CPF ou CNPJ <input type="text" name="documento" inputmode="numeric" maxlength="18" value="<?php echo Helpers::e($documento); ?>"></label>
        <label>Nome (razão social ou nome completo) <input type="text" name="nome" maxlength="160" required value="<?php echo Helpers::e($value('nome')); ?>"></label>
        <label>Nome fantasia <input type="text" name="nome_fantasia" maxlength="160" value="<?php echo Helpers::e($value('nome_fantasia')); ?>"></label>
        <label>E-mail <input type="email" name="email" maxlength="160" value="<?php echo Helpers::e($value('email')); ?>"></label>
        <label>Telefone <input type="text" name="telefone" maxlength="30" value="<?php echo Helpers::e($value('telefone')); ?>"></label>
        <label>
            Tipo da chave PIX
            <select name="chave_pix_tipo">
                <option value="">Sem chave PIX</option>
                <?php foreach (FV::TIPOS_CHAVE_PIX as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo $sel($value('chave_pix_tipo'), $v); ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Chave PIX <input type="text" name="chave_pix" maxlength="120" value="<?php echo Helpers::e($value('chave_pix')); ?>"></label>
        <label>Banco <input type="text" name="banco" maxlength="120" value="<?php echo Helpers::e($value('banco')); ?>"></label>
        <label>Agência <input type="text" name="agencia" maxlength="30" value="<?php echo Helpers::e($value('agencia')); ?>"></label>
        <label>Conta <input type="text" name="conta" maxlength="40" value="<?php echo Helpers::e($value('conta')); ?>"></label>
        <label>
            Categoria padrão
            <select name="categoria_padrao_id">
                <option value="">Nenhuma</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($value('categoria_padrao_id'), $c['id']); ?>>
                        <?php echo Helpers::e((!empty($c['parent_id']) ? '— ' : '') . $c['nome'] . ($c['tipo'] === 'receita' ? ' (receita)' : ' (despesa)')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="full">Observações <textarea name="observacoes" rows="3" maxlength="2000"><?php echo Helpers::e($value('observacoes')); ?></textarea></label>
        <label class="checkbox-inline"><input type="checkbox" name="ativo" value="1" <?php echo $ativo ? 'checked' : ''; ?>> Ativo (aparece em novos lançamentos)</label>
        <?php $cancel_url = '/admin/financeiro/favorecidos'; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>

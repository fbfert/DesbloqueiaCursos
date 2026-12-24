<?php
/**
 * Categoria e centro de custo do lançamento. Usado pelo form.php tanto no
 * lançamento manual quanto no automático (onde só esses dois mudam).
 * Espera: $opcoes, $value, $sel, $automatico, $lancamento.
 */
use App\Core\Helpers;
?>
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

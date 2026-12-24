<?php
use App\Core\Helpers;

$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$num = function ($v, $casas = 2) { return $v === null || $v === '' ? '' : number_format((float) $v, $casas, ',', '.'); };
$t = $editando ?: array();
$campo = function ($nome, $padrao = '') use ($old, $t) {
    if (is_array($old) && array_key_exists($nome, $old)) {
        return $old[$nome];
    }

    return array_key_exists($nome, $t) ? $t[$nome] : $padrao;
};
$faixas = isset($t['faixas']) ? $t['faixas'] : array();
while (count($faixas) < 6) {
    $faixas[] = array('ate' => '', 'aliquota' => '', 'deducao' => '');
}
$novo = $vigenciaEditada === '';
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Tabelas de retenção</h1>
        <p class="admin-page__subtitle">Parâmetros do INSS e do IRRF usados no cálculo informativo dos repasses. Cada tabela vale a partir do mês de início até a próxima. Quando a lei mudar, cadastre uma nova vigência em vez de editar a antiga.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/retencoes">Relatório de retenções</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <h2>Vigências</h2>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">A partir de</th><th scope="col">INSS</th><th scope="col">Teto</th><th scope="col">Isenção do IRRF (com redução)</th><th scope="col">Fonte</th><th scope="col"></th></tr></thead>
            <tbody>
                <?php foreach ($tabelas as $tb): ?>
                    <tr>
                        <th scope="row" style="text-align:left"><?php echo Helpers::e(substr($tb['vigencia_inicio'], 5, 2) . '/' . substr($tb['vigencia_inicio'], 0, 4)); ?></th>
                        <td><?php echo $num($tb['inss_aliquota']); ?>%</td>
                        <td><?php echo $brl($tb['inss_teto']); ?></td>
                        <td><?php echo $tb['reducao_isencao_ate'] > 0 ? 'até ' . $brl($tb['reducao_isencao_ate']) : '—'; ?></td>
                        <td><small><?php echo Helpers::e((string) $tb['fonte']); ?></small></td>
                        <td><a href="/admin/financeiro/retencoes/tabelas?vigencia=<?php echo Helpers::e($tb['vigencia_inicio']); ?>"><?php echo !empty($podeGerenciar) ? 'Editar' : 'Ver'; ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($tabelas)): ?><tr><td colspan="6">Nenhuma tabela cadastrada.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$novo && !empty($podeGerenciar)): ?><p><a class="button-link button-link--ghost" href="/admin/financeiro/retencoes/tabelas">Nova vigência</a></p><?php endif; ?>
</section>

<?php if (!empty($podeGerenciar)): ?>
<section class="status-card">
    <h2><?php echo $novo ? 'Nova vigência' : 'Vigência ' . Helpers::e(substr($vigenciaEditada, 5, 2) . '/' . substr($vigenciaEditada, 0, 4)); ?></h2>
    <?php if ($novo && $editando): ?><p>Os campos partem da vigência mais recente: ajuste o que mudou.</p><?php endif; ?>
    <form method="post" action="/admin/financeiro/retencoes/tabelas" class="form-grid">
        <?php echo $csrfField; ?>
        <input type="hidden" name="vigencia_original" value="<?php echo Helpers::e($vigenciaEditada); ?>">
        <label>Vale a partir de <input type="month" name="vigencia_inicio" required value="<?php echo Helpers::e($campo('vigencia_inicio')); ?>" <?php echo $novo ? '' : 'readonly'; ?>></label>
        <label>Fonte dos valores <input type="text" name="fonte" maxlength="255" value="<?php echo Helpers::e((string) $campo('fonte')); ?>"></label>

        <fieldset class="full">
            <legend>INSS do contribuinte individual</legend>
            <label>Alíquota (%) <input type="text" inputmode="decimal" name="inss_aliquota" required value="<?php echo Helpers::e($num($campo('inss_aliquota'))); ?>"></label>
            <label>Teto (R$) <input type="text" inputmode="decimal" name="inss_teto" required value="<?php echo Helpers::e($num($campo('inss_teto'))); ?>"></label>
            <label>Cota patronal (%) <input type="text" inputmode="decimal" name="inss_patronal_aliquota" required value="<?php echo Helpers::e($num($campo('inss_patronal_aliquota', 20))); ?>"></label>
        </fieldset>

        <fieldset class="full">
            <legend>IRRF — tabela progressiva mensal</legend>
            <p><small>Deixe "Até" em branco na última faixa ("acima de"). Linhas sem alíquota são ignoradas.</small></p>
            <table class="admin-table">
                <thead><tr><th scope="col">Faixa</th><th scope="col">Até (R$)</th><th scope="col">Alíquota (%)</th><th scope="col">Parcela a deduzir (R$)</th></tr></thead>
                <tbody>
                    <?php foreach ($faixas as $i => $f): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><input type="text" inputmode="decimal" name="faixa_ate[]" aria-label="Faixa <?php echo $i + 1; ?>: até" value="<?php echo Helpers::e(is_array($old) && isset($old['faixa_ate'][$i]) ? $old['faixa_ate'][$i] : $num($f['ate'])); ?>"></td>
                            <td><input type="text" inputmode="decimal" name="faixa_aliquota[]" aria-label="Faixa <?php echo $i + 1; ?>: alíquota" value="<?php echo Helpers::e(is_array($old) && isset($old['faixa_aliquota'][$i]) ? $old['faixa_aliquota'][$i] : ($f['aliquota'] === '' ? '' : $num($f['aliquota'], 1))); ?>"></td>
                            <td><input type="text" inputmode="decimal" name="faixa_deducao[]" aria-label="Faixa <?php echo $i + 1; ?>: parcela a deduzir" value="<?php echo Helpers::e(is_array($old) && isset($old['faixa_deducao'][$i]) ? $old['faixa_deducao'][$i] : $num($f['deducao'])); ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <label>Dedução por dependente (R$) <input type="text" inputmode="decimal" name="irrf_deducao_dependente" required value="<?php echo Helpers::e($num($campo('irrf_deducao_dependente'))); ?>"></label>
            <label>Desconto simplificado mensal (R$) <input type="text" inputmode="decimal" name="irrf_desconto_simplificado" required value="<?php echo Helpers::e($num($campo('irrf_desconto_simplificado', 0))); ?>"></label>
        </fieldset>

        <fieldset class="full">
            <legend>Redução do IRRF (Lei 15.270/2025)</legend>
            <p><small>Até o primeiro limite, a redução é total (até o máximo). Entre os dois limites: constante − fator × rendimento bruto. Acima do segundo, não há redução. Zere os campos se não houver redução.</small></p>
            <label>Redução total até (R$) <input type="text" inputmode="decimal" name="reducao_isencao_ate" value="<?php echo Helpers::e($num($campo('reducao_isencao_ate', 0))); ?>"></label>
            <label>Redução máxima (R$) <input type="text" inputmode="decimal" name="reducao_maxima" value="<?php echo Helpers::e($num($campo('reducao_maxima', 0))); ?>"></label>
            <label>Constante (R$) <input type="text" inputmode="decimal" name="reducao_constante" value="<?php echo Helpers::e($num($campo('reducao_constante', 0))); ?>"></label>
            <label>Fator <input type="text" inputmode="decimal" name="reducao_fator" value="<?php echo Helpers::e(str_replace('.', ',', (string) (float) $campo('reducao_fator', 0))); ?>"></label>
            <label>Redução parcial até (R$) <input type="text" inputmode="decimal" name="reducao_ate" value="<?php echo Helpers::e($num($campo('reducao_ate', 0))); ?>"></label>
        </fieldset>

        <div class="cta-group full">
            <button type="submit" class="button-link button-link--primary">Salvar tabela</button>
        </div>
    </form>
</section>
<?php endif; ?>
</div>

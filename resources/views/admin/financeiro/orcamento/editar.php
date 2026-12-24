<?php
use App\Core\Helpers;

$ano = (int) $grade['ano'];
$meses = array(1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez');
$fmt = function ($v) { return $v === null ? '' : number_format((float) $v, 2, ',', '.'); };
$grupos = array('despesa' => 'Despesas — limite de gasto por mês', 'receita' => 'Receitas — meta por mês');
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Orçamento de <?php echo $ano; ?></h1>
        <p class="admin-page__subtitle">Informe o valor de cada categoria por mês (competência). Deixe em branco para não orçar. O valor de uma categoria-pai é comparado com o realizado dela e das subcategorias; orce no pai ou nas filhas, conforme o detalhe que quiser acompanhar.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/orcamento/editar?ano=<?php echo $ano - 1; ?>">← <?php echo $ano - 1; ?></a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/orcamento/editar?ano=<?php echo $ano + 1; ?>"><?php echo $ano + 1; ?> →</a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/orcamento?competencia=<?php echo $ano === (int) date('Y') ? date('Y-m') : $ano . '-01'; ?>">Acompanhamento</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<form method="post" action="/admin/financeiro/orcamento/editar" id="form-orcamento">
    <?php echo $csrfField; ?>
    <input type="hidden" name="ano" value="<?php echo $ano; ?>">
    <?php foreach ($grupos as $tipo => $titulo): ?>
        <section class="status-card">
            <h2><?php echo Helpers::e($titulo); ?></h2>
            <div class="table-wrap">
                <table class="admin-table fin-orcamento">
                    <thead>
                        <tr>
                            <th scope="col">Categoria</th>
                            <?php foreach ($meses as $m => $nome): ?><th scope="col"><?php echo $nome; ?></th><?php endforeach; ?>
                            <th scope="col" style="text-align:right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grade['linhas'] as $l): if ($l['tipo'] !== $tipo) { continue; } ?>
                            <tr data-linha>
                                <th scope="row" style="text-align:left;min-width:12rem">
                                    <?php echo Helpers::e($l['nome']); ?><?php echo $l['ativa'] ? '' : ' <small>(inativa)</small>'; ?>
                                    <br><button type="button" class="button-link button-link--ghost" data-repetir>Repetir em todos os meses</button>
                                </th>
                                <?php foreach ($meses as $m => $nome): ?>
                                    <td><input type="text" inputmode="decimal" name="valor[<?php echo (int) $l['id']; ?>][<?php echo $m; ?>]" value="<?php echo Helpers::e($fmt($l['meses'][$m])); ?>" aria-label="<?php echo Helpers::e($l['nome'] . ' — ' . $nome . '/' . $ano); ?>" size="8" data-valor></td>
                                <?php endforeach; ?>
                                <td style="text-align:right;white-space:nowrap" data-total><?php echo 'R$ ' . number_format($l['total'], 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
    <div class="cta-group">
        <button type="submit" class="button-link button-link--primary">Salvar orçamento de <?php echo $ano; ?></button>
    </div>
</form>
</div>
<style>.fin-orcamento input { width: 6.5rem; text-align: right; }</style>
<script>
(function () {
    function numero(v) { v = String(v || '').replace(/R\$|\s/g, ''); if (v.indexOf(',') >= 0) { v = v.replace(/\./g, '').replace(',', '.'); } var n = parseFloat(v); return isNaN(n) ? 0 : n; }
    function total(tr) {
        var s = 0;
        tr.querySelectorAll('[data-valor]').forEach(function (i) { s += numero(i.value); });
        tr.querySelector('[data-total]').textContent = 'R$ ' + s.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    var form = document.getElementById('form-orcamento');
    form.addEventListener('input', function (e) { var tr = e.target.closest('[data-linha]'); if (tr) { total(tr); } });
    form.addEventListener('click', function (e) {
        if (!e.target.matches('[data-repetir]')) { return; }
        var tr = e.target.closest('[data-linha]');
        var campos = tr.querySelectorAll('[data-valor]');
        var origem = '';
        campos.forEach(function (i) { if (origem === '' && i.value.trim() !== '') { origem = i.value; } });
        if (origem === '') { campos[0].focus(); return; }
        campos.forEach(function (i) { i.value = origem; });
        total(tr);
    });
})();
</script>

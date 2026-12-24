<?php
use App\Core\Helpers;
use App\Services\RelatorioFinanceiroService as RF;

$periodo = $dre['periodo'];
$meses = $dre['meses'];
$csvUrl = '/admin/financeiro/relatorios/dre?' . http_build_query(array('inicio' => $periodo['inicio'], 'fim' => $periodo['fim'], 'formato' => 'csv'));
$num = function ($v) {
    $v = round((float) $v, 2);
    if ($v == 0) {
        return '—';
    }

    return ($v < 0 ? '−' : '') . number_format(abs($v), 2, ',', '.');
};
$pct = function ($v) { return $v === null ? '—' : number_format($v, 1, ',', '.') . '%'; };
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">DRE gerencial</h1>
        <p class="admin-page__subtitle">Resultado por competência (mês a que o valor se refere), só com lançamentos realizados. Contas a pagar e a receber em aberto e transferências entre contas não entram. Valores em R$; negativos com "−".</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require __DIR__ . '/_abas.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Linha</th>
                    <?php foreach ($meses as $m): ?><th scope="col" style="text-align:right"><?php echo Helpers::e(RF::rotuloMes($m)); ?></th><?php endforeach; ?>
                    <th scope="col" style="text-align:right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dre['linhas'] as $l): ?>
                    <?php $subtotal = $l['tipo'] === 'subtotal'; ?>
                    <tr<?php echo $subtotal ? ' style="font-weight:700;border-top:2px solid currentColor"' : ''; ?>>
                        <th scope="row" style="text-align:left<?php echo $subtotal ? '' : ';font-weight:600'; ?>"><?php echo Helpers::e($l['rotulo']); ?></th>
                        <?php foreach ($meses as $m): ?><td style="text-align:right;white-space:nowrap"><?php echo $num($l['valores'][$m]); ?></td><?php endforeach; ?>
                        <td style="text-align:right;white-space:nowrap"><?php echo $num($l['total']); ?></td>
                    </tr>
                    <?php if (!$subtotal): ?>
                        <?php foreach ($l['categorias'] as $c): ?>
                            <tr>
                                <td style="padding-left:1.5rem">
                                    <?php echo Helpers::e($c['nome']); ?>
                                    <?php if (!empty($c['codigo_contabil'])): ?><small>(<?php echo Helpers::e($c['codigo_contabil']); ?>)</small><?php endif; ?>
                                </td>
                                <?php foreach ($meses as $m): ?><td style="text-align:right;white-space:nowrap"><?php echo $num($c['valores'][$m]); ?></td><?php endforeach; ?>
                                <td style="text-align:right;white-space:nowrap"><?php echo $num($c['total']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr>
                    <th scope="row" style="text-align:left">Margem líquida</th>
                    <?php foreach ($meses as $m): ?><td style="text-align:right"><?php echo $pct($dre['margem'][$m]); ?></td><?php endforeach; ?>
                    <td style="text-align:right"><?php echo $pct($dre['margem_total']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <p><small>A margem líquida é o resultado líquido dividido pela receita bruta. A linha de cada grupo é a soma das categorias abaixo dela; o grupo vem da categoria no plano de contas.</small></p>
</section>
</div>

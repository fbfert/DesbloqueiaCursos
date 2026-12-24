<?php
use App\Core\Helpers;

$periodo = $relatorio['periodo'];
$brl = function ($v) {
    $v = round((float) $v, 2);

    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$t = $relatorio['totais'];
$totalDespesas = $t['despesas'] > 0 ? $t['despesas'] : 0;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Resultado por centro de custo</h1>
        <p class="admin-page__subtitle">Onde o dinheiro é gasto, por competência e só com lançamentos realizados. "Sem centro de custo" reúne os lançamentos sem centro, como as vendas automáticas.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require __DIR__ . '/_abas.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Centro de custo</th><th scope="col" style="text-align:right">Receitas</th><th scope="col" style="text-align:right">Despesas</th><th scope="col" style="text-align:right">% das despesas</th><th scope="col" style="text-align:right">Resultado</th></tr></thead>
            <tbody>
                <?php if (empty($relatorio['centros'])): ?>
                    <tr><td colspan="5">Nenhum lançamento realizado no período.</td></tr>
                <?php endif; ?>
                <?php foreach ($relatorio['centros'] as $c): ?>
                    <tr>
                        <th scope="row" style="text-align:left">
                            <?php if ($c['id'] > 0): ?>
                                <a href="/admin/financeiro/lancamentos?periodo_por=competencia&amp;competencia_inicio=<?php echo Helpers::e($periodo['inicio']); ?>&amp;competencia_fim=<?php echo Helpers::e($periodo['fim']); ?>&amp;centro_custo_id=<?php echo (int) $c['id']; ?>"><?php echo Helpers::e($c['nome']); ?></a>
                            <?php else: ?>
                                <?php echo Helpers::e($c['nome']); ?>
                            <?php endif; ?>
                        </th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['receitas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$c['despesas']); ?></td>
                        <td style="text-align:right"><?php echo $totalDespesas > 0 ? number_format($c['despesas'] / $totalDespesas * 100, 1, ',', '.') . '%' : '—'; ?></td>
                        <td style="text-align:right;white-space:nowrap"><strong><?php echo $brl($c['resultado']); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;border-top:2px solid currentColor">
                    <th scope="row" style="text-align:left">Total</th>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['receitas']); ?></td>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$t['despesas']); ?></td>
                    <td style="text-align:right">100%</td>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['resultado']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
</div>

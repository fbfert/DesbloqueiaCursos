<?php
use App\Core\Helpers;

$periodo = $relatorio['periodo'];
$brl = function ($v) {
    $v = round((float) $v, 2);

    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$pct = function ($v) { return $v === null ? '—' : number_format($v, 1, ',', '.') . '%'; };
$t = $relatorio['totais'];
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Resultado por curso e turma</h1>
        <p class="admin-page__subtitle">Receitas e despesas realizadas ligadas a cada curso/evento, por competência. As vendas, taxas, estornos e repasses entram sozinhos; despesas manuais entram quando você informa o curso no lançamento. A linha "Sem curso" reúne as despesas gerais, para o total fechar com a DRE.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require __DIR__ . '/_abas.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Curso/evento</th><th scope="col" style="text-align:right">Receitas</th><th scope="col" style="text-align:right">Despesas</th><th scope="col" style="text-align:right">Resultado</th><th scope="col" style="text-align:right">Margem</th></tr></thead>
            <tbody>
                <?php if (empty($relatorio['cursos'])): ?>
                    <tr><td colspan="5">Nenhum lançamento realizado no período.</td></tr>
                <?php endif; ?>
                <?php foreach ($relatorio['cursos'] as $c): ?>
                    <tr>
                        <th scope="row" style="text-align:left">
                            <?php if ($c['id'] > 0 && count($c['turmas']) > 0): ?>
                                <details>
                                    <summary><?php echo Helpers::e($c['nome']); ?></summary>
                                    <table class="admin-table">
                                        <thead><tr><th>Turma</th><th style="text-align:right">Receitas</th><th style="text-align:right">Despesas</th><th style="text-align:right">Resultado</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($c['turmas'] as $tu): ?>
                                                <tr><td><?php echo Helpers::e($tu['nome']); ?></td><td style="text-align:right"><?php echo $brl($tu['receitas']); ?></td><td style="text-align:right"><?php echo $brl(-$tu['despesas']); ?></td><td style="text-align:right"><?php echo $brl($tu['resultado']); ?></td></tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </details>
                            <?php else: ?>
                                <?php echo Helpers::e($c['nome']); ?>
                            <?php endif; ?>
                        </th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['receitas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$c['despesas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><strong><?php echo $brl($c['resultado']); ?></strong></td>
                        <td style="text-align:right"><?php echo $pct($c['margem']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:700;border-top:2px solid currentColor">
                    <th scope="row" style="text-align:left">Total</th>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['receitas']); ?></td>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$t['despesas']); ?></td>
                    <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['resultado']); ?></td>
                    <td style="text-align:right"><?php echo $pct($t['margem']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
</div>

<?php
use App\Core\Helpers;
use App\Services\RelatorioFinanceiroService as RF;

$periodo = $fluxo['periodo'];
$brl = function ($v) {
    $v = round((float) $v, 2);

    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$situacao = array('passado' => 'Realizado', 'atual' => 'Mês atual', 'futuro' => 'Previsto');
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Fluxo de caixa previsto x realizado</h1>
        <p class="admin-page__subtitle">Por data de caixa, somando todas as contas. "Realizado" é o que já entrou ou saiu; "previsto" são as contas a pagar e a receber em aberto pelo vencimento. Contas vencidas e ainda em aberto aparecem no mês atual, porque é quando ainda se espera pagar ou receber.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require __DIR__ . '/_abas.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Mês</th>
                    <th scope="col" style="text-align:right">Saldo inicial</th>
                    <th scope="col" style="text-align:right">Entradas realizadas</th>
                    <th scope="col" style="text-align:right">Saídas realizadas</th>
                    <th scope="col" style="text-align:right">Entradas previstas</th>
                    <th scope="col" style="text-align:right">Saídas previstas</th>
                    <th scope="col" style="text-align:right">Saldo final</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fluxo['linhas'] as $l): ?>
                    <tr<?php echo $l['situacao'] === 'atual' ? ' style="font-weight:700"' : ''; ?>>
                        <th scope="row" style="text-align:left"><?php echo Helpers::e(RF::rotuloMes($l['mes'])); ?> <small>(<?php echo Helpers::e($situacao[$l['situacao']]); ?>)</small></th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['saldo_inicial']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['entradas_realizadas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$l['saidas_realizadas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $l['situacao'] === 'passado' ? '—' : $brl($l['entradas_previstas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $l['situacao'] === 'passado' ? '—' : $brl(-$l['saidas_previstas']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><strong><?php echo $brl($l['saldo_final']); ?></strong><?php echo $l['saldo_final'] < 0 ? '<br><small>caixa negativo</small>' : ''; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><small>O saldo inicial do primeiro mês é a soma dos saldos iniciais das contas mais tudo o que foi realizado antes dele. Transferências entre contas não mudam o total.</small></p>
</section>
</div>

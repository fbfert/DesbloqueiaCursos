<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Taxas dos meios de pagamento</h1>
        <p class="admin-page__subtitle">O AbacatePay não informa a taxa cobrada no webhook, então ela é calculada por esta tabela (percentual + valor fixo por pedido). Para mudar uma taxa, cadastre uma nova vigência: as vendas antigas continuam com a taxa da época.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/taxas/criar">Nova vigência</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Meio</th><th>Vigente desde</th><th>Percentual</th><th>Valor fixo por pedido</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($taxas)): ?>
                    <tr><td colspan="5">Nenhuma taxa cadastrada.</td></tr>
                <?php endif; ?>
                <?php foreach ($taxas as $t): ?>
                    <tr>
                        <td><?php echo Helpers::e(isset(FG::MEIOS[$t['meio']]) ? FG::MEIOS[$t['meio']] : $t['meio']); ?></td>
                        <td><?php echo Helpers::e(date('d/m/Y', strtotime($t['vigente_desde']))); ?></td>
                        <td><?php echo number_format((float) $t['percentual'], 2, ',', '.'); ?>%</td>
                        <td>R$ <?php echo number_format((float) $t['valor_fixo'], 2, ',', '.'); ?></td>
                        <td><a class="button-link button-link--ghost" href="/admin/financeiro/taxas/editar?id=<?php echo (int) $t['id']; ?>">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

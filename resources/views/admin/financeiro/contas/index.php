<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Contas financeiras</h1>
        <p class="admin-page__subtitle">Bancos, gateway e caixa por onde o dinheiro passa. O saldo atual é o saldo inicial mais as entradas menos as saídas lançadas.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/contas/criar">Nova conta</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Conta</th><th>Tipo</th><th>Banco / agência / número</th><th>Abertura</th><th>Saldo inicial</th><th>Saldo atual</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($contas)): ?>
                    <tr><td colspan="8">Nenhuma conta cadastrada.</td></tr>
                <?php endif; ?>
                <?php foreach ($contas as $c): ?>
                    <tr>
                        <td><a href="/admin/financeiro/lancamentos?conta_id=<?php echo (int) $c['id']; ?>"><?php echo Helpers::e($c['nome']); ?></a></td>
                        <td><?php echo Helpers::e(isset(FG::TIPOS_CONTA[$c['tipo']]) ? FG::TIPOS_CONTA[$c['tipo']] : $c['tipo']); ?></td>
                        <td><?php echo Helpers::e(trim(implode(' / ', array_filter(array($c['banco'], $c['agencia'], $c['numero']))))); ?></td>
                        <td><?php echo !empty($c['data_abertura']) ? Helpers::e(date('d/m/Y', strtotime($c['data_abertura']))) : ''; ?></td>
                        <td>R$ <?php echo number_format((float) $c['saldo_inicial'], 2, ',', '.'); ?></td>
                        <td><strong>R$ <?php echo number_format((float) $c['saldo_atual'], 2, ',', '.'); ?></strong></td>
                        <td><?php echo !empty($c['arquivada']) ? 'Arquivada' : 'Ativa'; ?></td>
                        <td>
                            <div class="split-actions">
                                <a class="button-link button-link--ghost" href="/admin/financeiro/contas/editar?id=<?php echo (int) $c['id']; ?>">Editar</a>
                                <form method="post" action="/admin/financeiro/contas/arquivar" class="admin-form" style="margin:0">
                                    <?php echo \App\Core\Csrf::field(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                                    <input type="hidden" name="arquivar" value="<?php echo !empty($c['arquivada']) ? '0' : '1'; ?>">
                                    <button type="submit" class="button-link button-link--ghost"><?php echo !empty($c['arquivada']) ? 'Reativar' : 'Arquivar'; ?></button>
                                </form>
                                <details>
                                    <summary class="button-link button-link--ghost">Excluir</summary>
                                    <form method="post" action="/admin/financeiro/contas/excluir" class="admin-form">
                                        <?php echo \App\Core\Csrf::field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                                        <small>Só contas sem lançamentos podem ser excluídas; as demais podem ser arquivadas.</small>
                                        <label>Justificativa <input type="text" name="justificativa" required></label>
                                        <button type="submit" class="button-link">Confirmar exclusão</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

<?php use App\Core\Helpers; ?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo $modo === 'pendentes' ? 'Sincronizar vendas pendentes' : 'Importar vendas antigas'; ?></h1>
        <p class="admin-page__subtitle">
            Gera a receita, a taxa do meio de pagamento e, se houve reembolso, o estorno de cada pedido confirmado.
            Roda em lotes de 50 pedidos pela própria tela; se for interrompida, é só começar de novo: nada é lançado em duplicidade.
        </p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <p>
        <strong><?php echo (int) $pendentes['quantidade']; ?></strong>
        <?php echo (int) $pendentes['quantidade'] === 1 ? 'pedido confirmado está' : 'pedidos confirmados estão'; ?> sem lançamento
        <?php echo !empty($pendentes['desde']) ? 'desde ' . Helpers::e(date('d/m/Y', strtotime($pendentes['desde']))) . ' (data da primeira venda lançada)' : '(nenhuma venda foi lançada ainda)'; ?>.
    </p>

    <form class="form-grid" id="fin-importar"
          data-url="/admin/financeiro/importar-vendas/lote"
          data-modo="<?php echo Helpers::e($modo); ?>">
        <?php echo \App\Core\Csrf::field(); ?>
        <?php if ($modo === 'importar'): ?>
            <label>
                Importar pedidos confirmados a partir de
                <input type="date" name="data_inicio" required value="<?php echo Helpers::e(date('Y') . '-01-01'); ?>">
            </label>
        <?php endif; ?>
        <div class="cta-group full">
            <button type="submit" class="button-link button-link--primary" id="fin-importar-iniciar">
                <?php echo $modo === 'pendentes' ? 'Sincronizar pendentes' : 'Iniciar importação'; ?>
            </button>
            <button type="button" class="button-link button-link--ghost" id="fin-importar-parar" hidden>Parar</button>
            <?php if ($modo === 'importar'): ?>
                <a class="button-link button-link--ghost" href="/admin/financeiro/importar-vendas?modo=pendentes">Só os pendentes</a>
            <?php else: ?>
                <a class="button-link button-link--ghost" href="/admin/financeiro/importar-vendas">Importar desde uma data</a>
            <?php endif; ?>
        </div>
    </form>

    <div id="fin-importar-progresso" hidden>
        <progress id="fin-importar-barra" max="100" value="0" style="width:100%"></progress>
        <p id="fin-importar-status" aria-live="polite"></p>
        <ul id="fin-importar-erros"></ul>
    </div>
</section>
</div>
<script src="/assets/js/financeiro-importar.js?v=20261223"></script>

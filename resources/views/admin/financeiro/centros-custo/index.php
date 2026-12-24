<?php use App\Core\Helpers; ?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Centros de custo</h1>
        <p class="admin-page__subtitle">Áreas da empresa, como Administrativo, Marketing e Pedagógico, para ver onde o dinheiro é gasto.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/centros-custo/criar">Novo centro de custo</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Centro de custo</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($centros)): ?>
                    <tr><td colspan="3">Nenhum centro de custo cadastrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($centros as $c): ?>
                    <tr>
                        <td><a href="/admin/financeiro/lancamentos?centro_custo_id=<?php echo (int) $c['id']; ?>"><?php echo Helpers::e($c['nome']); ?></a></td>
                        <td><?php echo !empty($c['ativo']) ? 'Ativo' : 'Desativado'; ?></td>
                        <td><a class="button-link button-link--ghost" href="/admin/financeiro/centros-custo/editar?id=<?php echo (int) $c['id']; ?>">Editar</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

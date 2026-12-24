<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$porTipo = array('receita' => array(), 'despesa' => array());
foreach ($categorias as $c) {
    $porTipo[$c['tipo']][] = $c;
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Plano de contas</h1>
        <p class="admin-page__subtitle">Categorias de receita e despesa em até dois níveis. Cada uma tem um grupo da DRE e o código da conta contábil do contador, que vai na exportação.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/categorias/criar">Nova categoria</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php foreach (array('receita' => 'Receitas', 'despesa' => 'Despesas') as $tipo => $rotulo): ?>
<section class="status-card">
    <strong><?php echo $rotulo; ?></strong>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Categoria</th><th>Grupo da DRE</th><th>Código contábil</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                <?php foreach ($porTipo[$tipo] as $c): ?>
                    <tr>
                        <td>
                            <?php echo !empty($c['parent_id']) ? '<span aria-hidden="true">&nbsp;&nbsp;— </span>' : '<strong>'; ?>
                            <?php echo Helpers::e($c['nome']); ?>
                            <?php echo empty($c['parent_id']) ? '</strong>' : ''; ?>
                            <?php if (!empty($c['chave_sistema'])): ?><small>(usada pelos lançamentos automáticos)</small><?php endif; ?>
                        </td>
                        <td><?php echo Helpers::e(isset(FG::GRUPOS_DRE[$c['grupo_dre']]) ? FG::GRUPOS_DRE[$c['grupo_dre']] : $c['grupo_dre']); ?></td>
                        <td><?php echo Helpers::e($c['codigo_contabil']); ?></td>
                        <td><?php echo !empty($c['ativa']) ? 'Ativa' : 'Desativada'; ?></td>
                        <td>
                            <div class="split-actions">
                                <a class="button-link button-link--ghost" href="/admin/financeiro/categorias/editar?id=<?php echo (int) $c['id']; ?>">Editar</a>
                                <?php if (empty($c['parent_id'])): ?>
                                    <a class="button-link button-link--ghost" href="/admin/financeiro/categorias/criar?parent_id=<?php echo (int) $c['id']; ?>">Nova subcategoria</a>
                                <?php endif; ?>
                                <?php if (empty($c['chave_sistema'])): ?>
                                    <details>
                                        <summary class="button-link button-link--ghost">Excluir</summary>
                                        <form method="post" action="/admin/financeiro/categorias/excluir" class="admin-form">
                                            <?php echo \App\Core\Csrf::field(); ?>
                                            <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                                            <small>Categoria com lançamentos não é excluída: desative-a.</small>
                                            <label>Justificativa <input type="text" name="justificativa" required></label>
                                            <button type="submit" class="button-link">Confirmar exclusão</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endforeach; ?>
</div>

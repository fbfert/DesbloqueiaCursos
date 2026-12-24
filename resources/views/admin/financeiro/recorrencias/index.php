<?php
use App\Core\Helpers;

$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Despesas e receitas recorrentes</h1>
        <p class="admin-page__subtitle">Contas mensais como aluguel, ferramentas e salários. O sistema gera as contas a pagar ou a receber até dois meses à frente; editar a recorrência atualiza as contas futuras que ainda não foram baixadas.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/recorrencias/criar">Nova recorrência</a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/agenda">Contas a pagar e a receber</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Descrição</th><th>Tipo</th><th>Valor</th><th>Vence no dia</th><th>Período</th><th>Conta</th><th>Categoria</th><th>Favorecido</th><th>Em aberto</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($recorrencias)): ?>
                    <tr><td colspan="11">Nenhuma recorrência cadastrada.</td></tr>
                <?php endif; ?>
                <?php foreach ($recorrencias as $r): ?>
                    <tr>
                        <td><?php echo Helpers::e($r['descricao']); ?></td>
                        <td><?php echo $r['tipo'] === 'despesa' ? 'Despesa' : 'Receita'; ?></td>
                        <td><?php echo $brl($r['valor']); ?></td>
                        <td><?php echo (int) $r['dia_vencimento']; ?></td>
                        <td><?php echo Helpers::e(substr($r['inicio'], 5, 2) . '/' . substr($r['inicio'], 0, 4)); ?> a <?php echo $r['fim'] ? Helpers::e(substr($r['fim'], 5, 2) . '/' . substr($r['fim'], 0, 4)) : 'sem fim'; ?></td>
                        <td><?php echo Helpers::e($r['conta_nome']); ?></td>
                        <td><?php echo Helpers::e($r['categoria_nome']); ?></td>
                        <td><?php echo Helpers::e($r['favorecido_nome']); ?></td>
                        <td><?php echo (int) $r['abertas']; ?></td>
                        <td><?php echo !empty($r['ativa']) ? 'Ativa' : 'Desativada'; ?></td>
                        <td>
                            <div class="split-actions">
                                <a class="button-link button-link--ghost" href="/admin/financeiro/recorrencias/editar?id=<?php echo (int) $r['id']; ?>">Editar</a>
                                <details>
                                    <summary class="button-link button-link--ghost">Excluir</summary>
                                    <form method="post" action="/admin/financeiro/recorrencias/excluir" class="admin-form">
                                        <?php echo \App\Core\Csrf::field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                                        <small>Só é possível excluir se nenhuma conta dela foi baixada; as contas em aberto são canceladas. Para apenas parar de gerar, desative-a.</small>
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

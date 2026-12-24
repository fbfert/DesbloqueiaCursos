<?php
use App\Core\Helpers;
use App\Services\RegraRepasseService;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Regras de repasse</h1>
        <p class="admin-page__subtitle">Percentual de rateio por curso ou por turma. A apuração usa a regra da turma; se não houver, a do curso; sem regra, o teto configurado (<?php echo Helpers::e(RegraRepasseService::pct($teto)); ?>) dividido igualmente entre os professores vinculados. Uma regra vale para as apurações feitas depois de salva.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/regras-repasse/criar">Nova regra</a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/extrato-professor">Extrato do professor</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Curso/evento</th><th scope="col">Turma</th><th scope="col">Divisão</th><th scope="col" style="text-align:right">Percentual total</th><th scope="col">Situação</th><th scope="col">Ações</th></tr></thead>
            <tbody>
                <?php if (empty($regras)): ?>
                    <tr><td colspan="6">Nenhuma regra cadastrada: todos os cursos usam o padrão.</td></tr>
                <?php endif; ?>
                <?php foreach ($regras as $r): ?>
                    <tr>
                        <td><?php echo Helpers::e((string) $r['curso_nome']); ?></td>
                        <td><?php echo $r['turma_id'] ? Helpers::e((string) $r['turma_nome']) : 'Todas as turmas'; ?></td>
                        <td><?php echo $r['modo'] === 'por_professor' ? 'Percentual por professor (' . (int) $r['qtd_participantes'] . ')' : 'Dividir igualmente'; ?></td>
                        <td style="text-align:right"><?php echo Helpers::e(RegraRepasseService::pct($r['percentual_total'])); ?></td>
                        <td><?php echo !empty($r['ativo']) ? 'Ativa' : 'Inativa'; ?></td>
                        <td>
                            <a class="button-link button-link--ghost" href="/admin/financeiro/regras-repasse/editar?id=<?php echo (int) $r['id']; ?>">Editar</a>
                            <details>
                                <summary>Excluir</summary>
                                <form method="post" action="/admin/financeiro/regras-repasse/excluir">
                                    <?php echo $csrfField; ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                                    <label>Justificativa <textarea name="justificativa" rows="2" required minlength="5"></textarea></label>
                                    <button type="submit" class="button-link button-link--ghost">Excluir regra</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

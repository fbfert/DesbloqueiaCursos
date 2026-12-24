<?php
use App\Core\Helpers;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Extrato do professor</h1>
        <p class="admin-page__subtitle">O mesmo extrato que o professor vê em "Meu financeiro": cada repasse aberto por curso e turma, os ajustes descontados e o que ainda será descontado.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="get" action="/admin/financeiro/extrato-professor" class="form-grid">
        <label>Professor
            <select name="usuario_id" required>
                <option value="">Selecione</option>
                <?php foreach ($professores as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $usuarioId === (int) $p['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($p['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="cta-group"><button type="submit" class="button-link button-link--primary">Ver extrato</button></div>
    </form>
</section>

<?php if ($extrato !== null): ?>
    <?php require BASE_PATH . '/resources/views/financeiro/_extrato-professor.php'; ?>
<?php endif; ?>
</div>

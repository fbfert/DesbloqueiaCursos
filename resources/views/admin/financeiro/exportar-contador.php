<?php use App\Core\Helpers; ?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Exportação para o contador</h1>
        <p class="admin-page__subtitle">
            CSV mensal com todos os lançamentos (data de caixa, competência, valor com sinal, conta, categoria com código contábil,
            centro de custo, curso/turma, documento e origem) e o resumo por categoria. Separador ";" e UTF-8, abre direto no Excel.
        </p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="get" action="/admin/financeiro/exportar-contador" class="form-grid">
        <label>Mês <input type="month" name="mes" required value="<?php echo Helpers::e($mes_padrao); ?>"></label>
        <label>
            Considerar
            <select name="por">
                <option value="competencia">Competência (mês a que o valor se refere)</option>
                <option value="caixa">Caixa (mês em que o dinheiro entrou ou saiu)</option>
            </select>
        </label>
        <div class="cta-group full">
            <button type="submit" class="button-link button-link--primary">Baixar CSV</button>
            <a class="button-link button-link--ghost" href="/admin/financeiro/categorias">Conferir códigos contábeis</a>
            <a class="button-link button-link--ghost" href="/admin/financeiro/fechamento">Pacote do mês (ZIP com notas)</a>
        </div>
    </form>
</section>
</div>

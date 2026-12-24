<?php
use App\Core\Helpers;

$r = $regra ?: array();
$v = function ($campo, $padrao = '') use ($old, $r) {
    if (is_array($old) && array_key_exists($campo, $old)) {
        return $old[$campo];
    }

    return array_key_exists($campo, $r) ? $r[$campo] : $padrao;
};
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Regras de conciliação</h1>
        <p class="admin-page__subtitle">Quando a descrição de uma linha do extrato contém o texto da regra (sem diferenciar maiúsculas e acentos), a conciliação sugere a categoria, o centro de custo e o favorecido, e "Lançar pelas regras" cria o lançamento. A primeira regra que casar, pela prioridade, vale.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/conciliacao">Voltar à conciliação</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Prioridade</th><th scope="col">Descrição contém</th><th scope="col">Lança como</th><th scope="col">Centro de custo</th><th scope="col">Favorecido</th><th scope="col">Situação</th><th scope="col"></th></tr></thead>
            <tbody>
                <?php foreach ($regras as $x): ?>
                    <tr>
                        <td><?php echo (int) $x['prioridade']; ?></td>
                        <th scope="row" style="text-align:left">"<?php echo Helpers::e($x['texto']); ?>"</th>
                        <td><?php echo $x['tipo'] === 'despesa' ? 'Despesa' : 'Receita'; ?> · <?php echo Helpers::e((string) $x['categoria_nome']); ?></td>
                        <td><?php echo Helpers::e((string) $x['centro_nome']); ?></td>
                        <td><?php echo Helpers::e((string) $x['favorecido_nome']); ?></td>
                        <td><?php echo (int) $x['ativa'] === 1 ? 'Ativa' : 'Inativa'; ?></td>
                        <td>
                            <?php if (!empty($podeGerenciar)): ?>
                                <a href="/admin/financeiro/conciliacao/regras?id=<?php echo (int) $x['id']; ?>">Editar</a>
                                <details>
                                    <summary>Excluir</summary>
                                    <form method="post" action="/admin/financeiro/conciliacao/regras/excluir">
                                        <?php echo $csrfField; ?><input type="hidden" name="id" value="<?php echo (int) $x['id']; ?>">
                                        <label>Justificativa <input type="text" name="justificativa" required maxlength="255"></label>
                                        <button type="submit" class="button-link button-link--ghost">Excluir regra</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($regras)): ?><tr><td colspan="7">Nenhuma regra cadastrada. Exemplos: "TARIFA" → Tarifas bancárias; "IOF" → Impostos.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if (!empty($podeGerenciar)): ?>
<section class="status-card">
    <h2><?php echo $regra ? 'Editar regra' : 'Nova regra'; ?></h2>
    <form method="post" action="/admin/financeiro/conciliacao/regras" class="form-grid">
        <?php echo $csrfField; ?>
        <?php if ($regra): ?><input type="hidden" name="id" value="<?php echo (int) $regra['id']; ?>"><?php endif; ?>
        <label>Descrição contém <input type="text" name="texto" required minlength="3" maxlength="120" value="<?php echo Helpers::e((string) $v('texto')); ?>" placeholder="Ex.: TARIFA"></label>
        <label>Tipo
            <select name="tipo">
                <option value="despesa" <?php echo $v('tipo', 'despesa') === 'despesa' ? 'selected' : ''; ?>>Despesa (saídas do extrato)</option>
                <option value="receita" <?php echo $v('tipo') === 'receita' ? 'selected' : ''; ?>>Receita (entradas do extrato)</option>
            </select>
        </label>
        <label>Categoria
            <select name="categoria_id" required>
                <option value="">Escolha…</option>
                <?php foreach ($opcoes['categorias'] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $v('categoria_id') === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e(($c['tipo'] === 'despesa' ? 'Despesa: ' : 'Receita: ') . ($c['parent_nome'] ? $c['parent_nome'] . ' › ' : '') . $c['nome']); ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Centro de custo
            <select name="centro_custo_id"><option value="">—</option><?php foreach ($opcoes['centros'] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $v('centro_custo_id') === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option><?php endforeach; ?></select>
        </label>
        <label>Favorecido
            <select name="favorecido_id"><option value="">—</option><?php foreach ($opcoes['favorecidos'] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $v('favorecido_id') === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option><?php endforeach; ?></select>
        </label>
        <label>Prioridade (menor vale primeiro) <input type="number" name="prioridade" min="0" max="9999" value="<?php echo Helpers::e((string) $v('prioridade', 100)); ?>"></label>
        <input type="hidden" name="ativa" value="0">
        <label class="checkbox-inline"><input type="checkbox" name="ativa" value="1" <?php echo (int) $v('ativa', 1) === 1 ? 'checked' : ''; ?>> Ativa</label>
        <div class="cta-group full">
            <button type="submit" class="button-link button-link--primary">Salvar regra</button>
            <?php if ($regra): ?><a class="button-link button-link--ghost" href="/admin/financeiro/conciliacao/regras">Nova regra</a><?php endif; ?>
        </div>
    </form>
</section>
<?php endif; ?>
</div>

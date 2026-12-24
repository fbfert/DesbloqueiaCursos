<?php
use App\Core\Helpers;
use App\Services\ConciliacaoService;

$brl = function ($v) { return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs((float) $v), 2, ',', '.'); };
$dt = function ($d) { return date('d/m/Y', strtotime($d)); };
$f = $filtros;
$voltar = '/admin/financeiro/conciliacao?' . http_build_query(array_filter($f, function ($v) { return $v !== '' && $v !== 0; }));
$categoriasPor = array('despesa' => array(), 'receita' => array());
foreach ($opcoes['categorias'] as $c) {
    $categoriasPor[$c['tipo']][] = $c;
}
$ocultos = function () use ($csrfField, $f, $voltar) {
    return $csrfField
        . '<input type="hidden" name="conta_id" value="' . (int) $f['conta_id'] . '">'
        . '<input type="hidden" name="importacao_id" value="' . (int) $f['importacao_id'] . '">'
        . '<input type="hidden" name="voltar" value="' . Helpers::e($voltar) . '">';
};
$p = $painel;
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Conciliação bancária</h1>
        <p class="admin-page__subtitle">Importe o extrato do banco (OFX ou CSV) e confira cada linha com os lançamentos do sistema: concilie com a sugestão, lance o que falta ou ignore o que não entra no financeiro.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/conciliacao/regras">Regras de classificação</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php if (empty($contas)): ?>
    <section class="status-card"><p>Cadastre uma conta financeira antes de importar extratos.</p></section>
<?php else: ?>

<section class="status-card">
    <form method="get" action="/admin/financeiro/conciliacao" class="form-grid">
        <label>Conta
            <select name="conta_id" onchange="this.form.submit()">
                <?php foreach ($contas as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $c['id'] === (int) $f['conta_id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Extrato importado
            <select name="importacao_id">
                <option value="">Todos (use o mês)</option>
                <?php foreach ($importacoes as $i): ?>
                    <option value="<?php echo (int) $i['id']; ?>" <?php echo (int) $i['id'] === (int) $f['importacao_id'] ? 'selected' : ''; ?>><?php echo Helpers::e(($i['arquivo_nome'] ?: 'extrato') . ' — ' . ($i['data_inicio'] ? $dt($i['data_inicio']) . ' a ' . $dt($i['data_fim']) : '') . ' (' . $i['linhas_novas'] . ' linhas)'); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Mês <input type="month" name="mes" value="<?php echo Helpers::e($f['mes']); ?>"></label>
        <label>Situação
            <select name="status">
                <option value="">Todas</option>
                <?php foreach (ConciliacaoService::STATUS as $k => $rot): ?><option value="<?php echo $k; ?>" <?php echo $f['status'] === $k ? 'selected' : ''; ?>><?php echo $rot; ?></option><?php endforeach; ?>
            </select>
        </label>
        <div class="cta-group full"><button type="submit" class="button-link button-link--ghost">Filtrar</button></div>
    </form>

    <?php if (!empty($podeGerenciar)): ?>
        <details <?php echo empty($importacoes) ? 'open' : ''; ?>>
            <summary><strong>Importar extrato</strong></summary>
            <form method="post" action="/admin/financeiro/conciliacao/importar" enctype="multipart/form-data" class="form-grid">
                <?php echo $csrfField; ?>
                <input type="hidden" name="conta_id" value="<?php echo (int) $f['conta_id']; ?>">
                <label>Arquivo OFX ou CSV (até 5 MB) <input type="file" name="extrato" accept=".ofx,.csv,.txt" required></label>
                <p class="full"><small>CSV: colunas data; descrição; valor (negativo para saída) ou data; descrição; crédito; débito. Reimportar o mesmo extrato não duplica linhas.</small></p>
                <div class="cta-group full"><button type="submit" class="button-link button-link--primary">Importar na conta selecionada</button></div>
            </form>
        </details>
    <?php endif; ?>
</section>

<?php if ($p && $p['resumo']): $r = $p['resumo']; ?>
<section class="status-card">
    <h2>Resumo de <?php echo $dt($r['inicio']); ?> a <?php echo $dt($r['fim']); ?></h2>
    <p>
        <strong><?php echo (int) $p['contagem']['pendente']; ?></strong> pendente(s) ·
        <strong><?php echo (int) $p['contagem']['conciliada']; ?></strong> conciliada(s) ·
        <strong><?php echo (int) $p['contagem']['ignorada']; ?></strong> ignorada(s)
    </p>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col"></th><th scope="col" style="text-align:right">Entradas</th><th scope="col" style="text-align:right">Saídas</th><th scope="col" style="text-align:right">Diferença</th></tr></thead>
            <tbody>
                <tr><th scope="row" style="text-align:left">Extrato</th><td style="text-align:right"><?php echo $brl($r['extrato_entradas']); ?></td><td style="text-align:right"><?php echo $brl($r['extrato_saidas']); ?></td><td style="text-align:right"><?php echo $brl($r['extrato_entradas'] - $r['extrato_saidas']); ?></td></tr>
                <tr><th scope="row" style="text-align:left">Sistema (data de caixa)</th><td style="text-align:right"><?php echo $brl($r['sistema_entradas']); ?></td><td style="text-align:right"><?php echo $brl($r['sistema_saidas']); ?></td><td style="text-align:right"><?php echo $brl($r['sistema_entradas'] - $r['sistema_saidas']); ?></td></tr>
            </tbody>
        </table>
    </div>
    <?php if (!empty($r['sem_extrato'])): ?>
        <details>
            <summary><?php echo count($r['sem_extrato']); ?> lançamento(s) do sistema no período ainda sem linha do extrato</summary>
            <ul>
                <?php foreach ($r['sem_extrato'] as $s): ?>
                    <li><?php echo $dt($s['data_caixa']); ?> — <?php echo Helpers::e(($s['descricao'] ?: $s['categoria_nome']) ?: 'Lançamento #' . $s['id']); ?> — <?php echo $brl(($s['tipo'] === 'receita' || ($s['tipo'] === 'transferencia' && (int) $s['conta_destino_id'] === (int) $f['conta_id'])) ? $s['valor'] : -$s['valor']); ?> <a href="/admin/financeiro/lancamentos/editar?id=<?php echo (int) $s['id']; ?>">abrir</a></li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
    <?php if (!empty($podeGerenciar) && $p['contagem']['pendente'] > 0): ?>
        <div class="cta-group">
            <form method="post" action="/admin/financeiro/conciliacao/acao"><?php echo $ocultos(); ?><input type="hidden" name="acao" value="automatico"><button type="submit" class="button-link button-link--primary">Conciliar automático</button></form>
            <form method="post" action="/admin/financeiro/conciliacao/acao"><?php echo $ocultos(); ?><input type="hidden" name="acao" value="lancar_regras"><button type="submit" class="button-link button-link--ghost">Lançar pelas regras</button></form>
        </div>
        <p><small>"Conciliar automático" só junta linha e lançamento quando há exatamente um lançamento com o mesmo valor e até 3 dias de diferença. "Lançar pelas regras" cria os lançamentos das linhas que têm regra e nenhum lançamento de mesmo valor.</small></p>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="status-card">
    <?php if (!$p || empty($p['linhas'])): ?>
        <p><?php echo empty($importacoes) ? 'Nenhum extrato importado nesta conta.' : 'Nenhuma linha com este filtro.'; ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th scope="col">Data</th><th scope="col">Descrição do extrato</th><th scope="col" style="text-align:right">Valor</th><th scope="col">Situação e ações</th></tr></thead>
                <tbody>
                <?php foreach ($p['linhas'] as $l): $saida = (float) $l['valor'] < 0; $tipo = $saida ? 'despesa' : 'receita'; ?>
                    <tr>
                        <td style="white-space:nowrap"><?php echo $dt($l['data']); ?></td>
                        <td><?php echo Helpers::e((string) $l['descricao']); ?><?php echo $l['documento'] ? ' <small>(doc. ' . Helpers::e($l['documento']) . ')</small>' : ''; ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['valor']); ?></td>
                        <td>
                        <?php if ($l['status'] === 'conciliada'): ?>
                            <strong><span aria-hidden="true">✓</span> Conciliada</strong> com
                            <?php foreach ($l['lancamentos'] as $x): ?><a href="/admin/financeiro/lancamentos/editar?id=<?php echo (int) $x['id']; ?>">#<?php echo (int) $x['id']; ?></a> (<?php echo $brl($x['valor']); ?><?php echo $x['categoria_nome'] ? ', ' . Helpers::e($x['categoria_nome']) : ''; ?>) <?php endforeach; ?>
                        <?php elseif ($l['status'] === 'ignorada'): ?>
                            <strong>Ignorada</strong>: <?php echo Helpers::e((string) $l['motivo_ignorada']); ?>
                        <?php else: ?>
                            <strong>Pendente</strong>
                            <?php if (!empty($l['regra'])): ?><br><small>Regra: "<?php echo Helpers::e($l['regra']['texto']); ?>" → <?php echo Helpers::e($l['regra']['categoria_nome']); ?></small><?php endif; ?>
                            <?php if (!empty($podeGerenciar)): ?>
                                <?php if (!empty($l['candidatos'])): ?>
                                    <form method="post" action="/admin/financeiro/conciliacao/acao">
                                        <?php echo $ocultos(); ?><input type="hidden" name="acao" value="conciliar"><input type="hidden" name="linha_id" value="<?php echo (int) $l['id']; ?>">
                                        <fieldset><legend><small>Sugestões (marque um ou mais que somem <?php echo $brl(abs((float) $l['valor'])); ?>)</small></legend>
                                        <?php foreach ($l['candidatos'] as $i => $c): ?>
                                            <label style="display:block"><input type="checkbox" name="lancamentos[]" value="<?php echo (int) $c['id']; ?>" <?php echo $i === 0 && (int) $c['valor_igual'] === 1 ? 'checked' : ''; ?>>
                                                #<?php echo (int) $c['id']; ?> · <?php echo $dt($c['data_caixa']); ?> · <?php echo $brl($c['valor']); ?> · <?php echo Helpers::e(($c['descricao'] ?: $c['categoria_nome']) ?: ($c['tipo'] === 'transferencia' ? 'Transferência' : '')); ?><?php echo (int) $c['valor_igual'] === 1 ? ' <strong>(mesmo valor)</strong>' : ''; ?></label>
                                        <?php endforeach; ?>
                                        <button type="submit" class="button-link button-link--primary">Conciliar</button>
                                        </fieldset>
                                    </form>
                                <?php endif; ?>
                                <details>
                                    <summary>Lançar <?php echo $tipo === 'despesa' ? 'despesa' : 'receita'; ?> a partir da linha</summary>
                                    <form method="post" action="/admin/financeiro/conciliacao/acao" class="form-grid">
                                        <?php echo $ocultos(); ?><input type="hidden" name="acao" value="lancar"><input type="hidden" name="linha_id" value="<?php echo (int) $l['id']; ?>">
                                        <label>Categoria
                                            <select name="categoria_id" required>
                                                <option value="">Escolha…</option>
                                                <?php foreach ($categoriasPor[$tipo] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo !empty($l['regra']) && (int) $l['regra']['categoria_id'] === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e(($c['parent_nome'] ? $c['parent_nome'] . ' › ' : '') . $c['nome']); ?></option><?php endforeach; ?>
                                            </select>
                                        </label>
                                        <label>Centro de custo
                                            <select name="centro_custo_id"><option value="">—</option><?php foreach ($opcoes['centros'] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo !empty($l['regra']) && (int) $l['regra']['centro_custo_id'] === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option><?php endforeach; ?></select>
                                        </label>
                                        <label>Favorecido
                                            <select name="favorecido_id"><option value="">—</option><?php foreach ($opcoes['favorecidos'] as $c): ?><option value="<?php echo (int) $c['id']; ?>" <?php echo !empty($l['regra']) && (int) $l['regra']['favorecido_id'] === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option><?php endforeach; ?></select>
                                        </label>
                                        <label>Descrição <input type="text" name="descricao" maxlength="255" value="<?php echo Helpers::e((string) $l['descricao']); ?>"></label>
                                        <div class="cta-group full"><button type="submit" class="button-link button-link--primary">Lançar e conciliar</button></div>
                                    </form>
                                </details>
                                <details>
                                    <summary>Ignorar</summary>
                                    <form method="post" action="/admin/financeiro/conciliacao/acao">
                                        <?php echo $ocultos(); ?><input type="hidden" name="acao" value="ignorar"><input type="hidden" name="linha_id" value="<?php echo (int) $l['id']; ?>">
                                        <label>Motivo <input type="text" name="motivo" required minlength="3" maxlength="255" placeholder="Ex.: aplicação automática"></label>
                                        <button type="submit" class="button-link button-link--ghost">Ignorar linha</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($l['status'] !== 'pendente' && !empty($podeGerenciar)): ?>
                            <form method="post" action="/admin/financeiro/conciliacao/acao" style="display:inline">
                                <?php echo $ocultos(); ?><input type="hidden" name="acao" value="desfazer"><input type="hidden" name="linha_id" value="<?php echo (int) $l['id']; ?>">
                                <button type="submit" class="button-link button-link--ghost">Desfazer</button>
                            </form>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
</div>

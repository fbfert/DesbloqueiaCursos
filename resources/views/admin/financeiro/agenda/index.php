<?php
use App\Core\Helpers;
use App\Services\ContasPagarReceberService as CP;

$f = $filtros;
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$pagar = $f['tipo'] === 'despesa';
$url = function (array $troca) use ($f) {
    $q = array_merge(array('tipo' => $f['tipo'], 'situacao' => $f['situacao']), $troca);

    return '/admin/financeiro/agenda?' . http_build_query($q);
};
$hoje = new DateTimeImmutable(date('Y-m-d'));
$voltar = $url(array());
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Contas a pagar e a receber</h1>
        <p class="admin-page__subtitle">Contas previstas ainda não entram no saldo nem no resultado: elas só passam a contar quando são baixadas.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/lancamentos/criar?tipo=<?php echo $pagar ? 'despesa' : 'receita'; ?>&amp;situacao=previsto"><?php echo $pagar ? 'Nova conta a pagar' : 'Nova conta a receber'; ?></a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/recorrencias">Recorrentes</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<nav class="cta-group" aria-label="A pagar ou a receber">
    <a class="button-link <?php echo $pagar ? 'button-link--primary' : 'button-link--ghost'; ?>" href="/admin/financeiro/agenda?tipo=despesa&amp;situacao=<?php echo Helpers::e($f['situacao']); ?>" <?php echo $pagar ? 'aria-current="page"' : ''; ?>>A pagar</a>
    <a class="button-link <?php echo !$pagar ? 'button-link--primary' : 'button-link--ghost'; ?>" href="/admin/financeiro/agenda?tipo=receita&amp;situacao=<?php echo Helpers::e($f['situacao']); ?>" <?php echo !$pagar ? 'aria-current="page"' : ''; ?>>A receber</a>
</nav>

<section class="quick-actions quick-actions--dashboard">
    <a class="card-link admin-shortcut" href="<?php echo Helpers::e($url(array('situacao' => 'vencidas'))); ?>">
        <span>Vencidas: <?php echo (int) $resumo['vencidas']['quantidade']; ?></span>
        <small><?php echo $brl($resumo['vencidas']['total']); ?> em aberto</small>
    </a>
    <a class="card-link admin-shortcut" href="<?php echo Helpers::e($url(array('situacao' => 'semana'))); ?>">
        <span>Vencem em 7 dias: <?php echo (int) $resumo['semana']['quantidade']; ?></span>
        <small><?php echo $brl($resumo['semana']['total']); ?></small>
    </a>
    <a class="card-link admin-shortcut" href="<?php echo Helpers::e($url(array('situacao' => 'abertas'))); ?>">
        <span>Em aberto: <?php echo (int) $resumo['abertas']['quantidade']; ?></span>
        <small><?php echo $brl($resumo['abertas']['total']); ?> no total</small>
    </a>
</section>

<section class="status-card">
    <form method="get" action="/admin/financeiro/agenda" class="form-grid">
        <input type="hidden" name="tipo" value="<?php echo Helpers::e($f['tipo']); ?>">
        <label>
            Situação
            <select name="situacao">
                <?php foreach (CP::SITUACOES as $v => $r): ?>
                    <option value="<?php echo $v; ?>" <?php echo $f['situacao'] === $v ? 'selected' : ''; ?>><?php echo Helpers::e($r); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Vencimento de <input type="date" name="data_inicio" value="<?php echo Helpers::e($f['data_inicio']); ?>"></label>
        <label>até <input type="date" name="data_fim" value="<?php echo Helpers::e($f['data_fim']); ?>"></label>
        <label>
            Favorecido
            <select name="favorecido_id">
                <option value="0">Todos</option>
                <?php foreach ($favorecidos as $fv): ?>
                    <option value="<?php echo (int) $fv['id']; ?>" <?php echo (int) $f['favorecido_id'] === (int) $fv['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($fv['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Buscar na descrição ou documento <input type="search" name="busca" value="<?php echo Helpers::e($f['busca']); ?>"></label>
        <div class="cta-group">
            <button type="submit" class="button-link button-link--primary">Filtrar</button>
            <a class="button-link button-link--ghost" href="/admin/financeiro/agenda?tipo=<?php echo Helpers::e($f['tipo']); ?>">Limpar</a>
        </div>
    </form>
</section>

<section class="status-card">
    <strong>
        <?php echo Helpers::e(CP::SITUACOES[$f['situacao']]); ?>:
        <?php echo (int) $totais['quantidade']; ?> <?php echo (int) $totais['quantidade'] === 1 ? 'conta' : 'contas'; ?>,
        <?php echo in_array($f['situacao'], array('quitadas', 'canceladas'), true) ? $brl($totais['total_original']) . ' no valor original' : $brl($totais['total']) . ' em aberto'; ?>
    </strong>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Vencimento</th><th>Descrição</th><th>Favorecido</th><th>Categoria</th><th>Conta</th><th>Em aberto</th><th>Valor original</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($itens)): ?>
                    <tr><td colspan="8">Nenhuma conta nesta situação.</td></tr>
                <?php endif; ?>
                <?php foreach ($itens as $l): ?>
                    <?php
                    $venc = new DateTimeImmutable($l['data_caixa']);
                    $atraso = $l['status'] === 'previsto' && $venc < $hoje ? (int) $hoje->diff($venc)->days : 0;
                    $parcial = $l['valor_original'] !== null && (float) $l['valor'] < (float) $l['valor_original'] && $l['status'] === 'previsto';
                    ?>
                    <tr>
                        <td>
                            <?php echo Helpers::e($venc->format('d/m/Y')); ?>
                            <?php if ($atraso > 0): ?><br><strong>Vencida há <?php echo $atraso; ?> <?php echo $atraso === 1 ? 'dia' : 'dias'; ?></strong><?php endif; ?>
                        </td>
                        <td>
                            <?php echo Helpers::e($l['descricao']); ?>
                            <?php if (!empty($l['numero_documento'])): ?><br><small>Doc. <?php echo Helpers::e($l['numero_documento']); ?></small><?php endif; ?>
                            <?php if (!empty($l['recorrencia_id'])): ?><br><small>Recorrente</small><?php endif; ?>
                            <?php if ($parcial): ?><br><small>Pago em parte</small><?php endif; ?>
                            <?php if (!empty($l['anexo_caminho'])): ?><br><a href="/admin/financeiro/lancamentos/anexo?id=<?php echo (int) $l['id']; ?>" target="_blank" rel="noopener">Anexo</a><?php endif; ?>
                        </td>
                        <td>
                            <?php echo Helpers::e($l['favorecido_nome']); ?>
                            <?php if ($pagar && !empty($l['favorecido_chave_pix'])): ?><br><small>PIX: <?php echo Helpers::e($l['favorecido_chave_pix']); ?></small><?php endif; ?>
                        </td>
                        <td><?php echo Helpers::e($l['categoria_nome']); ?></td>
                        <td><?php echo Helpers::e($l['conta_nome']); ?></td>
                        <td><?php echo $l['status'] === 'previsto' ? $brl($l['valor']) : '—'; ?></td>
                        <td><?php echo $brl($l['valor_original'] !== null ? $l['valor_original'] : $l['valor']); ?></td>
                        <td>
                            <div class="split-actions">
                                <?php if ($l['status'] === 'previsto'): ?>
                                    <a class="button-link button-link--primary" href="/admin/financeiro/agenda/baixar?id=<?php echo (int) $l['id']; ?>"><?php echo $pagar ? 'Pagar' : 'Receber'; ?></a>
                                    <a class="button-link button-link--ghost" href="/admin/financeiro/lancamentos/editar?id=<?php echo (int) $l['id']; ?>">Editar</a>
                                    <details>
                                        <summary class="button-link button-link--ghost">Cancelar</summary>
                                        <form method="post" action="/admin/financeiro/agenda/cancelar" class="admin-form">
                                            <?php echo \App\Core\Csrf::field(); ?>
                                            <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                                            <input type="hidden" name="voltar" value="<?php echo Helpers::e($voltar); ?>">
                                            <small>Cancela o valor em aberto (<?php echo $brl($l['valor']); ?>). Baixas já feitas continuam.</small>
                                            <label>Justificativa <input type="text" name="justificativa" required></label>
                                            <button type="submit" class="button-link">Confirmar cancelamento</button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <a class="button-link button-link--ghost" href="/admin/financeiro/agenda/baixar?id=<?php echo (int) $l['id']; ?>">Ver baixas</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

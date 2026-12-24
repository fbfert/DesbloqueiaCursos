<?php
use App\Core\Helpers;
use App\Services\RelatorioFinanceiroService as RF;

$brl = function ($v) { return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs((float) $v), 2, ',', '.'); };
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Fechamento de período</h1>
        <p class="admin-page__subtitle">Depois que o contador recebe um mês, feche-o: os lançamentos realizados com competência ou data de caixa nesse mês não podem mais ser criados, editados ou excluídos, nem pelo sistema. Para corrigir, faça um lançamento de ajuste num mês aberto. Pagamentos de contas e de repasses de um mês fechado entram no mês do pagamento. As contas previstas continuam editáveis.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/exportar-contador">Exportar CSV</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php if (empty($zipDisponivel)): ?>
    <section class="status-card"><p><strong>Atenção:</strong> o servidor não tem a extensão zip do PHP, então o pacote do mês não pode ser montado. Use a exportação em CSV.</p></section>
<?php endif; ?>

<section class="status-card">
    <h2>Últimos 12 meses</h2>
    <p>O pacote do contador é um ZIP com os lançamentos por competência e por caixa, a DRE do mês e as notas e comprovantes anexados, com um índice que liga cada arquivo ao lançamento.</p>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Mês</th><th scope="col">Situação</th><th scope="col" style="text-align:right">Lançamentos</th><th scope="col" style="text-align:right">Resultado</th><th scope="col" style="text-align:right">Anexos</th><th scope="col">Ações</th></tr></thead>
            <tbody>
                <?php foreach ($meses as $m): $rotulo = RF::rotuloMes($m['competencia']); ?>
                    <tr>
                        <th scope="row" style="text-align:left"><?php echo Helpers::e($rotulo); ?></th>
                        <td>
                            <?php if ($m['fechado']): ?>
                                <strong><span aria-hidden="true">🔒</span> Fechado</strong>
                                <br><small>em <?php echo Helpers::e(date('d/m/Y H:i', strtotime($m['fechado_em']))); ?><?php echo $m['fechado_por'] ? ' por ' . Helpers::e($m['fechado_por']) : ''; ?></small>
                                <?php if ($m['observacao']): ?><br><small><?php echo Helpers::e($m['observacao']); ?></small><?php endif; ?>
                            <?php else: ?>
                                Aberto
                                <?php if ($m['sem_lancamento'] > 0): ?><br><small><span aria-hidden="true">⚠</span> <?php echo (int) $m['sem_lancamento']; ?> <?php echo (int) $m['sem_lancamento'] === 1 ? 'pedido confirmado sem lançamento' : 'pedidos confirmados sem lançamento'; ?> — sincronize antes de fechar</small><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right"><?php echo (int) $m['quantidade']; ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($m['resultado']); ?></td>
                        <td style="text-align:right"><?php echo (int) $m['anexos']; ?></td>
                        <td>
                            <?php if (!empty($zipDisponivel)): ?>
                                <a class="button-link button-link--ghost" href="/admin/financeiro/fechamento/pacote?competencia=<?php echo Helpers::e($m['competencia']); ?>">Baixar pacote</a>
                            <?php endif; ?>
                            <?php if (!empty($podeGerenciar)): ?>
                                <?php if ($m['fechado']): ?>
                                    <details>
                                        <summary>Reabrir</summary>
                                        <form method="post" action="/admin/financeiro/fechamento/reabrir">
                                            <?php echo $csrfField; ?>
                                            <input type="hidden" name="competencia" value="<?php echo Helpers::e($m['competencia']); ?>">
                                            <label>Justificativa <input type="text" name="justificativa" required minlength="5" maxlength="255"></label>
                                            <button type="submit" class="button-link button-link--ghost">Reabrir <?php echo Helpers::e($rotulo); ?></button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <details>
                                        <summary>Fechar</summary>
                                        <form method="post" action="/admin/financeiro/fechamento/fechar">
                                            <?php echo $csrfField; ?>
                                            <input type="hidden" name="competencia" value="<?php echo Helpers::e($m['competencia']); ?>">
                                            <label>Observação (opcional) <input type="text" name="observacao" maxlength="255" placeholder="Ex.: enviado ao contador em 05/01"></label>
                                            <button type="submit" class="button-link button-link--primary">Fechar <?php echo Helpers::e($rotulo); ?></button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

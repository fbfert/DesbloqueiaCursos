<?php
use App\Core\Helpers;
use App\Services\OrcamentoService;
use App\Services\RelatorioFinanceiroService as RF;

$a = $acompanhamento;
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$pct = function ($v) { return number_format((float) $v, 1, ',', '.') . '%'; };
$rotulo = RF::rotuloMes($a['competencia']);
$grupos = array('despesa' => 'Despesas (limite de gasto)', 'receita' => 'Receitas (meta)');
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Orçamento — <?php echo Helpers::e($rotulo); ?></h1>
        <p class="admin-page__subtitle">Orçado x realizado por categoria, pela competência. O realizado de uma categoria inclui as subcategorias. "Previsto" são as contas a pagar e a receber ainda em aberto na competência. Despesas ficam em "Atenção" a partir de 80% e "Estourado" acima de 100%.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/orcamento?competencia=<?php echo Helpers::e($a['anterior']); ?>">← <?php echo Helpers::e(RF::rotuloMes($a['anterior'])); ?></a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/orcamento?competencia=<?php echo Helpers::e($a['seguinte']); ?>"><?php echo Helpers::e(RF::rotuloMes($a['seguinte'])); ?> →</a>
        <?php if (!empty($podeGerenciar)): ?>
            <a class="button-link button-link--primary" href="/admin/financeiro/orcamento/editar?ano=<?php echo Helpers::e(substr($a['competencia'], 0, 4)); ?>">Editar orçamento de <?php echo Helpers::e(substr($a['competencia'], 0, 4)); ?></a>
        <?php endif; ?>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php if (empty($a['linhas'])): ?>
    <section class="status-card">
        <p>Nenhuma categoria tem orçamento em <?php echo Helpers::e($rotulo); ?>.<?php echo !empty($podeGerenciar) ? ' Use "Editar orçamento" para definir os valores do ano.' : ''; ?></p>
    </section>
<?php endif; ?>

<?php foreach ($grupos as $tipo => $titulo): ?>
    <?php $linhas = array_values(array_filter($a['linhas'], function ($l) use ($tipo) { return $l['tipo'] === $tipo; })); ?>
    <?php if (empty($linhas)) { continue; } ?>
    <section class="status-card">
        <h2><?php echo Helpers::e($titulo); ?></h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th scope="col">Categoria</th><th scope="col" style="text-align:right">Orçado</th><th scope="col" style="text-align:right">Realizado</th><th scope="col" style="text-align:right">Previsto em aberto</th><th scope="col">Usado</th><th scope="col">Situação</th></tr></thead>
                <tbody>
                    <?php foreach ($linhas as $l): $s = OrcamentoService::SITUACOES[$l['situacao']]; ?>
                        <tr>
                            <th scope="row" style="text-align:left"><a href="/admin/financeiro/lancamentos?periodo_por=competencia&amp;competencia_inicio=<?php echo Helpers::e($a['competencia']); ?>&amp;competencia_fim=<?php echo Helpers::e($a['competencia']); ?>&amp;categoria_id=<?php echo (int) $l['id']; ?>"><?php echo Helpers::e($l['nome']); ?></a></th>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['orcado']); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['realizado']); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['previsto']); ?></td>
                            <td style="white-space:nowrap">
                                <?php if ($tipo === 'despesa'): ?>
                                    <meter min="0" max="120" low="80" high="100" optimum="0" value="<?php echo min(120, (float) $l['percentual']); ?>" aria-hidden="true"></meter>
                                <?php else: ?>
                                    <meter min="0" max="100" low="50" high="99.9" optimum="100" value="<?php echo min(100, (float) $l['percentual']); ?>" aria-hidden="true"></meter>
                                <?php endif; ?>
                                <?php echo $pct($l['percentual']); ?>
                            </td>
                            <td>
                                <strong><span aria-hidden="true"><?php echo $s[1]; ?></span> <?php echo Helpers::e($s[0]); ?></strong>
                                <?php if (!empty($l['pode_estourar'])): ?><br><small>Pode estourar: com o previsto chega a <?php echo $brl($l['comprometido']); ?></small><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php $t = $a['totais'][$tipo]; ?>
                    <tr style="font-weight:700;border-top:2px solid currentColor">
                        <th scope="row" style="text-align:left">Total</th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['orcado']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['realizado']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['previsto']); ?></td>
                        <td><?php echo $t['orcado'] > 0 ? $pct($t['realizado'] / $t['orcado'] * 100) : '—'; ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>
</div>

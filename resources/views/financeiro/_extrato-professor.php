<?php
/**
 * Extrato de repasses de um professor (openspec/changes/financeiro-repasses-v2, D4).
 * Usado na área do professor e no admin. Espera $extrato (AjusteRepasseService::extratoProfessor).
 * Não mostra dados de aluno.
 */
use App\Services\AjusteRepasseService;

$ex = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$brl = function ($v) {
    $v = round((float) $v, 2);

    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$pct = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . '%'; };
$data = function ($v) { return $v ? date('d/m/Y', strtotime($v)) : ''; };
$statusRepasse = AjusteRepasseService::STATUS_REPASSE;
$motivo = function ($a) {
    return $a['motivo'] === 'manual'
        ? 'Ajuste manual: ' . (string) $a['descricao']
        : 'Reembolso do pedido ' . ($a['pedido_codigo'] ?: '#' . $a['pedido_id']) . ($a['competencia_origem'] ? ' (venda de ' . $a['competencia_origem'] . ')' : '');
};
?>
<section class="status-card">
    <strong>A descontar nos próximos repasses: <?php echo $brl($extrato['total_pendente']); ?></strong>
    <?php if (!empty($extrato['pendentes'])): ?>
        <ul>
            <?php foreach ($extrato['pendentes'] as $a): ?>
                <li><?php echo $ex($motivo($a)); ?>: <?php echo $brl($a['valor']); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Nenhum ajuste pendente.</p>
    <?php endif; ?>
    <p><small>Quando uma venda já repassada é reembolsada ao aluno, a sua parte líquida dela é descontada no próximo repasse, sem deixar o valor negativo.</small></p>
</section>

<?php if (empty($extrato['repasses'])): ?>
    <section class="status-card"><p>Nenhum repasse encontrado.</p></section>
<?php endif; ?>

<?php foreach ($extrato['repasses'] as $r): ?>
    <section class="status-card">
        <strong>Competência <?php echo $ex($r['competencia']); ?> — <?php echo $ex(isset($statusRepasse[$r['status']]) ? $statusRepasse[$r['status']] : $r['status']); ?></strong>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th scope="col">Curso/evento</th><th scope="col">Turma</th><th scope="col" style="text-align:right">Base do curso</th><th scope="col" style="text-align:right">Seu percentual</th><th scope="col" style="text-align:right">Bruto</th><th scope="col" style="text-align:right">Retido</th><th scope="col" style="text-align:right">Líquido</th></tr></thead>
                <tbody>
                    <?php foreach ($r['participacoes'] as $p): ?>
                        <tr>
                            <td><?php echo $ex($p['curso_nome']); ?></td>
                            <td><?php echo $ex($p['turma_nome'] ?: '—'); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($p['base_rateio']); ?></td>
                            <td style="text-align:right"><?php echo $ex($pct($p['percentual'])); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($p['valor_rateado']); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$p['valor_retenido']); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($p['valor_liquido']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($r['ajustes'] as $a): ?>
                        <tr>
                            <td colspan="6"><?php echo $ex($motivo($a)); ?></td>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$a['valor_descontado']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight:700;border-top:2px solid currentColor">
                        <th scope="row" colspan="6" style="text-align:left">A receber neste repasse</th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($r['valor_liquido']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php if (!empty($r['pagamentos'])): ?>
            <p>
                <?php foreach ($r['pagamentos'] as $pg): ?>
                    Pago em <?php echo $ex($data($pg['data_pagamento'])); ?>: <?php echo $brl($pg['valor']); ?><?php echo $pg['metodo'] ? ' (' . $ex(strtoupper((string) $pg['metodo'])) . ')' : ''; ?>.
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

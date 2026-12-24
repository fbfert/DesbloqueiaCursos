<?php
use App\Core\Helpers;
use App\Services\RelatorioFinanceiroService as RF;
use App\Services\RetencaoService;

$r = $relatorio;
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$rotulo = RF::rotuloMes($r['competencia']);
$anterior = date('Y-m', strtotime($r['competencia'] . '-01 -1 month'));
$seguinte = date('Y-m', strtotime($r['competencia'] . '-01 +1 month'));
$t = $r['totais'];
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Retenções e RPA — <?php echo Helpers::e($rotulo); ?></h1>
        <p class="admin-page__subtitle">INSS, cota patronal, IRRF e ISS estimados dos repasses do mês, por professor (o IRRF incide sobre o total do mês). <?php echo Helpers::e(RetencaoService::AVISO); ?></p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/retencoes?competencia=<?php echo Helpers::e($anterior); ?>">← <?php echo Helpers::e(RF::rotuloMes($anterior)); ?></a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/retencoes?competencia=<?php echo Helpers::e($seguinte); ?>"><?php echo Helpers::e(RF::rotuloMes($seguinte)); ?> →</a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/retencoes?competencia=<?php echo Helpers::e($r['competencia']); ?>&amp;formato=csv">Baixar CSV</a>
        <a class="button-link button-link--ghost" href="/admin/financeiro/retencoes/tabelas">Tabelas de retenção</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php if (!$r['tabela']): ?>
    <section class="status-card"><p><strong>Atenção:</strong> não há tabela de retenção vigente para <?php echo Helpers::e($rotulo); ?>. <a href="/admin/financeiro/retencoes/tabelas">Cadastre a tabela</a>.</p></section>
<?php endif; ?>
<?php if ($r['sem_perfil'] > 0): ?>
    <section class="status-card"><p><span aria-hidden="true">⚠</span> <?php echo (int) $r['sem_perfil']; ?> <?php echo (int) $r['sem_perfil'] === 1 ? 'professor com repasse no mês está' : 'professores com repasse no mês estão'; ?> sem perfil fiscal, então não há cálculo. <a href="/admin/professores-fiscais">Cadastrar perfis fiscais</a>.</p></section>
<?php endif; ?>

<section class="status-card">
    <?php if (empty($r['linhas'])): ?>
        <p>Nenhum repasse apurado em <?php echo Helpers::e($rotulo); ?>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Professor</th>
                        <th scope="col" style="text-align:right">Bruto</th>
                        <th scope="col" style="text-align:right">INSS</th>
                        <th scope="col" style="text-align:right">IRRF</th>
                        <th scope="col" style="text-align:right">ISS</th>
                        <th scope="col" style="text-align:right">Líquido estimado</th>
                        <th scope="col" style="text-align:right">Cota patronal</th>
                        <th scope="col" style="text-align:right">Líquido pago</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($r['linhas'] as $l): $c = $l['calculo']; ?>
                        <tr>
                            <th scope="row" style="text-align:left">
                                <?php echo Helpers::e($l['nome']); ?>
                                <small>(<?php echo $l['tipo_pessoa'] === 'pj' ? 'PJ' : ($l['tipo_pessoa'] === 'pf' ? 'PF' : 'sem perfil'); ?>)</small>
                                <?php if ($c['aplicavel']): ?>
                                    <details><summary>Como foi calculado</summary><ol><?php foreach ($c['passos'] as $p): ?><li><?php echo Helpers::e($p); ?></li><?php endforeach; ?></ol></details>
                                <?php else: ?>
                                    <br><small><?php echo Helpers::e($c['motivo']); ?></small>
                                <?php endif; ?>
                            </th>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['bruto']); ?></td>
                            <?php if ($c['aplicavel']): ?>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['inss']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['irrf']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['iss']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['liquido']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($c['inss_patronal']); ?></td>
                            <?php else: ?>
                                <td colspan="5" style="text-align:center">—</td>
                            <?php endif; ?>
                            <td style="text-align:right;white-space:nowrap"><?php echo $brl($l['liquido_pago']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight:700;border-top:2px solid currentColor">
                        <th scope="row" style="text-align:left">Total</th>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['bruto']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['inss']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['irrf']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['iss']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['liquido']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['inss_patronal']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($t['liquido_pago']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php if (!empty($podeGerenciar)): ?>
            <form method="post" action="/admin/financeiro/retencoes/regerar" class="cta-group">
                <?php echo $csrfField; ?>
                <input type="hidden" name="competencia" value="<?php echo Helpers::e($r['competencia']); ?>">
                <button type="submit" class="button-link button-link--ghost">Regerar espelhos de RPA de <?php echo Helpers::e($rotulo); ?></button>
                <small>Use depois de mudar a tabela de retenção ou o perfil fiscal de um professor.</small>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
</div>

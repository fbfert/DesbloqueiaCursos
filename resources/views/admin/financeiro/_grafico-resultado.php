<?php
/**
 * Colunas agrupadas: receitas x despesas realizadas por competência (openspec/changes/financeiro-relatorios, D5).
 * Espera $serie (RelatorioFinanceiroService::serieResultado). SVG do servidor, uma só escala, legenda,
 * <title> por barra e tabela com os mesmos números.
 */
use App\Core\Helpers;

$serie = isset($serie) && is_array($serie) ? $serie : array();
if (empty($serie)) {
    return;
}
$brl = function ($v) {
    $v = round((float) $v, 2);

    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$curto = function ($v) {
    if ($v >= 1000000) {
        return number_format($v / 1000000, 1, ',', '.') . ' mi';
    }
    if ($v >= 1000) {
        return number_format($v / 1000, $v >= 10000 ? 0 : 1, ',', '.') . ' mil';
    }

    return number_format($v, 0, ',', '.');
};

$maximo = 0.0;
foreach ($serie as $s) {
    $maximo = max($maximo, $s['receitas'], $s['despesas']);
}
// Escala "redonda": 1, 2, 2,5 ou 5 × 10^n, em 4 divisões.
$passo = 1.0;
if ($maximo > 0) {
    $bruto = $maximo / 4;
    $base = pow(10, floor(log10($bruto)));
    foreach (array(1, 2, 2.5, 5, 10) as $f) {
        if ($f * $base >= $bruto) {
            $passo = $f * $base;
            break;
        }
    }
}
$topo = $passo * 4;

$largura = 640;
$altura = 220;
$esq = 64;
$dir = 8;
$cima = 12;
$baixo = 28;
$plotW = $largura - $esq - $dir;
$plotH = $altura - $cima - $baixo;
$banda = $plotW / count($serie);
$barra = min(24, ($banda - 16) / 2);
$folga = 2;
$y = function ($v) use ($cima, $plotH, $topo) { return $cima + $plotH - ($topo > 0 ? $v / $topo * $plotH : 0); };
$coluna = function ($x, $v) use ($y, $barra, $cima, $plotH) {
    $base = $cima + $plotH;
    $h = $base - $y($v);
    if ($h <= 0) {
        return '';
    }
    $r = min(4, $h, $barra / 2);
    $x2 = $x + $barra;
    $t = $base - $h;

    return sprintf('M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ',
        $x, $base, $t + $r, $x, $t, $x + $r, $t, $x2 - $r, $x2, $t, $x2, $t + $r, $base);
};

$cores = array('receitas' => '#257de0', 'despesas' => '#f47230');
$nomes = array('receitas' => 'Receitas', 'despesas' => 'Despesas');
$totRec = array_sum(array_column($serie, 'receitas'));
$totDesp = array_sum(array_column($serie, 'despesas'));
$resumo = 'Receitas e despesas realizadas de ' . $serie[0]['rotulo'] . ' a ' . $serie[count($serie) - 1]['rotulo']
    . ': receitas somam ' . $brl($totRec) . ' e despesas ' . $brl($totDesp) . '. Números na tabela abaixo.';
?>
<section class="admin-section fin-grafico">
    <div class="admin-section__header">
        <h2 class="admin-section__title">Receitas x despesas nos últimos 6 meses</h2>
        <a class="button-link button-link--ghost" href="/admin/financeiro/relatorios/dre">Ver DRE</a>
    </div>
    <div class="status-card">
        <ul class="fin-grafico__legenda" aria-hidden="true">
            <?php foreach ($nomes as $k => $nome): ?>
                <li><span class="fin-grafico__marca" style="background:<?php echo $cores[$k]; ?>"></span><?php echo $nome; ?></li>
            <?php endforeach; ?>
        </ul>
        <svg class="fin-grafico__svg" viewBox="0 0 <?php echo $largura; ?> <?php echo $altura; ?>" role="img" aria-label="<?php echo Helpers::e($resumo); ?>">
            <?php for ($i = 0; $i <= 4; $i++): $yy = $y($passo * $i); ?>
                <line x1="<?php echo $esq; ?>" x2="<?php echo $largura - $dir; ?>" y1="<?php echo round($yy, 1); ?>" y2="<?php echo round($yy, 1); ?>" class="<?php echo $i === 0 ? 'fin-grafico__base' : 'fin-grafico__grade'; ?>"/>
                <text x="<?php echo $esq - 8; ?>" y="<?php echo round($yy + 4, 1); ?>" text-anchor="end" class="fin-grafico__eixo"><?php echo $curto($passo * $i); ?></text>
            <?php endfor; ?>
            <?php foreach ($serie as $i => $s):
                $centro = $esq + $banda * $i + $banda / 2;
                $x1 = $centro - $barra - $folga / 2;
                $x2 = $centro + $folga / 2; ?>
                <g class="fin-grafico__grupo">
                    <?php foreach (array('receitas' => $x1, 'despesas' => $x2) as $k => $x): ?>
                        <g class="fin-grafico__alvo">
                            <title><?php echo Helpers::e($nomes[$k] . ' — ' . $s['rotulo'] . ': ' . $brl($s[$k])); ?></title>
                            <rect x="<?php echo round($x - $folga / 2, 1); ?>" y="<?php echo $cima; ?>" width="<?php echo round($barra + $folga, 1); ?>" height="<?php echo $plotH; ?>" fill="transparent"/>
                            <path d="<?php echo $coluna($x, $s[$k]); ?>" fill="<?php echo $cores[$k]; ?>"/>
                        </g>
                    <?php endforeach; ?>
                    <text x="<?php echo round($centro, 1); ?>" y="<?php echo $altura - 8; ?>" text-anchor="middle" class="fin-grafico__eixo"><?php echo Helpers::e($s['rotulo']); ?></text>
                </g>
            <?php endforeach; ?>
        </svg>
        <details open>
            <summary>Tabela com os números do gráfico</summary>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">Competência</th><th scope="col" style="text-align:right">Receitas</th><th scope="col" style="text-align:right">Despesas</th><th scope="col" style="text-align:right">Resultado</th></tr></thead>
                    <tbody>
                        <?php foreach ($serie as $s): ?>
                            <tr>
                                <th scope="row" style="text-align:left"><?php echo Helpers::e($s['rotulo']); ?></th>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl($s['receitas']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><?php echo $brl(-$s['despesas']); ?></td>
                                <td style="text-align:right;white-space:nowrap"><strong><?php echo $brl($s['resultado']); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
    <style>
        .fin-grafico__legenda { display:flex; gap:1rem; list-style:none; margin:0 0 .5rem; padding:0; font-size:.875rem; }
        .fin-grafico__legenda li { display:flex; align-items:center; gap:.4rem; }
        .fin-grafico__marca { display:inline-block; width:12px; height:12px; border-radius:3px; }
        .fin-grafico__svg { display:block; width:100%; max-width:760px; height:auto; overflow:visible; }
        .fin-grafico__grade { stroke:#e5e5e5; stroke-width:1; }
        .fin-grafico__base { stroke:#999999; stroke-width:1; }
        .fin-grafico__eixo { fill:#666666; font-size:11px; }
        .fin-grafico__alvo path { transition:opacity .12s; }
        .fin-grafico__grupo:hover .fin-grafico__alvo path { opacity:.45; }
        .fin-grafico__grupo:hover .fin-grafico__alvo:hover path { opacity:1; }
        @media print { .fin-grafico details { display:none; } }
    </style>
</section>

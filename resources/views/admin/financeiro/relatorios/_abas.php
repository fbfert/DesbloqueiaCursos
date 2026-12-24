<?php
/** Abas dos relatórios + formulário de período. Espera $aba, $periodo (inicio, fim, ajustado) e $rota. */
use App\Core\Helpers;

$abas = array(
    'dre' => array('DRE gerencial', '/admin/financeiro/relatorios/dre'),
    'fluxo' => array('Fluxo de caixa', '/admin/financeiro/relatorios/fluxo-caixa'),
    'cursos' => array('Por curso', '/admin/financeiro/relatorios/cursos'),
    'centros' => array('Por centro de custo', '/admin/financeiro/relatorios/centros-custo'),
);
?>
<nav class="cta-group" aria-label="Relatórios">
    <?php foreach ($abas as $chave => $a): ?>
        <a class="button-link <?php echo $aba === $chave ? 'button-link--primary' : 'button-link--ghost'; ?>" href="<?php echo $a[1]; ?>" <?php echo $aba === $chave ? 'aria-current="page"' : ''; ?>><?php echo Helpers::e($a[0]); ?></a>
    <?php endforeach; ?>
</nav>

<section class="status-card">
    <form method="get" action="<?php echo Helpers::e($abas[$aba][1]); ?>" class="form-grid">
        <label><?php echo $aba === 'fluxo' ? 'Do mês' : 'Da competência'; ?> <input type="month" name="inicio" value="<?php echo Helpers::e($periodo['inicio']); ?>" required></label>
        <label>até <input type="month" name="fim" value="<?php echo Helpers::e($periodo['fim']); ?>" required></label>
        <div class="cta-group">
            <button type="submit" class="button-link button-link--primary">Atualizar</button>
            <?php if (!empty($csvUrl)): ?><a class="button-link button-link--ghost" href="<?php echo Helpers::e($csvUrl); ?>">Baixar CSV</a><?php endif; ?>
            <button type="button" class="button-link button-link--ghost" onclick="window.print()">Imprimir</button>
        </div>
    </form>
    <?php if (!empty($periodo['ajustado'])): ?>
        <p>O período foi limitado aos 12 meses mais recentes do intervalo escolhido.</p>
    <?php endif; ?>
</section>

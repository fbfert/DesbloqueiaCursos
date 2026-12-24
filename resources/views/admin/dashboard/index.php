<?php
use App\Core\Helpers;

/**
 * Painel inicial do admin.
 *
 * Ordem: o que pede ação primeiro (pendências), depois o estado do dinheiro
 * (só para quem vê o financeiro), depois vendas e atalhos. Cada bloco aparece
 * só para quem tem a permissão da área — ver PainelAdminService::permissoes().
 */
$pode = isset($pode) && is_array($pode) ? $pode : array();
$cardsList = isset($cards) && is_array($cards) ? $cards : array();
$pendenciasPainel = isset($pendencias_painel) && is_array($pendencias_painel) ? $pendencias_painel : array();
$ind = isset($indicadores) && is_array($indicadores) ? $indicadores : null;
$serie = isset($serie_mensal) && is_array($serie_mensal) ? $serie_mensal : array();
$topCourses = isset($top_courses) && is_array($top_courses) ? $top_courses : array();

$brl = function ($v) {
    $v = (float) $v;
    return ($v < 0 ? '−' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.');
};
$brlCurto = function ($v) {
    $v = (float) $v;
    $a = abs($v);
    $sinal = $v < 0 ? '−' : '';
    if ($a >= 1000000) {
        return $sinal . 'R$ ' . number_format($a / 1000000, 1, ',', '.') . ' mi';
    }
    if ($a >= 1000) {
        return $sinal . 'R$ ' . number_format($a / 1000, $a >= 10000 ? 0 : 1, ',', '.') . ' mil';
    }
    return $sinal . 'R$ ' . number_format($a, 0, ',', '.');
};

$cardsPorRotulo = array();
foreach ($cardsList as $card) {
    if (!empty($card['label'])) {
        $cardsPorRotulo[$card['label']] = $card;
    }
}
$card = function ($rotulo) use ($cardsPorRotulo) {
    return isset($cardsPorRotulo[$rotulo]) ? $cardsPorRotulo[$rotulo] : null;
};

$hora = (int) date('G');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
$primeiroNome = trim((string) strtok((string) ($usuario_nome ?? ''), ' '));
$meses = array(1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro');
$semana = array('domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado');
$hojeExtenso = $semana[(int) date('w')] . ', ' . (int) date('j') . ' de ' . $meses[(int) date('n')] . ' de ' . date('Y');
$mesAtual = $meses[(int) date('n')];

$atalhos = array(
    array('Pedidos', 'Análise, aprovação e pendências', '/admin/pedidos', 'pedidos'),
    array('Comprovantes PIX', 'Validação manual de pagamentos', '/admin/comprovantes-pix', 'pedidos'),
    array('Recuperação de pedidos', 'Pedidos incompletos elegíveis', '/admin/pedidos/recuperacao', 'pedidos'),
    array('Inscrições', 'Status e acompanhamento', '/admin/inscricoes', 'pedidos'),
    array('Cursos', 'Catálogo e publicação', '/admin/cursos', 'conteudo'),
    array('Turmas', 'Edições e vagas', '/admin/turmas', 'conteudo'),
    array('Novo lançamento', 'Despesa ou receita', '/admin/financeiro/lancamentos/novo', 'financeiro'),
    array('Contas a pagar e a receber', 'Vencimentos e baixas', '/admin/financeiro/agenda', 'financeiro'),
    array('Relatórios', 'DRE, fluxo de caixa e mais', '/admin/financeiro/relatorios/dre', 'financeiro'),
    array('Repasses', 'Apurações dos professores', '/admin/financeiro/repasses', 'financeiro'),
    array('Certificados', 'Emissão e modelos', '/admin/certificados', 'certificados'),
    array('Manual do admin', 'Como usar cada tela', '/admin/manual', ''),
);
$atalhos = array_values(array_filter($atalhos, function ($a) use ($pode) {
    return $a[3] === '' || !empty($pode[$a[3]]);
}));
?>
<link rel="stylesheet" href="/assets/css/admin-painel.css?v=<?php echo is_file(BASE_PATH . '/assets/css/admin-painel.css') ? (int) filemtime(BASE_PATH . '/assets/css/admin-painel.css') : 0; ?>">
<div class="admin-page painel">
    <section class="admin-page__header painel-cabecalho">
        <div>
            <h1 class="admin-page__title"><?php echo Helpers::e($saudacao . ($primeiroNome !== '' ? ', ' . $primeiroNome : '')); ?></h1>
            <p class="admin-page__subtitle"><?php echo Helpers::e(ucfirst($hojeExtenso)); ?></p>
        </div>
    </section>

    <?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
    <?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

    <?php /* ---------------- Pendências ---------------- */ ?>
    <section class="painel-bloco" aria-labelledby="painel-pendencias">
        <h2 class="painel-titulo" id="painel-pendencias">Precisa da sua atenção</h2>
        <?php if (empty($pendenciasPainel)): ?>
            <p class="painel-vazio"><span aria-hidden="true">✓</span> Nada pendente nas áreas que você acompanha.</p>
        <?php else: ?>
            <ul class="painel-pendencias">
                <?php foreach ($pendenciasPainel as $p): ?>
                    <li>
                        <a class="painel-pendencia painel-pendencia--<?php echo Helpers::e($p['nivel']); ?>" href="<?php echo Helpers::e($p['href']); ?>">
                            <span class="painel-pendencia__numero"><?php echo number_format((int) $p['quantidade'], 0, ',', '.'); ?></span>
                            <span class="painel-pendencia__texto">
                                <strong><?php echo Helpers::e($p['titulo']); ?></strong>
                                <small><?php echo Helpers::e($p['detalhe']); ?></small>
                            </span>
                            <span class="painel-pendencia__seta" aria-hidden="true">→</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($is_superadmin)): ?>
            <?php $superadminPreview = isset($superadmin_turmas_preview) && is_array($superadmin_turmas_preview) ? $superadmin_turmas_preview : array(); ?>
            <?php if ((int) ($superadminPreview['inscricoes_faltantes'] ?? 0) > 0): ?>
                <form method="post" action="/admin/dashboard/superadmins-turmas/sincronizar" class="painel-sincronizar" onsubmit="return confirm('Adicionar os superadministradores às turmas ativas dos cursos ativos?');">
                    <?php echo $csrfField; ?>
                    <span><strong>Superadmins fora de turmas:</strong> <?php echo (int) $superadminPreview['inscricoes_faltantes']; ?> inscrições faltantes nas turmas ativas.</span>
                    <button type="submit" class="button-link button-link--ghost">Sincronizar agora</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php /* ---------------- Financeiro ---------------- */ ?>
    <?php if (!empty($pode['financeiro'])): ?>
        <section class="painel-bloco" aria-labelledby="painel-financeiro">
            <div class="painel-titulo-linha">
                <h2 class="painel-titulo" id="painel-financeiro">Dinheiro da empresa</h2>
                <a class="painel-link" href="/admin/financeiro">Abrir o financeiro →</a>
            </div>
            <?php if ($ind === null): ?>
                <p class="painel-vazio">Não foi possível carregar os números do financeiro agora. Tente recarregar a página.</p>
            <?php else: ?>
                <?php
                $mes = $ind['mes'];
                $ant = $ind['mes_anterior'];
                $variacao = function ($agora, $antes) {
                    if ((float) $antes == 0.0) {
                        return '';
                    }
                    $p = round(((float) $agora - (float) $antes) / abs((float) $antes) * 100);
                    return ($p > 0 ? '+' : ($p < 0 ? '−' : '')) . abs($p) . '% sobre ' . 'o mês anterior';
                };
                ?>
                <div class="painel-kpis">
                    <a class="painel-kpi" href="/admin/financeiro/contas">
                        <span class="painel-kpi__rotulo">Saldo em caixa</span>
                        <strong class="painel-kpi__valor"><?php echo Helpers::e($brl($ind['saldo'])); ?></strong>
                        <small><?php echo (int) $ind['contas']; ?> <?php echo (int) $ind['contas'] === 1 ? 'conta ativa' : 'contas ativas'; ?></small>
                    </a>
                    <a class="painel-kpi" href="/admin/financeiro/relatorios/dre">
                        <span class="painel-kpi__rotulo">Receitas de <?php echo Helpers::e($mesAtual); ?></span>
                        <strong class="painel-kpi__valor"><?php echo Helpers::e($brl($mes['receitas'])); ?></strong>
                        <small><?php echo Helpers::e($variacao($mes['receitas'], $ant['receitas']) ?: 'Realizadas, por competência'); ?></small>
                    </a>
                    <a class="painel-kpi" href="/admin/financeiro/relatorios/dre">
                        <span class="painel-kpi__rotulo">Despesas de <?php echo Helpers::e($mesAtual); ?></span>
                        <strong class="painel-kpi__valor"><?php echo Helpers::e($brl($mes['despesas'])); ?></strong>
                        <small><?php echo Helpers::e($variacao($mes['despesas'], $ant['despesas']) ?: 'Realizadas, por competência'); ?></small>
                    </a>
                    <a class="painel-kpi" href="/admin/financeiro/relatorios/dre">
                        <span class="painel-kpi__rotulo">Resultado de <?php echo Helpers::e($mesAtual); ?></span>
                        <strong class="painel-kpi__valor<?php echo $mes['resultado'] < 0 ? ' painel-kpi__valor--negativo' : ''; ?>"><?php echo Helpers::e($brl($mes['resultado'])); ?></strong>
                        <small><?php echo $mes['margem'] !== null ? 'Margem de ' . Helpers::e(number_format((float) $mes['margem'], 1, ',', '.')) . '%' : 'Sem receitas no mês'; ?></small>
                    </a>
                    <a class="painel-kpi" href="/admin/financeiro/agenda?situacao=semana">
                        <span class="painel-kpi__rotulo">Próximos 7 dias</span>
                        <strong class="painel-kpi__valor painel-kpi__valor--duplo">
                            <span>Pagar <?php echo Helpers::e($brl($ind['pagar_semana']['total'])); ?></span>
                            <span>Receber <?php echo Helpers::e($brl($ind['receber_semana']['total'])); ?></span>
                        </strong>
                        <?php $vencendo = (int) $ind['pagar_semana']['quantidade'] + (int) $ind['receber_semana']['quantidade']; ?>
                        <small><?php echo $vencendo === 0 ? 'Nenhuma conta vencendo' : ($vencendo === 1 ? '1 conta vencendo' : $vencendo . ' contas vencendo'); ?></small>
                    </a>
                </div>

                <?php
                // ---------- Gráfico: receitas e despesas, 12 meses ----------
                $maior = 0.0;
                foreach ($serie as $s) {
                    $maior = max($maior, (float) $s['receitas'], (float) $s['despesas']);
                }
                $topo = 0.0;
                if ($maior > 0) {
                    $passoBruto = $maior / 4;
                    $mag = pow(10, floor(log10($passoBruto)));
                    $passo = $mag;
                    foreach (array(1, 2, 2.5, 5, 10) as $f) {
                        if ($f * $mag >= $passoBruto) {
                            $passo = $f * $mag;
                            break;
                        }
                    }
                    $topo = $passo * 4;
                }
                $W = 1100;
                $H = 300;
                $esq = 72;
                $dir = 8;
                $sup = 12;
                $inf = 28;
                $larguraUtil = $W - $esq - $dir;
                $alturaUtil = $H - $sup - $inf;
                $n = max(1, count($serie));
                $faixa = $larguraUtil / $n;
                $barra = max(4, min(26, ($faixa - 16) / 2 - 1));
                $y = function ($v) use ($topo, $sup, $alturaUtil) {
                    return $topo > 0 ? $sup + $alturaUtil - ((float) $v / $topo) * $alturaUtil : $sup + $alturaUtil;
                };
                // Barra com topo arredondado (4px) e base reta, ancorada no eixo.
                $caminho = function ($x, $larg, $v) use ($y, $sup, $alturaUtil) {
                    $base = $sup + $alturaUtil;
                    $topoY = $y($v);
                    $alt = $base - $topoY;
                    if ($alt <= 0.5) {
                        return '';
                    }
                    $r = min(4, $larg / 2, $alt);
                    return sprintf('M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ',
                        $x, $base, $topoY + $r, $x, $topoY, $x + $r, $topoY, $x + $larg - $r, $x + $larg, $topoY, $x + $larg, $topoY + $r, $base);
                };
                ?>
                <div class="painel-grafico" id="painel-grafico">
                    <div class="painel-grafico__cabecalho">
                        <h3>Receitas e despesas nos últimos 12 meses</h3>
                        <div class="painel-legenda" aria-hidden="true">
                            <span><i class="painel-cor painel-cor--receita"></i>Receitas</span>
                            <span><i class="painel-cor painel-cor--despesa"></i>Despesas</span>
                        </div>
                        <button type="button" class="button-link button-link--ghost painel-grafico__alternar" aria-controls="painel-grafico-tabela" aria-expanded="false">Ver tabela</button>
                    </div>
                    <?php if ($topo <= 0): ?>
                        <p class="painel-vazio">Ainda não há receitas nem despesas realizadas nesses meses. Os números aparecem aqui assim que os lançamentos entrarem.</p>
                    <?php else: ?>
                        <svg class="painel-grafico__svg" viewBox="0 0 <?php echo $W; ?> <?php echo $H; ?>" role="img" aria-label="Receitas e despesas realizadas por mês, últimos 12 meses. Os valores estão na tabela.">
                            <?php for ($i = 0; $i <= 4; $i++): $valor = $topo / 4 * $i; $yy = $y($valor); ?>
                                <line class="painel-grafico__grade<?php echo $i === 0 ? ' painel-grafico__grade--base' : ''; ?>" x1="<?php echo $esq; ?>" x2="<?php echo $W - $dir; ?>" y1="<?php echo round($yy, 1); ?>" y2="<?php echo round($yy, 1); ?>"/>
                                <text class="painel-grafico__eixo" x="<?php echo $esq - 8; ?>" y="<?php echo round($yy + 4, 1); ?>" text-anchor="end"><?php echo Helpers::e($brlCurto($valor)); ?></text>
                            <?php endfor; ?>
                            <?php foreach ($serie as $i => $s):
                                $x0 = $esq + $faixa * $i;
                                $centro = $x0 + $faixa / 2;
                                $xr = $centro - $barra - 1;
                                $xd = $centro + 1;
                                $rotulo = explode('/', (string) $s['rotulo']);
                            ?>
                                <g class="painel-grafico__mes" tabindex="0"
                                   data-mes="<?php echo Helpers::e($s['rotulo']); ?>"
                                   data-receitas="<?php echo Helpers::e($brl($s['receitas'])); ?>"
                                   data-despesas="<?php echo Helpers::e($brl($s['despesas'])); ?>"
                                   data-resultado="<?php echo Helpers::e($brl($s['resultado'])); ?>">
                                    <rect class="painel-grafico__alvo" x="<?php echo round($x0, 1); ?>" y="<?php echo $sup; ?>" width="<?php echo round($faixa, 1); ?>" height="<?php echo $alturaUtil; ?>"/>
                                    <path class="painel-grafico__barra painel-grafico__barra--receita" d="<?php echo $caminho($xr, $barra, $s['receitas']); ?>"/>
                                    <path class="painel-grafico__barra painel-grafico__barra--despesa" d="<?php echo $caminho($xd, $barra, $s['despesas']); ?>"/>
                                    <text class="painel-grafico__eixo" x="<?php echo round($centro, 1); ?>" y="<?php echo $H - 9; ?>" text-anchor="middle"><?php echo Helpers::e($rotulo[0]); ?></text>
                                </g>
                            <?php endforeach; ?>
                        </svg>
                        <div class="painel-dica" role="status" hidden></div>
                    <?php endif; ?>
                    <div class="table-wrap painel-grafico__tabela" id="painel-grafico-tabela" hidden>
                        <table class="admin-table">
                            <thead><tr><th scope="col">Mês</th><th scope="col" style="text-align:right">Receitas</th><th scope="col" style="text-align:right">Despesas</th><th scope="col" style="text-align:right">Resultado</th></tr></thead>
                            <tbody>
                                <?php foreach (array_reverse($serie) as $s): ?>
                                    <tr>
                                        <th scope="row" style="text-align:left"><?php echo Helpers::e($s['rotulo']); ?></th>
                                        <td style="text-align:right"><?php echo Helpers::e($brl($s['receitas'])); ?></td>
                                        <td style="text-align:right"><?php echo Helpers::e($brl($s['despesas'])); ?></td>
                                        <td style="text-align:right"><?php echo Helpers::e($brl($s['resultado'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php /* ---------------- Vendas ---------------- */ ?>
    <?php if (!empty($pode['pedidos'])): ?>
        <section class="painel-bloco" aria-labelledby="painel-vendas">
            <div class="painel-titulo-linha">
                <h2 class="painel-titulo" id="painel-vendas">Vendas</h2>
                <a class="painel-link" href="/admin/pedidos">Ver pedidos →</a>
            </div>
            <div class="painel-kpis painel-kpis--compacto">
                <?php foreach (array('Vendas do dia', 'Vendas da semana', 'Vendas do mês', 'Inscrições ativas', 'Novos usuários no mês') as $rotulo): $c = $card($rotulo); if ($c === null) { continue; } ?>
                    <div class="painel-kpi">
                        <span class="painel-kpi__rotulo"><?php echo Helpers::e($c['label']); ?></span>
                        <strong class="painel-kpi__valor"><?php echo Helpers::e($c['value']); ?></strong>
                        <small><?php echo Helpers::e($c['subvalue']); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="painel-vendas">
                <div class="painel-vendas__tabela">
                    <div class="painel-titulo-linha">
                        <h3>Cursos mais vendidos</h3>
                        <form method="get" action="/admin/dashboard" class="painel-periodo">
                            <label for="painel-periodo-campo">Período</label>
                            <select name="periodo" id="painel-periodo-campo" onchange="this.form.submit()">
                                <?php foreach (array('hoje' => 'Hoje', 'semana' => 'Esta semana', 'mes' => 'Este mês', 'custom' => 'Personalizado') as $valor => $rotulo): ?>
                                    <option value="<?php echo $valor; ?>" <?php echo ($filters['periodo'] ?? 'mes') === $valor ? 'selected' : ''; ?>><?php echo $rotulo; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (($filters['periodo'] ?? '') === 'custom'): ?>
                                <input type="date" name="data_inicio" value="<?php echo Helpers::e($filters['data_inicio'] ?? ''); ?>" aria-label="Data inicial">
                                <input type="date" name="data_fim" value="<?php echo Helpers::e($filters['data_fim'] ?? ''); ?>" aria-label="Data final">
                                <button type="submit" class="button-link button-link--ghost">Aplicar</button>
                            <?php endif; ?>
                            <noscript><button type="submit" class="button-link button-link--ghost">Aplicar</button></noscript>
                        </form>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th scope="col">Curso</th><th scope="col">Categoria</th><th scope="col" style="text-align:right">Vendidos</th><th scope="col" style="text-align:right">Receita</th></tr></thead>
                            <tbody>
                                <?php if (empty($topCourses)): ?>
                                    <tr><td colspan="4">Nenhuma venda no período.</td></tr>
                                <?php endif; ?>
                                <?php foreach (array_slice($topCourses, 0, 8) as $curso): ?>
                                    <tr>
                                        <td><span class="bo-curso"><?php echo \App\Support\FotoColada::html($curso['thumbnail'] ?? '', $curso['nome'], 38); ?><span><?php echo Helpers::e($curso['nome']); ?></span></span></td>
                                        <td><?php echo Helpers::e($curso['categoria_nome']); ?></td>
                                        <td style="text-align:right"><?php echo (int) $curso['total_vendido']; ?></td>
                                        <td style="text-align:right"><?php echo Helpers::e($brl($curso['receita'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php /* ---------------- Atalhos ---------------- */ ?>
    <section class="painel-bloco" aria-labelledby="painel-atalhos">
        <h2 class="painel-titulo" id="painel-atalhos">Atalhos</h2>
        <div class="painel-atalhos">
            <?php foreach ($atalhos as $a): ?>
                <a class="painel-atalho" href="<?php echo Helpers::e($a[2]); ?>">
                    <strong><?php echo Helpers::e($a[0]); ?></strong>
                    <small><?php echo Helpers::e($a[1]); ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<script>
(function () {
    var caixa = document.getElementById('painel-grafico');
    if (!caixa) { return; }

    var botao = caixa.querySelector('.painel-grafico__alternar');
    var tabela = document.getElementById('painel-grafico-tabela');
    if (botao && tabela) {
        botao.addEventListener('click', function () {
            var abrir = tabela.hidden;
            tabela.hidden = !abrir;
            botao.setAttribute('aria-expanded', abrir ? 'true' : 'false');
            botao.textContent = abrir ? 'Ocultar tabela' : 'Ver tabela';
        });
    }

    var svg = caixa.querySelector('.painel-grafico__svg');
    var dica = caixa.querySelector('.painel-dica');
    if (!svg || !dica) { return; }

    function mostrar(g) {
        caixa.querySelectorAll('.painel-grafico__mes.is-ativo').forEach(function (x) { x.classList.remove('is-ativo'); });
        g.classList.add('is-ativo');
        dica.innerHTML = '';
        var t = document.createElement('strong');
        t.textContent = g.getAttribute('data-mes');
        dica.appendChild(t);
        [['receita', 'Receitas', 'data-receitas'], ['despesa', 'Despesas', 'data-despesas'], ['', 'Resultado', 'data-resultado']].forEach(function (l) {
            var linha = document.createElement('span');
            if (l[0]) {
                var cor = document.createElement('i');
                cor.className = 'painel-cor painel-cor--' + l[0];
                linha.appendChild(cor);
            }
            linha.appendChild(document.createTextNode(l[1] + ': ' + g.getAttribute(l[2])));
            dica.appendChild(linha);
        });
        dica.hidden = false;
        var caixaR = caixa.getBoundingClientRect();
        var alvo = g.querySelector('.painel-grafico__alvo').getBoundingClientRect();
        var x = alvo.left - caixaR.left + alvo.width / 2;
        var largura = dica.offsetWidth;
        x = Math.max(4, Math.min(caixaR.width - largura - 4, x - largura / 2));
        dica.style.left = x + 'px';
        dica.style.top = (alvo.top - caixaR.top + 4) + 'px';
    }
    function esconder() {
        dica.hidden = true;
        caixa.querySelectorAll('.painel-grafico__mes.is-ativo').forEach(function (x) { x.classList.remove('is-ativo'); });
    }

    svg.querySelectorAll('.painel-grafico__mes').forEach(function (g) {
        g.addEventListener('mouseenter', function () { mostrar(g); });
        g.addEventListener('focus', function () { mostrar(g); });
        g.addEventListener('blur', esconder);
    });
    svg.addEventListener('mouseleave', esconder);
})();
</script>

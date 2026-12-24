<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$f = $filtros;
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$sel = function ($a, $b) { return (string) $a === (string) $b ? 'selected' : ''; };
$queryAtual = http_build_query($f);
?>
<div class="admin-page">
    <section class="admin-page__header admin-page__header--with-metrics">
        <div class="admin-page__header-content">
            <h1 class="admin-page__title">Lançamentos</h1>
            <p class="admin-page__subtitle">Receitas, despesas e transferências da empresa. Vendas, taxas, estornos e repasses entram sozinhos.</p>
        </div>
        <div class="admin-page__actions">
            <a class="button-link button-link--primary" href="/admin/financeiro/lancamentos/criar?tipo=despesa">Nova despesa</a>
            <a class="button-link" href="/admin/financeiro/lancamentos/criar?tipo=receita">Nova receita</a>
            <a class="button-link button-link--ghost" href="/admin/financeiro/lancamentos/criar?tipo=transferencia">Transferência</a>
        </div>
        <div class="admin-page__metrics">
            <article class="admin-page__metric">
                <span class="admin-page__metric-label">Receitas</span>
                <strong class="admin-page__metric-value"><?php echo $brl($totais['receitas']); ?></strong>
                <small class="admin-page__metric-help">no filtro atual</small>
            </article>
            <article class="admin-page__metric">
                <span class="admin-page__metric-label">Despesas</span>
                <strong class="admin-page__metric-value"><?php echo $brl($totais['despesas']); ?></strong>
                <small class="admin-page__metric-help">inclui taxas, estornos e repasses</small>
            </article>
            <article class="admin-page__metric">
                <span class="admin-page__metric-label">Resultado</span>
                <strong class="admin-page__metric-value"><?php echo $brl($totais['resultado']); ?></strong>
                <small class="admin-page__metric-help">receitas menos despesas</small>
            </article>
            <article class="admin-page__metric">
                <span class="admin-page__metric-label">Lançamentos</span>
                <strong class="admin-page__metric-value"><?php echo (int) $totais['quantidade']; ?></strong>
                <small class="admin-page__metric-help">transferências não entram no resultado</small>
            </article>
        </div>
    </section>

    <?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
    <?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

    <section class="status-card">
        <strong>Filtros</strong>
        <form method="get" action="/admin/financeiro/lancamentos" class="form-grid">
            <label>
                Período por
                <select name="periodo_por">
                    <option value="caixa" <?php echo $sel($f['periodo_por'], 'caixa'); ?>>Data de caixa</option>
                    <option value="competencia" <?php echo $sel($f['periodo_por'], 'competencia'); ?>>Competência</option>
                </select>
            </label>
            <label>Caixa de <input type="date" name="data_inicio" value="<?php echo Helpers::e($f['data_inicio']); ?>"></label>
            <label>até <input type="date" name="data_fim" value="<?php echo Helpers::e($f['data_fim']); ?>"></label>
            <label>Competência de <input type="month" name="competencia_inicio" value="<?php echo Helpers::e($f['competencia_inicio']); ?>"></label>
            <label>até <input type="month" name="competencia_fim" value="<?php echo Helpers::e($f['competencia_fim']); ?>"></label>
            <label>
                Tipo
                <select name="tipo">
                    <option value="">Todos</option>
                    <?php foreach (FG::TIPOS_LANCAMENTO as $valor => $rotulo): ?>
                        <option value="<?php echo $valor; ?>" <?php echo $sel($f['tipo'], $valor); ?>><?php echo Helpers::e($rotulo); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Conta
                <select name="conta_id">
                    <option value="0">Todas</option>
                    <?php foreach ($opcoes['contas'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($f['conta_id'], $c['id']); ?>><?php echo Helpers::e($c['nome'] . (!empty($c['arquivada']) ? ' (arquivada)' : '')); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Categoria
                <select name="categoria_id">
                    <option value="0">Todas</option>
                    <?php foreach ($opcoes['categorias'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($f['categoria_id'], $c['id']); ?>><?php echo Helpers::e((!empty($c['parent_id']) ? '— ' : '') . $c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Centro de custo
                <select name="centro_custo_id">
                    <option value="0">Todos</option>
                    <?php foreach ($opcoes['centros'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($f['centro_custo_id'], $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Curso/evento
                <select name="curso_evento_id">
                    <option value="0">Todos</option>
                    <?php foreach ($opcoes['cursos'] as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $sel($f['curso_evento_id'], $c['id']); ?>><?php echo Helpers::e($c['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Turma
                <select name="turma_id">
                    <option value="0">Todas</option>
                    <?php foreach ($opcoes['turmas'] as $t): ?>
                        <option value="<?php echo (int) $t['id']; ?>" <?php echo $sel($f['turma_id'], $t['id']); ?>><?php echo Helpers::e($t['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Favorecido
                <select name="favorecido_id">
                    <option value="0">Todos</option>
                    <?php foreach ((isset($opcoes['favorecidos']) ? $opcoes['favorecidos'] : array()) as $fv): ?>
                        <option value="<?php echo (int) $fv['id']; ?>" <?php echo $sel($f['favorecido_id'], $fv['id']); ?>><?php echo Helpers::e($fv['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Origem
                <select name="origem">
                    <option value="">Todas</option>
                    <option value="manual" <?php echo $sel($f['origem'], 'manual'); ?>>Manual</option>
                    <option value="automatico" <?php echo $sel($f['origem'], 'automatico'); ?>>Automática</option>
                </select>
            </label>
            <div class="cta-group full">
                <button type="submit" class="button-link button-link--primary">Filtrar</button>
                <a class="button-link button-link--ghost" href="/admin/financeiro/lancamentos">Limpar</a>
            </div>
        </form>
    </section>

    <section class="status-card">
        <strong>Total por categoria</strong>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Tipo</th><th>Categoria</th><th>Código contábil</th><th>Grupo da DRE</th><th>Lançamentos</th><th>Total</th></tr></thead>
                <tbody>
                    <?php if (empty($por_categoria)): ?>
                        <tr><td colspan="6">Nenhum lançamento no filtro.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($por_categoria as $c): ?>
                        <tr>
                            <td><?php echo Helpers::e(FG::TIPOS_LANCAMENTO[$c['tipo']]); ?></td>
                            <td><?php echo Helpers::e($c['categoria_nome']); ?></td>
                            <td><?php echo Helpers::e($c['codigo_contabil']); ?></td>
                            <td><?php echo Helpers::e(isset(FG::GRUPOS_DRE[$c['grupo_dre']]) ? FG::GRUPOS_DRE[$c['grupo_dre']] : ''); ?></td>
                            <td><?php echo (int) $c['quantidade']; ?></td>
                            <td><?php echo $brl($c['total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="status-card">
        <strong>Lançamentos do filtro</strong>
        <?php if (count($lancamentos) >= 1000): ?>
            <p>Mostrando os primeiros 1.000 lançamentos. Refine o filtro para ver os demais; os totais acima consideram todos.</p>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th>Caixa</th><th>Competência</th><th>Tipo</th><th>Valor</th><th>Conta</th><th>Categoria</th><th>Centro de custo</th><th>Favorecido</th><th>Curso/turma</th><th>Descrição</th><th>Origem</th><th>Ações</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($lancamentos)): ?>
                        <tr><td colspan="12">Nenhum lançamento no filtro.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($lancamentos as $l): ?>
                        <tr>
                            <td><?php echo Helpers::e(date('d/m/Y', strtotime($l['data_caixa']))); ?></td>
                            <td><?php echo Helpers::e($l['competencia']); ?></td>
                            <td><?php echo Helpers::e(FG::TIPOS_LANCAMENTO[$l['tipo']]); ?></td>
                            <td><?php echo ($l['tipo'] === 'despesa' ? '− ' : '') . $brl($l['valor']); ?></td>
                            <td><?php echo Helpers::e($l['conta_nome'] . ($l['tipo'] === 'transferencia' ? ' → ' . $l['conta_destino_nome'] : '')); ?></td>
                            <td><?php echo Helpers::e($l['categoria_nome']); ?></td>
                            <td><?php echo Helpers::e($l['centro_custo_nome']); ?></td>
                            <td><?php echo Helpers::e($l['favorecido_nome']); ?></td>
                            <td><?php echo Helpers::e(trim($l['curso_nome'] . ($l['turma_nome'] ? ' / ' . $l['turma_nome'] : ''))); ?></td>
                            <td>
                                <?php echo Helpers::e($l['descricao']); ?>
                                <?php if (!empty($l['anexo_caminho'])): ?>
                                    <br><a href="/admin/financeiro/lancamentos/anexo?id=<?php echo (int) $l['id']; ?>" target="_blank" rel="noopener">Anexo</a>
                                <?php endif; ?>
                            </td>
                            <td><?php echo Helpers::e(isset(FG::ORIGENS[$l['origem']]) ? FG::ORIGENS[$l['origem']] : $l['origem']); ?></td>
                            <td>
                                <div class="split-actions">
                                    <a class="button-link button-link--ghost" href="/admin/financeiro/lancamentos/editar?id=<?php echo (int) $l['id']; ?>"><?php echo $l['origem'] === 'manual' ? 'Editar' : 'Reclassificar'; ?></a>
                                    <?php if ($l['origem'] === 'manual'): ?>
                                        <details>
                                            <summary class="button-link button-link--ghost">Excluir</summary>
                                            <form method="post" action="/admin/financeiro/lancamentos/excluir" class="admin-form">
                                                <?php echo \App\Core\Csrf::field(); ?>
                                                <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                                                <label>Justificativa <input type="text" name="justificativa" required></label>
                                                <button type="submit" class="button-link">Confirmar exclusão</button>
                                            </form>
                                        </details>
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

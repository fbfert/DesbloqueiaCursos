<?php
use App\Core\Helpers;
use App\Services\AjusteRepasseService;

$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$dataHora = function ($v) { return $v ? date('d/m/Y H:i', strtotime($v)) : ''; };
$f = $painel['filtros'];
$t = $painel['totais'];
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Ajustes de repasse</h1>
        <p class="admin-page__subtitle">Quando um pedido é reembolsado depois que a apuração da competência dele já gerou os repasses, o professor recebeu (ou vai receber) por uma venda devolvida. O sistema cria um ajuste com a parte líquida dele, que é descontada automaticamente na próxima geração de repasses, sem deixar o valor negativo.</p>
    </div>
    <?php if (!empty($podeGerenciar)): ?>
        <div class="admin-page__actions">
            <form method="post" action="/admin/financeiro/ajustes-repasse/verificar">
                <?php echo $csrfField; ?>
                <button type="submit" class="button-link button-link--ghost">Verificar reembolsos</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<div class="quick-actions quick-actions--dashboard">
    <?php foreach (AjusteRepasseService::STATUS as $chave => $rotulo): ?>
        <a class="card-link admin-shortcut" href="/admin/financeiro/ajustes-repasse?status=<?php echo $chave; ?>" <?php echo $f['status'] === $chave ? 'aria-current="page"' : ''; ?>>
            <span><?php echo Helpers::e($rotulo); ?>: <?php echo (int) $t[$chave]['quantidade']; ?></span>
            <small><?php echo $brl($t[$chave]['total']); ?></small>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!empty($podeGerenciar)): ?>
<section class="status-card">
    <details>
        <summary><strong>Novo ajuste manual</strong> (adiantamento, valor pago a mais)</summary>
        <form method="post" action="/admin/financeiro/ajustes-repasse/manual" class="form-grid">
            <?php echo $csrfField; ?>
            <label>Professor
                <select name="usuario_id" required>
                    <option value="">Selecione</option>
                    <?php foreach ($professoresTodos as $p): ?>
                        <option value="<?php echo (int) $p['id']; ?>"><?php echo Helpers::e($p['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Valor a descontar (R$) <input type="text" name="valor" inputmode="decimal" required placeholder="0,00"></label>
            <label>Descrição <input type="text" name="descricao" required minlength="5" maxlength="255" placeholder="Ex.: adiantamento pago em 10/12"></label>
            <div class="cta-group"><button type="submit" class="button-link button-link--primary">Criar ajuste</button></div>
        </form>
        <p><small>O ajuste é descontado na próxima geração de repasses do professor, como o de reembolso.</small></p>
    </details>
</section>
<?php endif; ?>

<section class="status-card">
    <form method="get" action="/admin/financeiro/ajustes-repasse" class="form-grid">
        <label>Situação
            <select name="status">
                <option value="">Todas</option>
                <?php foreach (AjusteRepasseService::STATUS as $chave => $rotulo): ?>
                    <option value="<?php echo $chave; ?>" <?php echo $f['status'] === $chave ? 'selected' : ''; ?>><?php echo Helpers::e($rotulo); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Professor
            <select name="usuario_id">
                <option value="0">Todos</option>
                <?php foreach ($painel['professores'] as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $f['usuario_id'] === (int) $p['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($p['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="cta-group"><button type="submit" class="button-link button-link--primary">Filtrar</button></div>
    </form>
</section>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Criado em</th><th scope="col">Professor</th><th scope="col">Pedido</th><th scope="col">Curso</th><th scope="col">Competência de origem</th><th scope="col" style="text-align:right">Valor</th><th scope="col">Situação</th><th scope="col">Ações</th></tr></thead>
            <tbody>
                <?php if (empty($painel['ajustes'])): ?>
                    <tr><td colspan="8">Nenhum ajuste nesta situação.</td></tr>
                <?php endif; ?>
                <?php foreach ($painel['ajustes'] as $a): ?>
                    <tr>
                        <td><?php echo Helpers::e($dataHora($a['created_at'])); ?><?php echo !empty($a['ajuste_origem_id']) ? '<br><small>Resto de um ajuste descontado em parte</small>' : ''; ?></td>
                        <td><?php echo Helpers::e($a['professor_nome']); ?></td>
                        <td><?php if (!empty($a['pedido_id'])): ?><a href="/admin/pedidos/show?id=<?php echo (int) $a['pedido_id']; ?>"><?php echo Helpers::e($a['pedido_codigo'] ?: '#' . $a['pedido_id']); ?></a><?php elseif ($a['motivo'] === 'manual'): ?>Ajuste manual: <?php echo Helpers::e((string) $a['descricao']); ?><?php endif; ?></td>
                        <td><?php echo Helpers::e((string) $a['curso_nome']); ?></td>
                        <td><?php echo Helpers::e((string) $a['competencia_origem']); ?></td>
                        <td style="text-align:right;white-space:nowrap"><?php echo $brl($a['valor']); ?></td>
                        <td>
                            <?php echo Helpers::e(AjusteRepasseService::STATUS[$a['status']]); ?>
                            <?php if ($a['status'] === 'descontado'): ?>
                                <br><small><?php echo $brl($a['valor_descontado']); ?> no repasse de <?php echo Helpers::e((string) $a['repasse_competencia']); ?>, em <?php echo Helpers::e($dataHora($a['descontado_em'])); ?></small>
                            <?php elseif ($a['status'] === 'dispensado'): ?>
                                <br><small>Por <?php echo Helpers::e((string) $a['dispensado_por_nome']); ?> em <?php echo Helpers::e($dataHora($a['dispensado_em'])); ?>: <?php echo Helpers::e((string) $a['justificativa']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($a['status'] === 'pendente' && !empty($podeGerenciar)): ?>
                                <details>
                                    <summary>Dispensar</summary>
                                    <form method="post" action="/admin/financeiro/ajustes-repasse/dispensar">
                                        <?php echo $csrfField; ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                        <label>Justificativa <textarea name="justificativa" rows="2" required minlength="5"></textarea></label>
                                        <button type="submit" class="button-link button-link--ghost">Dispensar ajuste</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><small>Um ajuste dispensado não é mais descontado e a dispensa não pode ser desfeita. Pedidos reembolsados antes da apuração não geram ajuste, porque já ficam fora da base.</small></p>
</section>
</div>

<?php
use App\Core\Helpers;
use App\Services\FinanceiroGerencialService as FG;

$p = $obrigacao;
$pagar = $p['tipo'] === 'despesa';
$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
$oldData = isset($oldInput) && is_array($oldInput) ? $oldInput : (isset($old) && is_array($old) ? $old : array());
$old = function ($k, $d = '') use ($oldData) { return array_key_exists($k, $oldData) ? $oldData[$k] : $d; };
$aberto = $p['status'] === 'previsto';
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">
            <?php echo Helpers::e($p['descricao']); ?> · vencimento <?php echo Helpers::e(date('d/m/Y', strtotime($p['data_caixa']))); ?> ·
            valor original <?php echo $brl($p['valor_original'] !== null ? $p['valor_original'] : $p['valor']); ?> ·
            situação: <strong><?php echo Helpers::e(FG::STATUS[$p['status']]); ?></strong>
            <?php if ($aberto): ?>(em aberto: <?php echo $brl($p['valor']); ?>)<?php endif; ?>
        </p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/financeiro/agenda?tipo=<?php echo Helpers::e($p['tipo']); ?>">Voltar para a lista</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<?php if ($aberto): ?>
<section class="status-card">
    <form method="post" action="/admin/financeiro/agenda/baixar" class="form-grid" enctype="multipart/form-data">
        <?php echo \App\Core\Csrf::field(); ?>
        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
        <label>Data do <?php echo $pagar ? 'pagamento' : 'recebimento'; ?> <input type="date" name="data_pagamento" required value="<?php echo Helpers::e($old('data_pagamento', date('Y-m-d'))); ?>"></label>
        <label>
            Conta
            <select name="conta_id" required>
                <?php foreach ($contas as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo (string) $old('conta_id', $p['conta_id']) === (string) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Valor quitado (R$)
            <input type="text" name="valor" inputmode="decimal" required value="<?php echo Helpers::e($old('valor', number_format((float) $p['valor'], 2, ',', '.'))); ?>">
            <small>Menor que o valor em aberto = baixa parcial; o restante continua em aberto.</small>
        </label>
        <label>Juros e multa (R$) <input type="text" name="juros" inputmode="decimal" value="<?php echo Helpers::e($old('juros', '0,00')); ?>"><small>Lançados à parte, em <?php echo $pagar ? '"Tarifas bancárias e juros"' : '"Rendimentos financeiros"'; ?>.</small></label>
        <label>Desconto (R$) <input type="text" name="desconto" inputmode="decimal" value="<?php echo Helpers::e($old('desconto', '0,00')); ?>"><small>Abatido do valor quitado.</small></label>
        <label class="full">Observação <input type="text" name="descricao" maxlength="120" value="<?php echo Helpers::e($old('descricao')); ?>"></label>
        <label class="full">Comprovante (PDF ou imagem, opcional) <input type="file" name="anexo" accept=".pdf,.jpg,.jpeg,.png,.webp,.xml"></label>
        <div class="cta-group full">
            <button type="submit" class="button-link button-link--primary">Registrar <?php echo $pagar ? 'pagamento' : 'recebimento'; ?></button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="status-card">
    <strong>Baixas registradas</strong>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Data</th><th>Conta</th><th>Valor</th><th>Desconto</th><th>Juros e multa</th><th>Comprovante</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($baixas)): ?>
                    <tr><td colspan="7">Nenhuma baixa ainda.</td></tr>
                <?php endif; ?>
                <?php foreach ($baixas as $b): ?>
                    <tr>
                        <td><?php echo Helpers::e(date('d/m/Y', strtotime($b['data_caixa']))); ?><?php echo $b['data_caixa'] > $p['data_caixa'] ? '<br><small>após o vencimento</small>' : ''; ?></td>
                        <td><?php echo Helpers::e($b['conta_nome']); ?></td>
                        <td><?php echo $brl($b['valor']); ?></td>
                        <td><?php echo $b['desconto'] !== null ? $brl($b['desconto']) : '—'; ?></td>
                        <td><?php echo $b['juros'] > 0 ? $brl($b['juros']) : '—'; ?></td>
                        <td><?php if (!empty($b['anexo_caminho'])): ?><a href="/admin/financeiro/lancamentos/anexo?id=<?php echo (int) $b['id']; ?>" target="_blank" rel="noopener">Abrir</a><?php endif; ?></td>
                        <td>
                            <?php if ($p['status'] !== 'cancelado'): ?>
                            <details>
                                <summary class="button-link button-link--ghost">Desfazer baixa</summary>
                                <form method="post" action="/admin/financeiro/agenda/desfazer-baixa" class="admin-form">
                                    <?php echo \App\Core\Csrf::field(); ?>
                                    <input type="hidden" name="baixa_id" value="<?php echo (int) $b['id']; ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                    <small>Os lançamentos desta baixa vão para a lixeira e o valor volta a ficar em aberto.</small>
                                    <label>Justificativa <input type="text" name="justificativa" required></label>
                                    <button type="submit" class="button-link">Confirmar</button>
                                </form>
                            </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Configurações financeiras</h1>
        <p class="admin-page__subtitle">Corte financeiro e teto de rateio.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="post" action="/admin/configuracoes-globais/financeiro" class="form-grid">
        <label>
            Data de corte financeira
            <input type="date" name="data_corte_financeiro" value="<?php echo htmlspecialchars((string) (isset($configuracao['data_corte_financeiro']) ? $configuracao['data_corte_financeiro'] : ''), ENT_QUOTES, 'UTF-8'); ?>">
        </label>
        <label>
            Percentual máximo de rateio
            <input type="number" step="0.01" min="0" max="75" name="percentual_rateio_maximo" value="<?php echo htmlspecialchars(number_format((float) (isset($configuracao['percentual_rateio_maximo']) ? $configuracao['percentual_rateio_maximo'] : 75), 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">
        </label>
        <label>
            Observação de repasse
            <textarea name="observacao_repasse" rows="5"><?php echo htmlspecialchars((string) (isset($configuracao['observacao_repasse']) ? $configuracao['observacao_repasse'] : ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
        </label>

        <?php if (array_key_exists('conta_pix_manual_id', (array) $configuracao)): ?>
            <?php $contasFin = isset($contas_financeiras) && is_array($contas_financeiras) ? $contas_financeiras : array(); ?>
            <?php foreach (array(
                'conta_pix_manual_id' => 'Conta que recebe o PIX manual',
                'conta_abacatepay_id' => 'Conta do AbacatePay',
                'conta_repasse_padrao_id' => 'Conta padrão para pagar repasses',
            ) as $campoConta => $rotuloConta): ?>
                <label>
                    <?php echo htmlspecialchars($rotuloConta, ENT_QUOTES, 'UTF-8'); ?>
                    <select name="<?php echo $campoConta; ?>" required>
                        <option value="">Selecione</option>
                        <?php foreach ($contasFin as $contaFin): ?>
                            <option value="<?php echo (int) $contaFin['id']; ?>" <?php echo (int) $contaFin['id'] === (int) $configuracao[$campoConta] ? 'selected' : ''; ?>><?php echo htmlspecialchars($contaFin['nome'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>

            <fieldset class="full">
                <legend>Rateio sobre o valor líquido de taxas</legend>
                <p><strong>Atenção:</strong> ligar esta opção muda o valor pago aos professores. A partir da competência escolhida, a base do rateio de cada venda passa a ser o valor recebido menos a taxa do meio de pagamento (tabela em Financeiro &gt; Taxas de pagamento). Competências já apuradas não mudam. O teto de 75% continua valendo.</p>
                <label class="checkbox-inline">
                    <input type="checkbox" name="rateio_descontar_taxas" value="1" <?php echo !empty($configuracao['rateio_descontar_taxas']) ? 'checked' : ''; ?>>
                    Descontar as taxas dos meios de pagamento no rateio
                </label>
                <label>
                    A partir da competência
                    <input type="month" name="rateio_descontar_taxas_desde" value="<?php echo htmlspecialchars((string) $configuracao['rateio_descontar_taxas_desde'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
            </fieldset>
        <?php endif; ?>
        <?php $cancel_url = '/admin/configuracoes-globais/financeiro'; ?>
        <?php $showSaveAndNew = false; ?>
        <?php $showSaveAndExit = false; ?>
        <?php $showSaveAsCopy = false; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</section>
</div>


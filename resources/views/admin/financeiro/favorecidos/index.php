<?php
use App\Core\Helpers;
use App\Services\FinFavorecidoService as FV;

$brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Fornecedores e favorecidos</h1>
        <p class="admin-page__subtitle">Para quem a empresa paga (fornecedores, prestadores) e de quem recebe fora das vendas do site. Os totais são dos lançamentos realizados nos últimos 12 meses.</p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--primary" href="/admin/financeiro/favorecidos/criar">Novo favorecido</a>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<section class="status-card">
    <form method="get" action="/admin/financeiro/favorecidos" class="form-grid">
        <label>Buscar por nome, nome fantasia ou CPF/CNPJ <input type="search" name="busca" value="<?php echo Helpers::e($busca); ?>"></label>
        <div class="cta-group">
            <button type="submit" class="button-link button-link--primary">Buscar</button>
            <?php if ($busca !== ''): ?><a class="button-link button-link--ghost" href="/admin/financeiro/favorecidos">Limpar</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="status-card">
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Nome</th><th>CPF/CNPJ</th><th>Contato</th><th>Chave PIX</th><th>Categoria padrão</th><th>Pago (12 meses)</th><th>Recebido (12 meses)</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($favorecidos)): ?>
                    <tr><td colspan="9"><?php echo $busca !== '' ? 'Nenhum favorecido encontrado.' : 'Nenhum favorecido cadastrado.'; ?></td></tr>
                <?php endif; ?>
                <?php foreach ($favorecidos as $f): ?>
                    <tr>
                        <td>
                            <a href="/admin/financeiro/lancamentos?favorecido_id=<?php echo (int) $f['id']; ?>&amp;data_inicio=<?php echo date('Y-m-d', strtotime('-12 months')); ?>&amp;data_fim=<?php echo date('Y-m-d'); ?>"><?php echo Helpers::e($f['nome']); ?></a>
                            <?php if (!empty($f['nome_fantasia'])): ?><br><small><?php echo Helpers::e($f['nome_fantasia']); ?></small><?php endif; ?>
                        </td>
                        <td><?php echo Helpers::e($f['documento'] ? FV::formatarDocumento($f['documento']) : ''); ?></td>
                        <td><?php echo Helpers::e(trim(implode(' · ', array_filter(array($f['email'], $f['telefone']))))); ?></td>
                        <td><?php echo $f['chave_pix'] ? Helpers::e(FV::TIPOS_CHAVE_PIX[$f['chave_pix_tipo']] . ': ' . $f['chave_pix']) : ''; ?></td>
                        <td><?php echo Helpers::e($f['categoria_padrao_nome']); ?></td>
                        <td><?php echo $brl($f['total_pago_12m']); ?></td>
                        <td><?php echo $brl($f['total_recebido_12m']); ?></td>
                        <td><?php echo !empty($f['ativo']) ? 'Ativo' : 'Desativado'; ?></td>
                        <td>
                            <div class="split-actions">
                                <a class="button-link button-link--ghost" href="/admin/financeiro/favorecidos/editar?id=<?php echo (int) $f['id']; ?>">Editar</a>
                                <details>
                                    <summary class="button-link button-link--ghost">Excluir</summary>
                                    <form method="post" action="/admin/financeiro/favorecidos/excluir" class="admin-form">
                                        <?php echo \App\Core\Csrf::field(); ?>
                                        <input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
                                        <small>Favorecido com lançamentos não é excluído: desative-o na edição.</small>
                                        <label>Justificativa <input type="text" name="justificativa" required></label>
                                        <button type="submit" class="button-link">Confirmar exclusão</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

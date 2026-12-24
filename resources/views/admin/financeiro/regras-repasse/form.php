<?php
use App\Core\Helpers;
use App\Services\RegraRepasseService;

$o = !empty($old) ? $old : array();
$r = is_array($regra) ? $regra : array();
$v = function ($campo, $padrao = '') use ($o, $r) {
    if (array_key_exists($campo, $o)) {
        return $o[$campo];
    }

    return array_key_exists($campo, $r) && $r[$campo] !== null ? $r[$campo] : $padrao;
};
$modo = (string) $v('modo', 'igual');
$ativo = !empty($o) ? !empty($o['ativo']) : (empty($r) || !empty($r['ativo']));
$linhas = array();
if (!empty($o['participante_usuario_id'])) {
    foreach ((array) $o['participante_usuario_id'] as $i => $u) {
        $linhas[] = array('usuario_id' => (int) $u, 'percentual' => isset($o['participante_percentual'][$i]) ? $o['participante_percentual'][$i] : '');
    }
} elseif (!empty($r['participantes'])) {
    foreach ($r['participantes'] as $p) {
        $linhas[] = array('usuario_id' => (int) $p['usuario_id'], 'percentual' => number_format((float) $p['percentual'], 2, ',', ''));
    }
}
while (count($linhas) < 4) {
    $linhas[] = array('usuario_id' => 0, 'percentual' => '');
}
$pctTotal = $v('percentual_total', '');
if ($pctTotal !== '' && is_numeric($pctTotal)) {
    $pctTotal = number_format((float) $pctTotal, 2, ',', '');
}
?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo empty($r) ? 'Nova regra de repasse' : 'Editar regra de repasse'; ?></h1>
        <p class="admin-page__subtitle">O percentual é sobre a base líquida do curso ou da turma na competência e nunca pode passar do teto de rateio configurado: <strong><?php echo Helpers::e(RegraRepasseService::pct($teto)); ?></strong>.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>

<form method="post" action="<?php echo empty($r) ? '/admin/financeiro/regras-repasse/criar' : '/admin/financeiro/regras-repasse/editar'; ?>" class="status-card form-grid" id="form-regra">
    <?php echo $csrfField; ?>
    <?php if (!empty($r)): ?><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><?php endif; ?>

    <label>Curso/evento
        <select name="curso_evento_id" id="regra-curso" required>
            <option value="">Selecione</option>
            <?php foreach ($cursos as $c): ?>
                <option value="<?php echo (int) $c['id']; ?>" <?php echo (int) $v('curso_evento_id', 0) === (int) $c['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($c['nome']); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Turma (opcional)
        <select name="turma_id" id="regra-turma">
            <option value="">Todas as turmas do curso</option>
            <?php foreach ($turmas as $t): ?>
                <option value="<?php echo (int) $t['id']; ?>" data-curso="<?php echo (int) $t['curso_evento_id']; ?>" <?php echo (int) $v('turma_id', 0) === (int) $t['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($t['nome']); ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <fieldset>
        <legend>Como dividir</legend>
        <?php foreach (RegraRepasseService::MODOS as $chave => $rotulo): ?>
            <label><input type="radio" name="modo" value="<?php echo $chave; ?>" <?php echo $modo === $chave ? 'checked' : ''; ?>> <?php echo Helpers::e($rotulo); ?></label>
        <?php endforeach; ?>
    </fieldset>

    <label data-modo="igual">Percentual total (%)
        <input type="text" name="percentual_total" inputmode="decimal" value="<?php echo Helpers::e((string) $pctTotal); ?>" placeholder="Ex.: 50">
    </label>

    <fieldset data-modo="por_professor">
        <legend>Professores e percentuais</legend>
        <p><small>Os professores listados recebem a parte deles mesmo que não estejam vinculados ao curso. Deixe em branco as linhas que não usar.</small></p>
        <?php foreach ($linhas as $l): ?>
            <div class="form-grid">
                <label>Professor
                    <select name="participante_usuario_id[]">
                        <option value="">—</option>
                        <?php foreach ($professores as $p): ?>
                            <option value="<?php echo (int) $p['id']; ?>" <?php echo (int) $l['usuario_id'] === (int) $p['id'] ? 'selected' : ''; ?>><?php echo Helpers::e($p['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Percentual (%) <input type="text" name="participante_percentual[]" inputmode="decimal" value="<?php echo Helpers::e((string) $l['percentual']); ?>" class="regra-pct"></label>
            </div>
        <?php endforeach; ?>
        <p aria-live="polite">Soma: <strong id="regra-soma">0%</strong> de no máximo <?php echo Helpers::e(RegraRepasseService::pct($teto)); ?></p>
    </fieldset>

    <label>Observações <textarea name="observacoes" rows="2"><?php echo Helpers::e((string) $v('observacoes', '')); ?></textarea></label>
    <label><input type="checkbox" name="ativo" value="1" <?php echo $ativo ? 'checked' : ''; ?>> Regra ativa</label>

    <div class="cta-group">
        <button type="submit" class="button-link button-link--primary">Salvar regra</button>
        <a class="button-link button-link--ghost" href="/admin/financeiro/regras-repasse">Voltar</a>
    </div>
</form>
</div>
<script>
(function () {
    var form = document.getElementById('form-regra');
    var teto = <?php echo json_encode((float) $teto); ?>;
    function numero(v) { v = String(v || '').trim().replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : n; }
    function atualizar() {
        var modo = (form.querySelector('input[name="modo"]:checked') || {}).value || 'igual';
        form.querySelectorAll('[data-modo]').forEach(function (el) { el.hidden = el.getAttribute('data-modo') !== modo; });
        var soma = 0;
        form.querySelectorAll('.regra-pct').forEach(function (el) { soma += numero(el.value); });
        var saida = document.getElementById('regra-soma');
        saida.textContent = soma.toLocaleString('pt-BR', { maximumFractionDigits: 2 }) + '%' + (soma > teto ? ' — passa do teto' : '');
    }
    function filtrarTurmas() {
        var curso = document.getElementById('regra-curso').value;
        document.querySelectorAll('#regra-turma option[data-curso]').forEach(function (op) {
            op.hidden = curso !== '' && op.getAttribute('data-curso') !== curso;
            if (op.hidden && op.selected) { op.selected = false; }
        });
    }
    form.addEventListener('input', atualizar);
    form.addEventListener('change', atualizar);
    document.getElementById('regra-curso').addEventListener('change', filtrarTurmas);
    filtrarTurmas();
    atualizar();
})();
</script>

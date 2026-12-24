<?php
$cupom = isset($form_data['cupom']) ? $form_data['cupom'] : null;
$cursosDisponiveis = isset($form_data['cursos_disponiveis']) ? $form_data['cursos_disponiveis'] : array();
$cupomCursos = isset($form_data['cupom_cursos']) ? $form_data['cupom_cursos'] : array();
$relacoes = isset($form_data['relacoes']) ? $form_data['relacoes'] : array();
$escopoSelecionado = isset($cupom['escopo']) ? $cupom['escopo'] : 'todo_site';

$relationValues = array();
foreach ($relacoes as $relacao) {
    $relationValues[$relacao['tipo_relacao']][] = $relacao['valor_relacao'];
}

$cupomCursoIdsSelecionados = array();
foreach ($cupomCursos as $cupomCurso) {
    $cupomCursoIdsSelecionados[(int) $cupomCurso['curso_id']] = true;
}

$relationText = function ($tipo) use ($relationValues) {
    if (empty($relationValues[$tipo])) {
        return '';
    }

    return implode(', ', $relationValues[$tipo]);
};
?>

<?php require_once BASE_PATH . '/resources/views/backoffice/_form.php'; ?>
<?php $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="admin-page__subtitle">Cadastro e edição de cupons com regras e restrições.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>

<form method="post" action="<?php echo htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8'); ?>" class="admin-form bo-form">
    <?php if (!empty($cupom['id'])): ?>
        <input type="hidden" name="id" value="<?php echo (int) $cupom['id']; ?>">
    <?php endif; ?>

    <div class="bo-form__principal">
        <?php bo_secao_abrir(1, 'O cupom'); ?>
            <label>Código
                <input type="text" name="codigo" value="<?php echo $e($cupom['codigo'] ?? ''); ?>">
            </label>
            <label>Nome
                <input type="text" name="nome" value="<?php echo $e($cupom['nome'] ?? ''); ?>">
            </label>
            <label class="bo-campo--inteiro">Descrição
                <textarea name="descricao" rows="3"><?php echo $e($cupom['descricao'] ?? ''); ?></textarea>
            </label>
            <?php bo_escolha('tipo', array('publico' => 'Público', 'privado' => 'Privado', 'usuario' => 'Usuário', 'empresa' => 'Empresa'), $cupom['tipo'] ?? 'publico', 'Tipo'); ?>
            <?php bo_escolha('status', array('rascunho' => 'Rascunho', 'ativo' => 'Ativo', 'inativo' => 'Inativo', 'expirado' => 'Expirado'), $cupom['status'] ?? 'rascunho', 'Status', array(
                'tons' => array('ativo' => 'verde', 'inativo' => 'vermelho', 'expirado' => 'vermelho'),
            )); ?>
        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(2, 'Desconto e limites'); ?>
            <?php bo_escolha('desconto_tipo', array('percentual' => 'Percentual', 'valor' => 'Valor'), $cupom['desconto_tipo'] ?? 'percentual', 'Tipo de desconto'); ?>
            <label>Valor do desconto
                <input type="number" step="0.01" min="0" name="valor_desconto" value="<?php echo $e($cupom['valor_desconto'] ?? '0.00'); ?>">
            </label>
            <label>Quantidade mínima de vagas
                <input type="number" min="0" name="quantidade_minima_vagas" value="<?php echo $e($cupom['quantidade_minima_vagas'] ?? ''); ?>">
            </label>
            <label>Limite total de usos
                <input type="number" min="0" name="limite_total_usos" value="<?php echo $e($cupom['limite_total_usos'] ?? ''); ?>">
            </label>
            <label>Limite por usuário
                <input type="number" min="0" name="limite_por_usuario" value="<?php echo $e($cupom['limite_por_usuario'] ?? ''); ?>">
            </label>
            <label>Data de início
                <input type="datetime-local" name="data_inicio" value="<?php echo $e(isset($cupom['data_inicio']) && $cupom['data_inicio'] ? date('Y-m-d\TH:i', strtotime($cupom['data_inicio'])) : ''); ?>">
            </label>
            <label>Data de fim
                <input type="datetime-local" name="data_fim" value="<?php echo $e(isset($cupom['data_fim']) && $cupom['data_fim'] ? date('Y-m-d\TH:i', strtotime($cupom['data_fim'])) : ''); ?>">
            </label>
        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(3, 'Onde vale'); ?>
            <?php bo_escolha('escopo', array('todo_site' => 'Todo o site', 'cursos_especificos' => 'Cursos específicos'), $escopoSelecionado, 'Validade do cupom'); ?>
            <div class="bo-campo--inteiro admin-cupons__cursos-bloco" data-admin-cupons-cursos <?php echo $escopoSelecionado === 'cursos_especificos' ? '' : 'hidden'; ?>>
                <span class="bo-campo__rotulo">Cursos disponíveis</span>
                <p class="admin-page__subtitle">Selecione um ou mais cursos ativos ou em rascunho para este cupom.</p>
                <?php if (!empty($cursosDisponiveis)): ?>
                    <div class="permission-grid admin-cupons__curso-grid">
                        <?php foreach ($cursosDisponiveis as $curso): ?>
                            <label class="checkbox">
                                <input type="checkbox" name="cupom_curso_ids[]" value="<?php echo (int) $curso['id']; ?>" <?php echo !empty($cupomCursoIdsSelecionados[(int) $curso['id']]) ? 'checked' : ''; ?>>
                                <span>
                                    <?php echo $e($curso['nome']); ?><br>
                                    <small>#<?php echo (int) $curso['id']; ?> | <?php echo $e($curso['status']); ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Nenhum curso ativo ou em rascunho disponível para vincular.</p>
                <?php endif; ?>
            </div>
            <label class="bo-campo--inteiro">Link promocional
                <input type="text" name="link_promocional" value="<?php echo $e($cupom['link_promocional'] ?? ''); ?>">
            </label>
        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(4, 'Restrições', 'Em branco, o cupom vale para todos.'); ?>
            <label>Usuários permitidos
                <textarea name="relacoes_usuarios" rows="2" placeholder="IDs ou lista separada por vírgula"><?php echo $e($relationText('usuario')); ?></textarea>
            </label>
            <label>Empresas permitidas
                <textarea name="relacoes_empresas" rows="2" placeholder="Identificadores separados por vírgula"><?php echo $e($relationText('empresa')); ?></textarea>
            </label>
            <label>Perfis permitidos
                <textarea name="relacoes_perfis" rows="2" placeholder="Slugs separados por vírgula"><?php echo $e($relationText('perfil')); ?></textarea>
            </label>
            <label>Tipos de curso permitidos
                <textarea name="relacoes_tipos_curso" rows="2" placeholder="curso, evento"><?php echo $e($relationText('tipo_curso')); ?></textarea>
            </label>
            <label>Cidades permitidas
                <textarea name="relacoes_cidades" rows="2" placeholder="Nomes separados por vírgula"><?php echo $e($relationText('cidade')); ?></textarea>
            </label>
            <label>Estados permitidos
                <textarea name="relacoes_estados" rows="2" placeholder="UFs separados por vírgula"><?php echo $e($relationText('estado')); ?></textarea>
            </label>
        <?php bo_secao_fechar(); ?>
    </div>

    <aside class="bo-form__lado">
        <div class="bo-postit">
            <b>Dica</b>
            Cupom não vale para curso em promoção. Deixe em <em>Rascunho</em> enquanto monta e só mude para <em>Ativo</em> quando estiver pronto.
        </div>
    </aside>

    <?php $cancel_url = '/admin/cupons'; ?>
    <?php $showSaveAsCopy = !empty($cupom['id']); ?>
    <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
</form>

</div>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="escopo"]');
    var blocoCursos = document.querySelector('[data-admin-cupons-cursos]');

    if (!radios.length || !blocoCursos) {
        return;
    }

    function atualizarVisibilidade() {
        var escopoSelecionado = document.querySelector('input[name="escopo"]:checked');
        if (!escopoSelecionado) {
            blocoCursos.hidden = true;
            return;
        }

        blocoCursos.hidden = escopoSelecionado.value !== 'cursos_especificos';
    }

    for (var index = 0; index < radios.length; index++) {
        radios[index].addEventListener('change', atualizarVisibilidade);
    }

    atualizarVisibilidade();
})();
</script>


<?php use App\Core\Helpers; ?>
<?php require_once BASE_PATH . '/resources/views/backoffice/_form.php'; ?>

<?php
$formData = isset($form_data) && is_array($form_data) ? $form_data : array();
$curso = isset($formData['curso']) && is_array($formData['curso']) ? $formData['curso'] : array();
$old = isset($oldInput) && is_array($oldInput) ? $oldInput : array();

$categorias = isset($formData['categorias']) && is_array($formData['categorias']) ? $formData['categorias'] : array();
$professores = isset($formData['professores']) && is_array($formData['professores']) ? $formData['professores'] : array();
$professoresResponsaveisIds = isset($formData['professores_responsaveis_ids']) ? (array) $formData['professores_responsaveis_ids'] : array();
$professoresResponsaveisIdsSelecionados = array_map('intval', $professoresResponsaveisIds);
$thumbnailsDisponiveis = isset($formData['thumbnails_disponiveis']) && is_array($formData['thumbnails_disponiveis']) ? $formData['thumbnails_disponiveis'] : array();

$value = function ($key, $default = '') use ($old, $curso) {
    if (array_key_exists($key, $old)) {
        return $old[$key];
    }

    if (array_key_exists($key, $curso)) {
        return $curso[$key];
    }

    return $default;
};

$checked = function ($key, $default = 0) use ($value) {
    $valor = $value($key, $default);
    return ((string) $valor === '1' || $valor === 1 || $valor === true) ? 'checked' : '';
};

$conteudoProgramaticoTipo = (string) $value('conteudo_programatico_tipo', 'texto');
if ($conteudoProgramaticoTipo === '') {
    $conteudoProgramaticoTipo = 'texto';
}

$modulosExistentes = array();
$modulosJson = (string) $value('conteudo_programatico_modulos', '');
if (trim($modulosJson) !== '') {
    $decoded = json_decode($modulosJson, true);
    if (is_array($decoded)) {
        foreach ($decoded as $modulo) {
            if (!is_array($modulo)) continue;
            $titulo = trim((string) ($modulo['titulo'] ?? ''));
            $itens = isset($modulo['itens']) && is_array($modulo['itens']) ? $modulo['itens'] : array();
            $itensTxt = array();
            foreach ($itens as $item) {
                $item = trim((string) $item);
                if ($item === '') continue;
                $itensTxt[] = $item;
            }
            if ($titulo === '' && empty($itensTxt)) continue;
            $modulosExistentes[] = array(
                'titulo' => $titulo,
                'itens' => implode("\n", $itensTxt),
            );
        }
    }
}
if (empty($modulosExistentes)) {
    $modulosExistentes[] = array('titulo' => '', 'itens' => '');
}
?>

<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($title); ?></h1>
        <p class="admin-page__subtitle">Cadastro e manutenção de cursos e eventos.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>
<?php require BASE_PATH . '/resources/views/auth/_success.php'; ?>
<?php $cursoIdAlerta = isset($curso['id']) ? (int) $curso['id'] : 0; require BASE_PATH . '/resources/views/admin/cursos/_alerta_revisao.php'; ?>

<form method="post" action="<?php echo Helpers::e($action_url); ?>" class="admin-form bo-form" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo (int) $value('id', 0); ?>">
        <div class="bo-form__principal">
        <?php bo_secao_abrir(1, 'Identificação'); ?>
        <label>Nome<input type="text" name="nome" value="<?php echo Helpers::e((string) $value('nome', '')); ?>" required></label>
        <label>Slug<input type="text" name="slug" value="<?php echo Helpers::e((string) $value('slug', '')); ?>"></label>
        <label>
            Categoria
            <select name="categoria_id">
                <option value="">Sem categoria</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?php echo (int) $categoria['id']; ?>" <?php echo ((string) $value('categoria_id', '') !== '' && (int) $value('categoria_id', 0) === (int) $categoria['id']) ? 'selected' : ''; ?>>
                        <?php echo Helpers::e($categoria['nome']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Professores responsáveis
            <select name="professores_responsaveis_usuario_ids[]" multiple size="6">
                <?php foreach ($professores as $professor): ?>
                    <option value="<?php echo (int) $professor['id']; ?>" <?php echo in_array((int) $professor['id'], $professoresResponsaveisIdsSelecionados, true) ? 'selected' : ''; ?>>
                        <?php echo Helpers::e($professor['nome']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="muted" style="display:block;margin-top:6px;">Segure Ctrl ou Cmd para selecionar mais de um professor.</small>
        </label>
        <?php bo_escolha('tipo', array('curso' => 'Curso', 'evento' => 'Evento'), (string) $value('tipo', 'curso'), 'Tipo'); ?>
        <label>
            Modalidade
            <select name="modalidade">
                <?php foreach (isset($formData['modalidades']) && is_array($formData['modalidades']) ? $formData['modalidades'] : array() as $modalidade): ?>
                    <option value="<?php echo Helpers::e($modalidade); ?>" <?php echo ($value('modalidade', 'presencial') === $modalidade) ? 'selected' : ''; ?>>
                        <?php echo Helpers::e(Helpers::modalidadeCurso($modalidade)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(2, 'Imagem'); ?>
        <label>
            Thumbnail (URL ou caminho)
            <input type="text" name="thumbnail" value="<?php echo Helpers::e((string) $value('thumbnail', '')); ?>">
        </label>
        <label>
            Escolher thumbnail da pasta
            <select name="thumbnail_existente">
                <option value="">Manter ou usar o campo acima</option>
                <?php foreach ($thumbnailsDisponiveis as $thumbnailPath): ?>
                    <option value="<?php echo Helpers::e($thumbnailPath); ?>" <?php echo ($value('thumbnail', '') === $thumbnailPath) ? 'selected' : ''; ?>>
                        <?php echo Helpers::e($thumbnailPath); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Enviar nova thumbnail
            <input type="file" name="thumbnail_upload" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(3, 'Valores'); ?>
        <label>
            Valor
            <input id="curso-valor" type="number" step="0.01" min="0" name="valor" value="<?php echo Helpers::e((string) $value('valor', '0.00')); ?>">
        </label>
        <label>
            Valor promocional (opcional)
            <input id="curso-valor-promocional" type="number" step="0.01" min="0" name="valor_promocional" value="<?php echo Helpers::e((string) $value('valor_promocional', '')); ?>">
            <small class="muted" id="curso-preview-desconto" style="display:block;margin-top:6px;"></small>
            <small class="muted" style="display:block;margin-top:6px;">Deixe em branco para manter o valor atual. Se informar um valor promocional válido, a promoção será aplicada automaticamente.</small>
        </label>
        <label>
            Carga horária
            <input type="number" name="carga_horaria" min="0" value="<?php echo Helpers::e((string) $value('carga_horaria', '')); ?>">
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(4, 'Descritivo do curso'); ?>
        <label class="full bo-campo--inteiro">
            Descrição curta
            <textarea name="descricao_curta" rows="3"><?php echo Helpers::e((string) $value('descricao_curta', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Descritivo do curso
            <textarea name="descricao_completa" rows="6"><?php echo Helpers::e((string) $value('descricao_completa', '')); ?></textarea>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(5, 'Objetivos'); ?>
        <label class="full bo-campo--inteiro">
            Objetivo geral (opcional)
            <textarea name="objetivo_geral" rows="3"><?php echo Helpers::e((string) $value('objetivo_geral', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Objetivos específicos (opcional)
            <small class="muted" style="display:block;margin-bottom:6px;">Informe um objetivo por linha. Cada linha poderá virar um item na página pública.</small>
            <textarea name="objetivos_especificos" rows="4"><?php echo Helpers::e((string) $value('objetivos_especificos', '')); ?></textarea>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(6, 'Público e pré-requisitos'); ?>
        <label class="full bo-campo--inteiro">
            Público-alvo (opcional)
            <textarea name="publico_alvo" rows="3"><?php echo Helpers::e((string) $value('publico_alvo', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Pré-requisitos — texto base (opcional)
            <textarea name="pre_requisitos_texto" rows="3"><?php echo Helpers::e((string) $value('pre_requisitos_texto', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Pré-requisitos — itens (opcional)
            <small class="muted" style="display:block;margin-bottom:6px;">Informe um item por linha. Cada linha poderá virar um item na página pública.</small>
            <textarea name="pre_requisitos_itens" rows="4"><?php echo Helpers::e((string) $value('pre_requisitos_itens', '')); ?></textarea>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(7, 'Ementa'); ?>
        <label class="full bo-campo--inteiro">
            Ementa (opcional)
            <textarea name="ementa" rows="4"><?php echo Helpers::e((string) $value('ementa', '')); ?></textarea>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(8, 'Conteúdo programático'); ?>
        <label>
            Formato do conteúdo programático
            <select name="conteudo_programatico_tipo" id="conteudo-programatico-tipo">
                <option value="texto" <?php echo $conteudoProgramaticoTipo === 'texto' ? 'selected' : ''; ?>>Texto simples</option>
                <option value="html" <?php echo $conteudoProgramaticoTipo === 'html' ? 'selected' : ''; ?>>HTML controlado</option>
                <option value="modulos" <?php echo $conteudoProgramaticoTipo === 'modulos' ? 'selected' : ''; ?>>Ordenado por módulos</option>
            </select>
        </label>

        <div class="full bo-campo--inteiro" id="conteudo-programatico-texto-wrap">
            <label class="full bo-campo--inteiro">
                Conteúdo programático (texto/HTML)
                <small class="muted" style="display:block;margin-bottom:6px;">No modo HTML, use apenas tags seguras (sem scripts/iframes).</small>
                <textarea name="conteudo_programatico_texto" rows="6"><?php echo Helpers::e((string) $value('conteudo_programatico_texto', '')); ?></textarea>
            </label>
        </div>

        <div class="full bo-campo--inteiro" id="conteudo-programatico-modulos-wrap">
            <div class="muted" style="margin-bottom:8px;">Cadastre módulos com título e itens (um item por linha). Se o JavaScript falhar, você ainda pode preencher os módulos já exibidos abaixo.</div>
            <div id="conteudo-programatico-modulos-lista">
                <?php foreach ($modulosExistentes as $idx => $modulo): ?>
                    <div class="status-card" style="margin:12px 0;padding:12px;">
                        <label class="full bo-campo--inteiro">
                            Título do módulo
                            <input type="text" name="conteudo_programatico_modulos_titulo[]" value="<?php echo Helpers::e($modulo['titulo']); ?>">
                        </label>
                        <label class="full bo-campo--inteiro">
                            Itens do módulo (um por linha)
                            <textarea name="conteudo_programatico_modulos_itens[]" rows="4"><?php echo Helpers::e($modulo['itens']); ?></textarea>
                        </label>
                        <button type="button" class="button-link button-link--ghost" data-remover-modulo="1">Remover módulo</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button-link" id="conteudo-programatico-add-modulo">Adicionar módulo</button>
        </div>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(9, 'Metodologia, produto final e avaliação'); ?>
        <label class="full bo-campo--inteiro">
            Metodologia (opcional)
            <textarea name="metodologia" rows="4"><?php echo Helpers::e((string) $value('metodologia', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Produto final (opcional)
            <small class="muted" style="display:block;margin-bottom:6px;">Informe uma competência por linha para virar itens na página pública (opcional).</small>
            <textarea name="produto_final" rows="4"><?php echo Helpers::e((string) $value('produto_final', '')); ?></textarea>
        </label>
        <label class="full bo-campo--inteiro">
            Avaliação (opcional)
            <textarea name="avaliacao" rows="4"><?php echo Helpers::e((string) $value('avaliacao', '')); ?></textarea>
        </label>

        <?php bo_secao_fechar(); ?>

        <?php bo_secao_abrir(10, 'Publicação'); ?>
        <label>
            Ordem
            <input type="number" name="ordem" min="0" value="<?php echo Helpers::e((string) $value('ordem', 0)); ?>">
        </label>
        <?php bo_escolha('status', array('rascunho' => 'Rascunho', 'ativo' => 'Ativo', 'inativo' => 'Inativo', 'arquivado' => 'Arquivado'), (string) $value('status', 'rascunho'), 'Status', array('tons' => array('ativo' => 'verde', 'arquivado' => 'vermelho'))); ?>
        <label class="checkbox">
            <input type="hidden" name="em_promocao" value="0">
            <input type="checkbox" name="em_promocao" value="1" <?php echo $checked('em_promocao', 0); ?>>
            Em promoção
        </label>
        <label class="checkbox">
            <input type="hidden" name="destaque" value="0">
            <input type="checkbox" name="destaque" value="1" <?php echo $checked('destaque', 0); ?>>
            Destaque
        </label>
        <label class="checkbox">
            <input type="hidden" name="usar_turmas" value="0">
            <input type="checkbox" name="usar_turmas" value="1" <?php echo $checked('usar_turmas', 0); ?>>
            Usar turmas/edições
        </label>
        <?php bo_secao_fechar(); ?>
        </div>

        <aside class="bo-form__lado">
            <div class="bo-postit">
                <b>Dica</b>
                Só cursos <em>Ativos</em> aparecem no site. Com <em>Usar turmas/edições</em> ligado, a venda passa a ser por turma: crie ao menos uma turma aberta.
            </div>
        </aside>

        <?php $cancel_url = '/admin/cursos'; ?>
        <?php $showSaveAsCopy = (int) $value('id', 0) > 0; ?>
        <?php require BASE_PATH . '/resources/views/admin/partials/form-actions.php'; ?>
    </form>
</div>

<script>
(function () {
    var campoValor = document.getElementById('curso-valor');
    var campoValorPromocional = document.getElementById('curso-valor-promocional');
    var preview = document.getElementById('curso-preview-desconto');

    function formatarBR(valor) {
        try {
            return valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } catch (e) {
            return String(valor);
        }
    }

    function atualizarPreviewDesconto() {
        if (!campoValor || !campoValorPromocional || !preview) return;

        var v = parseFloat(campoValor.value || '0');
        var vp = campoValorPromocional.value === '' ? NaN : parseFloat(campoValorPromocional.value || '0');

        if (!isFinite(v) || !isFinite(vp) || v <= 0 || vp < 0 || vp >= v) {
            preview.textContent = '';
            return;
        }

        var descontoValor = v - vp;
        var descontoPerc = (descontoValor / v) * 100;
        preview.textContent = 'De R$ ' + formatarBR(v) + ' por R$ ' + formatarBR(vp) + ' — desconto de R$ ' + formatarBR(descontoValor) + ' (' + Math.round(descontoPerc) + '%).';
    }

    if (campoValor) campoValor.addEventListener('input', atualizarPreviewDesconto);
    if (campoValorPromocional) campoValorPromocional.addEventListener('input', atualizarPreviewDesconto);
    atualizarPreviewDesconto();

    var tipoSelect = document.getElementById('conteudo-programatico-tipo');
    var wrapTexto = document.getElementById('conteudo-programatico-texto-wrap');
    var wrapModulos = document.getElementById('conteudo-programatico-modulos-wrap');

    function syncConteudoProgramatico() {
        if (!tipoSelect || !wrapTexto || !wrapModulos) return;
        if (tipoSelect.value === 'modulos') {
            wrapTexto.style.display = 'none';
            wrapModulos.style.display = '';
            return;
        }
        wrapTexto.style.display = '';
        wrapModulos.style.display = 'none';
    }

    if (tipoSelect) {
        tipoSelect.addEventListener('change', syncConteudoProgramatico);
        syncConteudoProgramatico();
    }

    var addBtn = document.getElementById('conteudo-programatico-add-modulo');
    var lista = document.getElementById('conteudo-programatico-modulos-lista');

    function bindRemover(btn) {
        btn.addEventListener('click', function () {
            var card = btn.closest ? btn.closest('.status-card') : null;
            if (!card) return;
            if (lista && lista.children.length <= 1) {
                var titulo = card.querySelector('input[name=\"conteudo_programatico_modulos_titulo[]\"]');
                var itens = card.querySelector('textarea[name=\"conteudo_programatico_modulos_itens[]\"]');
                if (titulo) titulo.value = '';
                if (itens) itens.value = '';
                return;
            }
            card.parentNode.removeChild(card);
        });
    }

    if (lista) {
        var removerBtns = lista.querySelectorAll('button[data-remover-modulo=\"1\"]');
        for (var i = 0; i < removerBtns.length; i++) bindRemover(removerBtns[i]);
    }

    if (addBtn && lista) {
        addBtn.addEventListener('click', function () {
            var wrapper = document.createElement('div');
            wrapper.className = 'status-card';
            wrapper.style.margin = '12px 0';
            wrapper.style.padding = '12px';
            wrapper.innerHTML =
                '<label class=\"full\">Título do módulo' +
                '<input type=\"text\" name=\"conteudo_programatico_modulos_titulo[]\" value=\"\">' +
                '</label>' +
                '<label class=\"full\">Itens do módulo (um por linha)' +
                '<textarea name=\"conteudo_programatico_modulos_itens[]\" rows=\"4\"></textarea>' +
                '</label>' +
                '<button type=\"button\" class=\"button-link button-link--ghost\" data-remover-modulo=\"1\">Remover módulo</button>';
            lista.appendChild(wrapper);
            var btn = wrapper.querySelector('button[data-remover-modulo=\"1\"]');
            if (btn) bindRemover(btn);
        });
    }
})();
</script>

<?php
/**
 * Componentes de apresentação do formulário em seções (backoffice caderno).
 * Só mudam a aparência: os nomes dos campos e as regras continuam os mesmos.
 *
 *   <?php require_once BASE_PATH . '/resources/views/backoffice/_form.php'; ?>
 *   <?php bo_secao_abrir(1, 'O quê'); ?> ...campos... <?php bo_secao_fechar(); ?>
 *   <?php bo_escolha('tipo', array('despesa' => 'Despesa', 'receita' => 'Receita'), $tipo, 'Tipo'); ?>
 *
 * A barra de ações fixa vem do partial admin/partials/form-actions.php
 * (classe bo-barra) e vale para todos os formulários do admin.
 */

if (!function_exists('bo_secao_abrir')) {
    function bo_secao_abrir($numero, $titulo, $ajuda = '')
    {
        echo '<fieldset class="bo-secao">';
        echo '<legend class="bo-secao__titulo"><span class="bo-secao__num" aria-hidden="true">' . (int) $numero . '</span>'
            . htmlspecialchars((string) $titulo, ENT_QUOTES, 'UTF-8') . '</legend>';
        if ((string) $ajuda !== '') {
            echo '<p class="bo-secao__ajuda">' . htmlspecialchars((string) $ajuda, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        echo '<div class="bo-secao__campos">';
    }
}

if (!function_exists('bo_secao_fechar')) {
    function bo_secao_fechar()
    {
        echo '</div></fieldset>';
    }
}

if (!function_exists('bo_escolha')) {
    /**
     * Botões de escolha (rádios estilizados): funcionam sem JavaScript e com
     * teclado (setas trocam a opção, como qualquer grupo de rádios).
     *
     * @param array $opcoes valor => rótulo
     * @param array $extra  'id' (prefixo dos ids), 'tons' (valor => verde|vermelho|tinta), 'classe'
     */
    function bo_escolha($nome, array $opcoes, $valor, $rotulo, array $extra = array())
    {
        $prefixo = isset($extra['id']) ? (string) $extra['id'] : 'bo-escolha-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $nome);
        $tons = isset($extra['tons']) ? $extra['tons'] : array();
        $classe = isset($extra['classe']) ? ' ' . (string) $extra['classe'] : '';
        $atributos = isset($extra['atributos']) ? ' ' . (string) $extra['atributos'] : '';
        echo '<div class="bo-campo' . $classe . '"' . $atributos . '>';
        echo '<span class="bo-campo__rotulo" id="' . htmlspecialchars($prefixo, ENT_QUOTES, 'UTF-8') . '-rotulo">' . htmlspecialchars((string) $rotulo, ENT_QUOTES, 'UTF-8') . '</span>';
        echo '<div class="bo-escolha" role="radiogroup" aria-labelledby="' . htmlspecialchars($prefixo, ENT_QUOTES, 'UTF-8') . '-rotulo">';
        foreach ($opcoes as $v => $r) {
            $id = $prefixo . '-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $v);
            $tom = isset($tons[$v]) ? ' bo-escolha--' . $tons[$v] : '';
            echo '<label class="bo-escolha__op' . $tom . '" for="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '">'
                . '<input type="radio" name="' . htmlspecialchars((string) $nome, ENT_QUOTES, 'UTF-8') . '" id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8')
                . '" value="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '"' . ((string) $v === (string) $valor ? ' checked' : '') . '>'
                . '<span>' . htmlspecialchars((string) $r, ENT_QUOTES, 'UTF-8') . '</span></label>';
        }
        echo '</div></div>';
    }
}

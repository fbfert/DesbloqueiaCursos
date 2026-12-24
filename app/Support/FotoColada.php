<?php

namespace App\Support;

use App\Core\Helpers;

/**
 * Capa de curso como "foto colada" no backoffice caderno.
 *
 * A imagem é a mesma do site (cursos_eventos.thumbnail). Sem imagem, mostra
 * um quadro de papel com a inicial do curso — nunca uma foto inventada.
 */
class FotoColada
{
    public static function html($thumbnail, $nome, $tamanho = 46)
    {
        $thumbnail = trim((string) $thumbnail);
        $nome = trim((string) $nome);
        $tam = max(24, min(120, (int) $tamanho));
        $estilo = ' style="width:' . $tam . 'px;height:' . $tam . 'px"';

        if ($thumbnail !== '' && preg_match('#^(/(?!/)|https?://)#i', $thumbnail)) {
            return '<span class="bo-foto"' . $estilo . ' aria-hidden="true"><img src="' . Helpers::e($thumbnail)
                . '" alt="" loading="lazy" decoding="async"></span>';
        }

        $inicial = $nome !== '' ? mb_strtoupper(mb_substr($nome, 0, 1)) : '?';

        return '<span class="bo-foto bo-foto--vazia"' . $estilo . ' aria-hidden="true">' . Helpers::e($inicial) . '</span>';
    }
}

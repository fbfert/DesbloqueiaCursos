<?php

/**
 * Manual do admin: leitor de Markdown e registro de capítulos.
 * Não usa banco.
 *
 *   php tests/Unit/admin_manual.php
 */

require_once __DIR__ . '/_bootstrap.php';
require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

use App\Support\ManualAdmin;
use App\Support\MarkdownSimples;

$md = new MarkdownSimples();

describe('Blocos');

it('separa título, sumário e corpo', function () use ($md) {
    $r = $md->converter("# Cursos\n\nResumo do capítulo.\n\n## Como cadastrar\n\nTexto.\n\n### Preço e promoção\n\nMais.");
    expect($r['titulo'])->toBe('Cursos');
    expect(strpos($r['html'], '<h1'))->toBeFalse();
    expect($r['sumario'][0]['id'])->toBe('como-cadastrar');
    expect($r['sumario'][1]['id'])->toBe('preco-e-promocao');
    expect($r['sumario'][1]['nivel'])->toBe(3);
    expect($r['html'])->toContain('<h2 id="como-cadastrar">Como cadastrar</h2>');
});

it('ids repetidos ganham sufixo', function () use ($md) {
    $r = $md->converter("## Passos\n\n## Passos");
    expect($r['sumario'][1]['id'])->toBe('passos-2');
});

it('listas numeradas e com marcador', function () use ($md) {
    $r = $md->converter("1. Abra a tela\n2. Clique em Salvar\n\n- um\n- dois\n  continuação");
    expect($r['html'])->toContain('<ol><li>Abra a tela</li><li>Clique em Salvar</li></ol>');
    expect($r['html'])->toContain('<ul><li>um</li><li>dois continuação</li></ul>');
});

it('parágrafo junta linhas seguidas', function () use ($md) {
    $r = $md->converter("linha um\nlinha dois");
    expect($r['html'])->toBe('<p>linha um linha dois</p>');
});

it('tabela com cabeçalho', function () use ($md) {
    $r = $md->converter("| Campo | O que é |\n|---|---|\n| Valor | em reais |");
    expect($r['html'])->toContain('<thead><tr><th>Campo</th><th>O que é</th></tr></thead>');
    expect($r['html'])->toContain('<td>Valor</td><td>em reais</td>');
});

it('aviso pelo tipo', function () use ($md) {
    $r = $md->converter("> **Atenção:** a exclusão pede justificativa.");
    expect($r['html'])->toContain('<aside class="manual-aviso manual-aviso--atencao"><strong>Atenção:</strong> a exclusão pede justificativa.</aside>');
    $r = $md->converter("> **Dica:** use a busca.");
    expect($r['html'])->toContain('manual-aviso--dica');
});

describe('Inline e segurança');

it('negrito, itálico e código', function () use ($md) {
    expect($md->inline('**forte** e *leve* e `R$ 10`'))->toBe('<strong>forte</strong> e <em>leve</em> e <code>R$ 10</code>');
});

it('código não recebe formatação', function () use ($md) {
    expect($md->inline('`**x**`'))->toBe('<code>**x**</code>');
});

it('escapa HTML', function () use ($md) {
    $r = $md->converter('<script>alert(1)</script> & <b>x</b>');
    expect(strpos($r['html'], '<script'))->toBeFalse();
    expect($r['html'])->toContain('&lt;script&gt;');
    expect($r['html'])->toContain('&amp;');
});

it('link interno, âncora e https', function () use ($md) {
    expect($md->inline('[Lançamentos](/admin/financeiro/lancamentos)'))->toBe('<a href="/admin/financeiro/lancamentos">Lançamentos</a>');
    expect($md->inline('[topo](#inicio)'))->toBe('<a href="#inicio">topo</a>');
    expect($md->inline('[site](https://exemplo.com)'))->toContain('target="_blank"');
});

it('recusa javascript, data, // e http', function () use ($md) {
    expect($md->inline('[x](javascript:alert(1))'))->toBe('x');
    expect($md->inline('[x](data:text/html,oi)'))->toBe('x');
    expect($md->inline('[x](//mal.com)'))->toBe('x');
    expect($md->inline('[x](http://mal.com)'))->toBe('x');
});

it('aspas no texto do link não escapam do atributo', function () use ($md) {
    $h = $md->inline('[a"b](/admin?x="onload)');
    expect(strpos($h, '"onload'))->toBeFalse();
});

it('texto puro para busca', function () use ($md) {
    $r = $md->converter("# T\n\n**Abra** a [tela](/admin) e `clique`.\n\n| a | b |");
    expect($r['texto'])->toBe('T Abra a tela e clique. a b');
});

describe('Registro de capítulos');

it('capítulo pela rota, prefixo mais longo', function () {
    expect(ManualAdmin::capituloDaRota('/admin/financeiro/lancamentos'))->toBe('financeiro');
    expect(ManualAdmin::capituloDaRota('/admin/financeiro/repasses/12'))->toBe('repasses');
    expect(ManualAdmin::capituloDaRota('/admin/area-curso/conteudo/quiz/perguntas?id=3'))->toBe('avaliacoes');
    expect(ManualAdmin::capituloDaRota('/admin/area-curso/modulos'))->toBe('area-curso');
    expect(ManualAdmin::capituloDaRota('/admin/cursos/5/editar'))->toBe('cursos');
});

it('respeita fronteira de segmento e cai no padrão', function () {
    expect(ManualAdmin::capituloDaRota('/admin/cursos-antigos'))->toBe('primeiros-passos');
    expect(ManualAdmin::capituloDaRota('/admin/qualquer-coisa'))->toBe('primeiros-passos');
    expect(ManualAdmin::capituloDaRota('/admin'))->toBe('primeiros-passos');
});

it('todo capítulo registrado tem arquivo e título', function () {
    foreach (ManualAdmin::capitulos() as $slug => $c) {
        expect(is_readable(ManualAdmin::arquivo($slug)))->toBeTrue();
        expect($c['titulo'] !== '')->toBeTrue();
    }
});

it('existe() recusa slug desconhecido ou com caminho', function () {
    expect(ManualAdmin::existe('financeiro'))->toBeTrue();
    expect(ManualAdmin::existe('../.env'))->toBeFalse();
    expect(ManualAdmin::existe(array()))->toBeFalse();
});

exit(testes_resumo());

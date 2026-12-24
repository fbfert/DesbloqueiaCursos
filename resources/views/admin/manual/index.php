<?php
use App\Core\Helpers;

$capitulos = isset($capitulos) && is_array($capitulos) ? $capitulos : array();
?>
<link rel="stylesheet" href="/assets/css/admin-manual.css?v=<?php echo is_file(BASE_PATH . '/assets/css/admin-manual.css') ? (int) filemtime(BASE_PATH . '/assets/css/admin-manual.css') : 0; ?>">
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title">Manual do admin</h1>
        <p class="admin-page__subtitle">Como usar cada área do painel administrativo. Em qualquer tela, o botão <strong>Manual</strong> no topo abre o capítulo daquela tela.</p>
    </div>
</section>

<?php require BASE_PATH . '/resources/views/auth/_errors.php'; ?>

<div class="manual-busca" role="search">
    <label for="manual-busca-campo">Buscar no manual</label>
    <input type="search" id="manual-busca-campo" placeholder="Buscar no manual (ex.: cupom, despesa, certificado)" autocomplete="off">
    <small id="manual-busca-total" aria-live="polite"></small>
</div>

<ul class="manual-grade" id="manual-grade">
    <?php foreach ($capitulos as $c): ?>
        <li class="manual-cartao" data-texto="<?php echo Helpers::e($c['titulo'] . ' ' . $c['texto']); ?>">
            <a href="/admin/manual/<?php echo Helpers::e($c['slug']); ?>">
                <strong><?php echo Helpers::e($c['titulo']); ?></strong>
                <p><?php echo Helpers::e($c['resumo']); ?></p>
                <p class="manual-trecho" hidden></p>
                <?php if (empty($c['tem_acesso'])): ?><span class="manual-selo">Sua conta não acessa esta área</span><?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
<p class="manual-vazio" id="manual-vazio" hidden>Nada encontrado. Tente outra palavra.</p>
</div>

<script>
(function () {
    var campo = document.getElementById('manual-busca-campo');
    var total = document.getElementById('manual-busca-total');
    var vazio = document.getElementById('manual-vazio');
    var cartoes = Array.prototype.slice.call(document.querySelectorAll('#manual-grade .manual-cartao'));
    if (!campo) { return; }

    function semAcento(s) {
        return s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s;
    }
    var textos = cartoes.map(function (li) { return li.getAttribute('data-texto') || ''; });
    var normais = textos.map(function (t) { return semAcento(t.toLowerCase()); });

    function escapar(s) {
        return s.replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; });
    }

    function trecho(texto, normal, termo) {
        var i = normal.indexOf(termo);
        if (i < 0) { return ''; }
        var ini = Math.max(0, i - 70), fim = Math.min(texto.length, i + termo.length + 90);
        var antes = escapar(texto.slice(ini, i));
        var achado = escapar(texto.slice(i, i + termo.length));
        var depois = escapar(texto.slice(i + termo.length, fim));
        return (ini > 0 ? '… ' : '') + antes + '<mark>' + achado + '</mark>' + depois + (fim < texto.length ? ' …' : '');
    }

    function filtrar() {
        var termos = semAcento(campo.value.toLowerCase().trim()).split(/\s+/).filter(function (t) { return t.length >= 2; });
        var visiveis = 0;
        cartoes.forEach(function (li, idx) {
            var p = li.querySelector('.manual-trecho');
            if (!termos.length) {
                li.hidden = false; p.hidden = true; visiveis++;
                return;
            }
            var ok = termos.every(function (t) { return normais[idx].indexOf(t) >= 0; });
            li.hidden = !ok;
            if (ok) {
                visiveis++;
                p.innerHTML = trecho(textos[idx], normais[idx], termos[0]);
                p.hidden = p.innerHTML === '';
            }
        });
        vazio.hidden = visiveis > 0;
        total.textContent = termos.length ? (visiveis === 1 ? '1 capítulo' : visiveis + ' capítulos') : '';
    }

    campo.addEventListener('input', filtrar);
    var q = new URLSearchParams(window.location.search).get('q');
    if (q) { campo.value = q; filtrar(); }
    campo.focus();
})();
</script>

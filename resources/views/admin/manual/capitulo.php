<?php
use App\Core\Helpers;

$capitulo = isset($capitulo) && is_array($capitulo) ? $capitulo : array();
$capitulos = isset($capitulos) && is_array($capitulos) ? $capitulos : array();
?>
<link rel="stylesheet" href="/assets/css/admin-manual.css?v=<?php echo is_file(BASE_PATH . '/assets/css/admin-manual.css') ? (int) filemtime(BASE_PATH . '/assets/css/admin-manual.css') : 0; ?>">
<div class="admin-page">
<section class="admin-page__header">
    <div>
        <h1 class="admin-page__title"><?php echo Helpers::e($capitulo['titulo']); ?></h1>
        <p class="admin-page__subtitle"><a href="/admin/manual">Manual do admin</a></p>
    </div>
    <div class="admin-page__actions">
        <a class="button-link button-link--ghost" href="/admin/manual">Buscar no manual</a>
        <button type="button" class="button-link button-link--ghost" onclick="window.print()">Imprimir</button>
    </div>
</section>

<div class="manual-layout">
    <nav class="manual-nav" aria-label="Capítulos do manual">
        <?php if (!empty($capitulo['sumario'])): ?>
            <h2>Neste capítulo</h2>
            <ul>
                <?php foreach ($capitulo['sumario'] as $s): ?>
                    <li class="nivel-<?php echo (int) $s['nivel']; ?>"><a href="#<?php echo Helpers::e($s['id']); ?>"><?php echo Helpers::e(str_replace(array('**', '`'), '', $s['texto'])); ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <h2>Capítulos</h2>
        <ul>
            <?php foreach ($capitulos as $c): ?>
                <li><a href="/admin/manual/<?php echo Helpers::e($c['slug']); ?>"<?php echo $c['slug'] === $capitulo['slug'] ? ' aria-current="page"' : ''; ?>><?php echo Helpers::e($c['titulo']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <article class="manual-artigo">
        <?php if (empty($capitulo['tem_acesso'])): ?>
            <aside class="manual-aviso manual-aviso--atencao manual-sem-acesso"><strong>Sua conta não acessa esta área.</strong> Você pode ler o capítulo, mas as telas descritas aqui só abrem para quem tem a permissão. Peça acesso a um administrador.</aside>
        <?php endif; ?>
        <?php echo $capitulo['html']; ?>
    </article>
</div>
</div>

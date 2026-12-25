<?php
use App\Core\Helpers;

/**
 * Shell do backoffice no caderno (modelo Fichário), comum a admin, revisor e
 * professor. Quem inclui monta $bo e já tem $content:
 *
 *   $bo = array(
 *       'perfil'        => 'admin' | 'revisor' | 'professor',
 *       'menu'          => NavegacaoBackoffice::menu(...),
 *       'local'         => NavegacaoBackoffice::localizar(...),
 *       'indice'        => NavegacaoBackoffice::indiceBusca(...),
 *       'inicio'        => '/admin/dashboard',
 *       'usuario_nome'  => string,
 *       'subtitulo'     => 'painel da escola',
 *       'manual_href'   => ?string,   // só admin
 *       'assistente'    => bool,      // só admin com assistente.usar
 *       'sino'          => bool,      // só admin
 *       'lembrete'      => ?array{texto, href},
 *   );
 *
 * O título de cada tela continua na própria view; aqui ficam menu, topo,
 * migalhas, divisórias e subabas.
 */
$boMenu = $bo['menu'];
$boLocal = $bo['local'];
$boAreaAtiva = null;
foreach ($boMenu as $boArea) {
    if ($boArea['chave'] === $boLocal['area']) {
        $boAreaAtiva = $boArea;
    }
}
$boNome = trim((string) $bo['usuario_nome']);
$boInicial = $boNome !== '' ? mb_strtoupper(mb_substr($boNome, 0, 1)) : 'U';
$boIcone = function ($nome, $classe = 'bo-i') {
    return '<svg class="' . $classe . '" aria-hidden="true" focusable="false"><use href="#bo-i-' . Helpers::e($nome) . '"/></svg>';
};
$boCores = array();
foreach ($boMenu as $boArea) {
    if ($boArea['grupo'] !== '' && !isset($boCores[$boArea['grupo']])) {
        $boCores[$boArea['grupo']] = $boArea['cor'];
    }
}
$boGrupoAtual = null;
?>
<?php require BASE_PATH . '/resources/views/backoffice/_icones.php'; ?>
<div class="bo" id="admin-shell" data-bo-shell="<?php echo Helpers::e($bo['perfil']); ?>">
    <aside class="bo-lado" id="bo-lado" aria-label="Menu">
        <div class="bo-marca">
            <a class="bo-logo" href="<?php echo Helpers::e($bo['inicio']); ?>" aria-label="<?php echo Helpers::e($brandName); ?>: início"><?php echo Helpers::e(mb_strtoupper(mb_substr((string) $brandName, 0, 1))); ?></a>
            <div>
                <b><?php echo Helpers::e($brandName); ?></b>
                <small><?php echo Helpers::e($bo['subtitulo']); ?></small>
            </div>
            <button type="button" class="bo-lado__fechar" id="bo-lado-fechar" aria-label="Fechar menu"><?php echo $boIcone('fechar'); ?></button>
        </div>

        <nav class="bo-nav" aria-label="Áreas">
            <?php foreach ($boMenu as $boArea): ?>
                <?php if ($boArea['grupo'] !== '' && $boArea['grupo'] !== $boGrupoAtual): ?>
                    <?php $boGrupoAtual = $boArea['grupo']; ?>
                    <p class="bo-grupo"><?php echo Helpers::e($boArea['grupo']); ?></p>
                <?php endif; ?>
                <?php $boAtiva = $boLocal['area'] === $boArea['chave']; ?>
                <a class="bo-item<?php echo $boAtiva ? ' is-ativo' : ''; ?>" href="<?php echo Helpers::e($boArea['href']); ?>"<?php echo $boAtiva ? ' aria-current="page"' : ''; ?>>
                    <?php echo $boIcone($boArea['icone']); ?>
                    <span><?php echo Helpers::e($boArea['rotulo']); ?></span>
                    <span class="bo-item__n" data-bo-contador="<?php echo Helpers::e($boArea['chave']); ?>" hidden></span>
                </a>
                <?php if ($boAtiva && count($boArea['divisorias']) > 1): ?>
                    <div class="bo-subnav">
                        <?php foreach ($boArea['divisorias'] as $boI => $boDiv): ?>
                            <a class="bo-item bo-item--sub<?php echo $boLocal['divisoria'] === $boI ? ' is-ativo' : ''; ?>" href="<?php echo Helpers::e($boDiv['href']); ?>"><?php echo Helpers::e($boDiv['rotulo']); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="bo-abas-lado" aria-hidden="true">
            <?php foreach ($boCores as $boCor): ?>
                <span class="bo-cor-<?php echo Helpers::e($boCor); ?>"></span>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($bo['lembrete'])): ?>
            <a class="bo-lembrete" href="<?php echo Helpers::e($bo['lembrete']['href']); ?>">
                <b>Lembrete:</b> <?php echo Helpers::e($bo['lembrete']['texto']); ?>
            </a>
        <?php else: ?>
            <a class="bo-lembrete" id="bo-lembrete" href="#" hidden></a>
        <?php endif; ?>
    </aside>
    <div class="bo-veu" id="bo-veu" hidden></div>

    <div class="bo-main">
        <header class="bo-topo">
            <button type="button" class="bo-topo__menu" id="admin-menu-toggle" aria-controls="bo-lado" aria-expanded="false" aria-label="Abrir menu"><?php echo $boIcone('menu'); ?></button>
            <button type="button" class="bo-busca" id="bo-busca-abrir" aria-haspopup="dialog" hidden>
                <?php echo $boIcone('busca'); ?>
                <span>Buscar tela<?php echo $bo['perfil'] === 'admin' ? ', pedido, aluno…' : '…'; ?></span>
                <kbd>Ctrl K</kbd>
            </button>
            <div class="bo-topo__acoes">
                <?php if (!empty($bo['manual_href'])): ?>
                    <a class="bo-btn" href="<?php echo Helpers::e($bo['manual_href']); ?>" title="Abrir o manual desta tela"><?php echo $boIcone('manual'); ?><span>Manual</span></a>
                <?php endif; ?>
                <?php if (!empty($bo['assistente'])): ?>
                    <button type="button" class="bo-btn bo-btn--laranja assistente-botao" id="assistente-botao" aria-controls="assistente-painel" aria-expanded="false"><?php echo $boIcone('norminha'); ?><span>Assistente</span></button>
                <?php endif; ?>
                <?php if (!empty($bo['sino'])): ?>
                    <div class="bo-sino" id="bo-sino" hidden>
                        <button type="button" class="bo-btn bo-btn--icone" id="bo-sino-botao" aria-expanded="false" aria-controls="bo-sino-lista" aria-label="Pendências">
                            <?php echo $boIcone('sino'); ?><span class="bo-sino__n" id="bo-sino-n" hidden></span>
                        </button>
                        <div class="bo-sino__lista" id="bo-sino-lista" hidden></div>
                    </div>
                <?php endif; ?>
                <details class="bo-conta">
                    <summary aria-label="Conta de <?php echo Helpers::e($boNome); ?>">
                        <span class="bo-conta__nome"><?php echo Helpers::e($boNome); ?></span>
                        <span class="bo-avatar" aria-hidden="true"><?php echo Helpers::e($boInicial); ?></span>
                    </summary>
                    <div class="bo-conta__menu">
                        <a href="/v2/minha-conta"><?php echo $boIcone('chave'); ?>Minha conta</a>
                        <a href="/"><?php echo $boIcone('portal'); ?>Ver o site</a>
                        <a href="/logout"><?php echo $boIcone('sair'); ?>Sair</a>
                    </div>
                </details>
            </div>
        </header>

        <div class="bo-mesa">
            <div class="bo-folha">
                <span class="bo-furos" aria-hidden="true"><i></i><i></i><i></i></span>
                <?php if ($boAreaAtiva && count($boAreaAtiva['divisorias']) > 1): ?>
                    <nav class="bo-abas" aria-label="Divisórias de <?php echo Helpers::e($boAreaAtiva['rotulo']); ?>">
                        <?php foreach ($boAreaAtiva['divisorias'] as $boI => $boDiv): ?>
                            <a class="<?php echo $boLocal['divisoria'] === $boI ? 'is-ativa' : ''; ?>" href="<?php echo Helpers::e($boDiv['href']); ?>"<?php echo $boLocal['divisoria'] === $boI ? ' aria-current="true"' : ''; ?>><?php echo Helpers::e($boDiv['rotulo']); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <?php
                $boDivAtiva = ($boAreaAtiva && $boLocal['divisoria'] !== null) ? $boAreaAtiva['divisorias'][$boLocal['divisoria']] : null;
                ?>
                <?php if ($boDivAtiva && count($boDivAtiva['telas']) > 1): ?>
                    <nav class="bo-subabas" aria-label="Telas de <?php echo Helpers::e($boDivAtiva['rotulo']); ?>">
                        <?php foreach ($boDivAtiva['telas'] as $boTela): ?>
                            <?php $boTelaAtiva = $boLocal['tela'] === $boTela['href']; ?>
                            <a class="<?php echo $boTelaAtiva ? 'is-ativa' : ''; ?>" href="<?php echo Helpers::e($boTela['href']); ?>" title="<?php echo Helpers::e($boTela['rotulo']); ?>"<?php echo $boTelaAtiva ? ' aria-current="page"' : ''; ?>><?php echo Helpers::e($boTela['rotulo']); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <?php if (count($boLocal['migalhas']) > 1): ?>
                    <nav class="bo-migalhas" aria-label="Você está em">
                        <?php foreach ($boLocal['migalhas'] as $boM => $boMigalha): ?>
                            <?php if ($boM > 0): ?><span aria-hidden="true">›</span><?php endif; ?>
                            <a href="<?php echo Helpers::e($boMigalha['href']); ?>"><?php echo Helpers::e($boMigalha['rotulo']); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <main class="bo-conteudo site-main--admin" id="bo-conteudo">
                    <?php echo $content; ?>
                </main>
            </div>
        </div>
    </div>
</div>
<?php if (!empty($bo['indice'])): ?>
<script type="application/json" id="bo-indice"><?php echo json_encode(array_values($bo['indice']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<?php endif; ?>
<?php
$boJs = BASE_PATH . '/assets/js/backoffice.js';
?>
<script src="/assets/js/backoffice.js?v=<?php echo is_file($boJs) ? (int) filemtime($boJs) : 0; ?>"></script>

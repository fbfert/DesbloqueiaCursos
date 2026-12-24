<?php
use App\Core\Csrf;

/**
 * Painel lateral do assistente de IA do admin. Incluído por admin/_shell.php
 * só para quem pode usar o assistente (AssistenteAdminService::podeUsar).
 * O conteúdo das mensagens é montado no navegador a partir do JSON.
 */
$assistenteVersao = function ($arquivo) {
    $caminho = BASE_PATH . '/assets/' . $arquivo;

    return is_file($caminho) ? (int) filemtime($caminho) : 0;
};
?>
<link rel="stylesheet" href="/assets/css/admin-assistente.css?v=<?php echo $assistenteVersao('css/admin-assistente.css'); ?>">

<?php if (empty($assistenteSemBotao)): /* o shell do backoffice já põe o botão no topo */ ?>
<button type="button" class="assistente-botao" id="assistente-botao" aria-controls="assistente-painel" aria-expanded="false">
    <span class="assistente-botao__icone" aria-hidden="true">✦</span>
    <span>Assistente</span>
</button>
<?php endif; ?>

<aside class="assistente-painel" id="assistente-painel" aria-label="Assistente de IA" hidden
       data-csrf="<?php echo htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8'); ?>">
    <header class="assistente-painel__topo">
        <div>
            <strong>Assistente</strong>
            <small>Consulta dados e prepara lançamentos para você confirmar.</small>
        </div>
        <div class="assistente-painel__acoes">
            <button type="button" class="assistente-icone" id="assistente-nova" title="Nova conversa" aria-label="Nova conversa">＋</button>
            <button type="button" class="assistente-icone" id="assistente-fechar" title="Fechar" aria-label="Fechar o assistente">✕</button>
        </div>
    </header>

    <div class="assistente-aviso" id="assistente-aviso" hidden></div>

    <div class="assistente-mensagens" id="assistente-mensagens" aria-live="polite">
        <div class="assistente-boasvindas" id="assistente-boasvindas">
            <p>Pergunte sobre vendas, financeiro, cursos e turmas, ou peça para cadastrar uma despesa. Gravações sempre aparecem num cartão para você conferir antes.</p>
            <div class="assistente-sugestoes">
                <button type="button" data-sugestao="Como está o resultado do mês até agora?">Resultado do mês</button>
                <button type="button" data-sugestao="Quais contas a pagar vencem nesta semana?">Contas da semana</button>
                <button type="button" data-sugestao="Quais cursos mais venderam nos últimos 30 dias?">Cursos mais vendidos</button>
                <button type="button" data-sugestao="O que está pendente para eu resolver hoje?">Pendências de hoje</button>
                <button type="button" data-sugestao="Lance uma despesa de R$ 150,00 paga hoje de ">Cadastrar despesa</button>
            </div>
        </div>
    </div>

    <form class="assistente-entrada" id="assistente-form">
        <label for="assistente-texto" class="sr-only">Mensagem para o assistente</label>
        <textarea id="assistente-texto" rows="2" maxlength="2000" placeholder="Escreva sua pergunta… (Enter envia, Shift+Enter quebra linha)"></textarea>
        <button type="submit" class="button-link button-link--primary" id="assistente-enviar">Enviar</button>
    </form>
    <p class="assistente-rodape">As respostas vêm de IA e podem conter erros. Confira os números nas telas antes de decidir.</p>
</aside>

<script src="/assets/js/admin-assistente.js?v=<?php echo $assistenteVersao('js/admin-assistente.js'); ?>" defer></script>

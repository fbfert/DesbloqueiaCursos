/*
 * Backoffice no caderno: menu em gaveta no celular, busca rápida (Ctrl+K),
 * sino de pendências e confirmação de ação crítica.
 * Sem JavaScript o backoffice continua navegável: menu, divisórias e
 * subabas são links comuns; busca e sino simplesmente não aparecem.
 */
(function () {
    'use strict';

    var shell = document.getElementById('admin-shell');
    var lado = document.getElementById('bo-lado');
    var abrir = document.getElementById('admin-menu-toggle');
    var fechar = document.getElementById('bo-lado-fechar');
    var veu = document.getElementById('bo-veu');

    function gaveta(aberta) {
        if (!shell) {
            return;
        }
        shell.classList.toggle('bo-aberto', aberta);
        if (abrir) {
            abrir.setAttribute('aria-expanded', aberta ? 'true' : 'false');
        }
        if (veu) {
            veu.hidden = !aberta;
        }
        if (aberta && lado) {
            var ativo = lado.querySelector('.bo-item.is-ativo') || lado.querySelector('a');
            if (ativo) {
                ativo.focus();
            }
        }
    }

    if (abrir) {
        abrir.addEventListener('click', function () { gaveta(!shell.classList.contains('bo-aberto')); });
    }
    if (fechar) {
        fechar.addEventListener('click', function () { gaveta(false); if (abrir) { abrir.focus(); } });
    }
    if (veu) {
        veu.addEventListener('click', function () { gaveta(false); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && shell && shell.classList.contains('bo-aberto')) {
            gaveta(false);
            if (abrir) {
                abrir.focus();
            }
        }
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 900 && shell && shell.classList.contains('bo-aberto')) {
            gaveta(false);
        }
    });

    // Fecha o menu da conta ao clicar fora.
    document.addEventListener('click', function (e) {
        var conta = document.querySelector('.bo-conta[open]');
        if (conta && !conta.contains(e.target)) {
            conta.removeAttribute('open');
        }
    });

    // Item ativo do menu à vista quando a lista rola.
    if (lado) {
        var ativoMenu = lado.querySelector('.bo-item.is-ativo');
        var nav = lado.querySelector('.bo-nav');
        if (ativoMenu && nav && ativoMenu.offsetTop > nav.clientHeight - 60) {
            nav.scrollTop = ativoMenu.offsetTop - 80;
        }
    }

    // Aba ativa à vista quando as divisórias rolam na horizontal (celular).
    var abaAtiva = document.querySelector('.bo-abas a.is-ativa, .bo-subabas a.is-ativa');
    if (abaAtiva && abaAtiva.scrollIntoView && abaAtiva.parentNode.scrollWidth > abaAtiva.parentNode.clientWidth) {
        abaAtiva.parentNode.scrollLeft = abaAtiva.offsetLeft - 20;
    }

    window.confirmarAcaoCritica = function (opcoes) {
        opcoes = opcoes || {};
        var palavra = String(opcoes.palavra || 'CONFIRMAR').trim().toUpperCase();
        var pergunta = String(opcoes.pergunta || 'Você conferiu esta ação?');
        var resposta = window.prompt(pergunta + ' Digite ' + palavra + ' para confirmar.');

        if (resposta === null) {
            return false;
        }
        if (resposta.trim().toUpperCase() !== palavra) {
            window.alert('Confirmação inválida. Digite ' + palavra + ' para continuar.');
            return false;
        }
        return true;
    };
})();

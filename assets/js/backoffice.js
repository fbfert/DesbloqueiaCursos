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

/*
 * Busca rápida (Ctrl+K): telas que o usuário pode abrir e capítulos do
 * manual, do índice embutido na página (#bo-indice). Sem chamada ao servidor.
 */
(function () {
    'use strict';

    var fonte = document.getElementById('bo-indice');
    var gatilho = document.getElementById('bo-busca-abrir');
    if (!fonte || !gatilho) {
        return;
    }
    var indice = [];
    try {
        indice = JSON.parse(fonte.textContent || '[]');
    } catch (e) {
        return;
    }
    var perfil = (document.getElementById('admin-shell') || {}).getAttribute ? document.getElementById('admin-shell').getAttribute('data-bo-shell') : '';

    function normalizar(t) {
        return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    indice.forEach(function (i) { i._chave = normalizar(i.rotulo + ' ' + i.caminho); i._rot = normalizar(i.rotulo); });

    gatilho.hidden = false;

    var caixa = null, campo = null, lista = null, resultados = [], ativo = 0, voltarFoco = null;

    function montar() {
        caixa = document.createElement('div');
        caixa.className = 'bo-paleta';
        caixa.setAttribute('role', 'dialog');
        caixa.setAttribute('aria-modal', 'true');
        caixa.setAttribute('aria-label', 'Busca rápida');
        caixa.hidden = true;
        caixa.innerHTML = '<div class="bo-paleta__folha">'
            + '<label class="bo-paleta__campo"><svg class="bo-i" aria-hidden="true"><use href="#bo-i-busca"/></svg>'
            + '<input type="text" autocomplete="off" spellcheck="false" placeholder="Digite o nome de uma tela" aria-label="Buscar" aria-controls="bo-paleta-lista" role="combobox" aria-expanded="true"></label>'
            + '<ul class="bo-paleta__lista" id="bo-paleta-lista" role="listbox"></ul>'
            + '<p class="bo-paleta__dica">↑ ↓ para escolher · Enter para abrir · Esc para fechar</p></div>';
        document.body.appendChild(caixa);
        campo = caixa.querySelector('input');
        lista = caixa.querySelector('ul');
        campo.addEventListener('input', function () { ativo = 0; filtrar(); });
        campo.addEventListener('keydown', teclas);
        caixa.addEventListener('mousedown', function (e) { if (e.target === caixa) { fechar(); } });
    }

    /** O atalho só aparece se a tela de destino está no índice, ou seja, se o usuário pode abri-la. */
    function temTela(href) {
        return indice.some(function (i) { return i.tipo === 'tela' && i.href === href; });
    }

    function atalhos(texto) {
        var extra = [];
        var limpo = texto.trim();
        if (perfil !== 'admin' || limpo === '') {
            return extra;
        }
        var semAcento = normalizar(limpo);
        if (/^aluno\s+\S/.test(semAcento) && temTela('/admin/usuarios')) {
            var nome = limpo.replace(/^\S+\s+/, '');
            extra.push({ rotulo: 'Procurar aluno “' + nome + '”', caminho: 'Acessos › Usuários', href: '/admin/usuarios?q=' + encodeURIComponent(nome), tipo: 'atalho' });
        } else if ((/^#?\d{2,}$/.test(limpo) || /^pr-?\d/i.test(limpo)) && temTela('/admin/pedidos')) {
            var codigo = limpo.replace(/^#/, '');
            extra.push({ rotulo: 'Procurar pedido “' + codigo + '”', caminho: 'Vendas › Pedidos', href: '/admin/pedidos?q=' + encodeURIComponent(codigo), tipo: 'atalho' });
        }
        return extra;
    }

    function filtrar() {
        var termo = normalizar(campo.value).trim();
        var partes = termo.split(/\s+/).filter(Boolean);
        var achados = indice.filter(function (i) {
            return partes.every(function (p) { return i._chave.indexOf(p) !== -1; });
        });
        achados.sort(function (a, b) {
            var pa = a._rot.indexOf(termo) === 0 ? 0 : 1, pb = b._rot.indexOf(termo) === 0 ? 0 : 1;
            if (pa !== pb) { return pa - pb; }
            if (a.tipo !== b.tipo) { return a.tipo === 'tela' ? -1 : 1; }
            return 0;
        });
        resultados = atalhos(campo.value).concat(achados.slice(0, 8));
        desenhar(termo);
    }

    function desenhar(termo) {
        lista.innerHTML = '';
        if (!resultados.length) {
            var vazio = document.createElement('li');
            vazio.className = 'bo-paleta__vazio';
            vazio.textContent = 'Nada encontrado para “' + campo.value.trim() + '”.';
            lista.appendChild(vazio);
            return;
        }
        var grupoAtual = '';
        resultados.forEach(function (r, n) {
            var grupo = r.tipo === 'manual' ? 'Manual' : (r.tipo === 'atalho' ? 'Atalhos' : 'Telas');
            if (grupo !== grupoAtual && termo !== '') {
                grupoAtual = grupo;
                var cab = document.createElement('li');
                cab.className = 'bo-paleta__grupo';
                cab.setAttribute('role', 'presentation');
                cab.textContent = grupo;
                lista.appendChild(cab);
            }
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.id = 'bo-paleta-op-' + n;
            li.className = 'bo-paleta__item' + (n === ativo ? ' is-ativo' : '');
            li.setAttribute('aria-selected', n === ativo ? 'true' : 'false');
            var a = document.createElement('a');
            a.href = r.href;
            var b = document.createElement('b');
            b.textContent = r.rotulo;
            var s = document.createElement('span');
            s.textContent = r.caminho;
            a.appendChild(b);
            a.appendChild(s);
            li.appendChild(a);
            li.addEventListener('mousemove', function () { if (ativo !== n) { ativo = n; marcar(); } });
            lista.appendChild(li);
        });
        campo.setAttribute('aria-activedescendant', 'bo-paleta-op-' + ativo);
    }

    function marcar() {
        lista.querySelectorAll('.bo-paleta__item').forEach(function (li) {
            var n = parseInt(li.id.replace('bo-paleta-op-', ''), 10);
            li.classList.toggle('is-ativo', n === ativo);
            li.setAttribute('aria-selected', n === ativo ? 'true' : 'false');
            if (n === ativo && li.scrollIntoView) { li.scrollIntoView({ block: 'nearest' }); }
        });
        campo.setAttribute('aria-activedescendant', 'bo-paleta-op-' + ativo);
    }

    function teclas(e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); if (resultados.length) { ativo = (ativo + 1) % resultados.length; marcar(); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (resultados.length) { ativo = (ativo - 1 + resultados.length) % resultados.length; marcar(); } }
        else if (e.key === 'Enter') { e.preventDefault(); if (resultados[ativo]) { window.location.href = resultados[ativo].href; } }
        else if (e.key === 'Escape') { e.preventDefault(); fechar(); }
        else if (e.key === 'Tab') { e.preventDefault(); }
    }

    function abrir() {
        if (!caixa) { montar(); }
        voltarFoco = document.activeElement;
        caixa.hidden = false;
        document.documentElement.classList.add('bo-paleta-aberta');
        campo.value = '';
        ativo = 0;
        filtrar();
        campo.focus();
    }

    function fechar() {
        if (!caixa) { return; }
        caixa.hidden = true;
        document.documentElement.classList.remove('bo-paleta-aberta');
        if (voltarFoco && voltarFoco.focus) { voltarFoco.focus(); }
    }

    gatilho.addEventListener('click', abrir);
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (caixa && !caixa.hidden) { fechar(); } else { abrir(); }
        }
    });
})();

/*
 * Sino de pendências (só admin): carrega depois da página; o resultado fica
 * 5 minutos em cache no servidor. O primeiro item urgente vira o lembrete
 * em post-it no pé do menu.
 */
(function () {
    'use strict';

    var sino = document.getElementById('bo-sino');
    if (!sino || !window.fetch) {
        return;
    }
    var botao = document.getElementById('bo-sino-botao');
    var numero = document.getElementById('bo-sino-n');
    var lista = document.getElementById('bo-sino-lista');
    var lembrete = document.getElementById('bo-lembrete');

    fetch('/admin/pendencias/resumo', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (dados) {
            if (!dados || !dados.ok) {
                return;
            }
            sino.hidden = false;
            lista.innerHTML = '';
            if (dados.total > 0) {
                numero.textContent = dados.total > 99 ? '99+' : String(dados.total);
                numero.hidden = false;
                botao.setAttribute('aria-label', 'Pendências urgentes: ' + dados.total);
                dados.itens.forEach(function (i) {
                    var a = document.createElement('a');
                    a.href = i.href;
                    var b = document.createElement('b');
                    b.textContent = String(i.quantidade);
                    var s = document.createElement('span');
                    s.textContent = i.titulo;
                    a.appendChild(b);
                    a.appendChild(s);
                    lista.appendChild(a);
                });
                if (lembrete && dados.itens[0]) {
                    var primeiro = dados.itens[0];
                    lembrete.href = primeiro.href;
                    lembrete.textContent = '';
                    var rot = document.createElement('b');
                    rot.textContent = 'Lembrete: ';
                    lembrete.appendChild(rot);
                    lembrete.appendChild(document.createTextNode(primeiro.quantidade + ' ' + primeiro.titulo.charAt(0).toLowerCase() + primeiro.titulo.slice(1)));
                    lembrete.hidden = false;
                }
            } else {
                var p = document.createElement('p');
                p.textContent = 'Nada urgente agora.';
                lista.appendChild(p);
                botao.setAttribute('aria-label', 'Pendências: nada urgente');
            }
        })
        .catch(function () { /* sem sino, o backoffice segue normal */ });

    botao.addEventListener('click', function () {
        var aberto = lista.hidden;
        lista.hidden = !aberto;
        botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
        if (!lista.hidden && !sino.contains(e.target)) {
            lista.hidden = true;
            botao.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !lista.hidden) {
            lista.hidden = true;
            botao.setAttribute('aria-expanded', 'false');
            botao.focus();
        }
    });
})();

/* Assistente de IA do admin: painel lateral. Sem dependências. */
(function () {
    'use strict';

    var botao = document.getElementById('assistente-botao');
    var painel = document.getElementById('assistente-painel');
    if (!botao || !painel) {
        return;
    }

    var lista = document.getElementById('assistente-mensagens');
    var boasVindas = document.getElementById('assistente-boasvindas');
    var aviso = document.getElementById('assistente-aviso');
    var form = document.getElementById('assistente-form');
    var campo = document.getElementById('assistente-texto');
    var enviar = document.getElementById('assistente-enviar');
    var csrf = painel.getAttribute('data-csrf') || '';
    var conversaId = 0;
    var carregado = false;
    var ocupado = false;
    var CHAVE_ABERTO = 'admin-assistente-aberto';

    // ------------------------------------------------------------
    // Abrir e fechar
    // ------------------------------------------------------------

    function abrir() {
        painel.hidden = false;
        document.body.classList.add('assistente-aberto');
        botao.setAttribute('aria-expanded', 'true');
        guardar('1');
        if (!carregado) {
            carregar();
        }
        setTimeout(function () { campo.focus(); }, 30);
    }

    function fechar() {
        painel.hidden = true;
        document.body.classList.remove('assistente-aberto');
        botao.setAttribute('aria-expanded', 'false');
        guardar('0');
        botao.focus();
    }

    function guardar(v) {
        try { window.localStorage.setItem(CHAVE_ABERTO, v); } catch (e) { /* sem armazenamento */ }
    }

    botao.addEventListener('click', abrir);
    document.getElementById('assistente-fechar').addEventListener('click', fechar);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !painel.hidden) {
            fechar();
        }
    });

    try {
        if (window.localStorage.getItem(CHAVE_ABERTO) === '1') {
            abrir();
        }
    } catch (e) { /* sem armazenamento */ }

    // ------------------------------------------------------------
    // Rede
    // ------------------------------------------------------------

    function pedir(metodo, url, dados) {
        var opcoes = { method: metodo, credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
        if (metodo === 'POST') {
            var corpo = new FormData();
            corpo.append('_token', csrf);
            Object.keys(dados || {}).forEach(function (k) { corpo.append(k, dados[k]); });
            opcoes.body = corpo;
        }

        return fetch(url, opcoes).then(function (r) {
            var tipo = r.headers.get('content-type') || '';
            if (tipo.indexOf('application/json') === -1) {
                throw new Error(r.redirected || r.status === 200
                    ? 'Sua sessão expirou. Recarregue a página e entre de novo.'
                    : 'O servidor não respondeu como esperado (' + r.status + ').');
            }
            return r.json().then(function (j) {
                if (j && j.mensagem && !j.message) {
                    j.message = j.mensagem;
                }
                return j;
            });
        });
    }

    function carregar() {
        carregado = true;
        pedir('GET', '/admin/assistente/conversa').then(function (j) {
            if (!j.ok) {
                mostrarAviso(j.message || 'O assistente não está disponível.');
                return;
            }
            if (j.disponibilidade && !j.disponibilidade.ok) {
                mostrarAviso(j.disponibilidade.mensagem);
            }
            conversaId = j.conversa ? j.conversa.id : 0;
            (j.conversa && j.conversa.mensagens || []).forEach(desenhar);
            rolar();
        }).catch(function (e) {
            carregado = false;
            mostrarAviso(e.message);
        });
    }

    function mostrarAviso(texto) {
        aviso.textContent = texto;
        aviso.hidden = !texto;
    }

    // ------------------------------------------------------------
    // Enviar
    // ------------------------------------------------------------

    function enviarTexto(texto) {
        texto = String(texto || '').trim();
        if (!texto || ocupado) {
            return;
        }
        ocupado = true;
        enviar.disabled = true;
        desenhar({ papel: 'usuario', texto: texto, hora: agora() });
        campo.value = '';
        ajustarAltura();
        var pensando = elemento('div', 'assistente-pensando');
        pensando.setAttribute('role', 'status');
        pensando.innerHTML = '<span></span><span></span><span></span><em class="sr-only">Pensando…</em>';
        lista.appendChild(pensando);
        rolar();

        pedir('POST', '/admin/assistente/mensagem', { texto: texto, conversa_id: conversaId }).then(function (j) {
            pensando.remove();
            if (!j.ok) {
                desenharErro(j.message || 'Não foi possível responder.');
                return;
            }
            mostrarAviso('');
            conversaId = j.conversa_id;
            (j.mensagens || []).forEach(desenhar);
        }).catch(function (e) {
            pensando.remove();
            desenharErro(e.message || 'Falha de conexão.');
        }).then(function () {
            ocupado = false;
            enviar.disabled = false;
            rolar();
            campo.focus();
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        enviarTexto(campo.value);
    });

    campo.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            enviarTexto(campo.value);
        }
    });

    function ajustarAltura() {
        campo.style.height = 'auto';
        campo.style.height = Math.min(campo.scrollHeight, 160) + 'px';
    }
    campo.addEventListener('input', ajustarAltura);

    lista.addEventListener('click', function (e) {
        var s = e.target.closest('[data-sugestao]');
        if (!s) {
            return;
        }
        var texto = s.getAttribute('data-sugestao');
        if (/ $/.test(texto)) {
            campo.value = texto;
            campo.focus();
            ajustarAltura();
        } else {
            enviarTexto(texto);
        }
    });

    document.getElementById('assistente-nova').addEventListener('click', function () {
        if (ocupado) {
            return;
        }
        pedir('POST', '/admin/assistente/nova', {}).then(function (j) {
            if (!j.ok) {
                desenharErro(j.message || 'Não foi possível começar outra conversa.');
                return;
            }
            conversaId = j.conversa.id;
            Array.prototype.slice.call(lista.children).forEach(function (n) {
                if (n !== boasVindas) {
                    n.remove();
                }
            });
            boasVindas.hidden = false;
            campo.focus();
        }).catch(function (e) { desenharErro(e.message); });
    });

    // ------------------------------------------------------------
    // Desenho
    // ------------------------------------------------------------

    function desenhar(m) {
        boasVindas.hidden = true;
        if (m.texto) {
            var div = elemento('div', 'assistente-msg assistente-msg--' + m.papel);
            if (m.papel === 'assistente') {
                div.innerHTML = markdown(m.texto);
            } else {
                div.textContent = m.texto;
            }
            if (m.hora && m.papel !== 'sistema') {
                var hora = elemento('span', 'assistente-hora');
                hora.textContent = m.hora;
                div.appendChild(hora);
            }
            lista.appendChild(div);
        }
        (m.propostas || []).forEach(function (p) { lista.appendChild(cartao(p)); });
    }

    function desenharErro(texto) {
        var div = elemento('div', 'assistente-msg assistente-msg--erro');
        div.textContent = texto;
        lista.appendChild(div);
        rolar();
    }

    var SELOS = { pendente: 'Aguardando você', confirmada: 'Gravado', cancelada: 'Cancelado', expirada: 'Expirou' };

    function cartao(p) {
        var c = elemento('div', 'assistente-cartao assistente-cartao--' + p.status);
        c.setAttribute('data-proposta', p.id);
        var resumo = p.resumo || { titulo: 'Proposta', campos: [] };
        var topo = elemento('div', 'assistente-cartao__titulo');
        var titulo = elemento('span');
        titulo.textContent = resumo.titulo;
        var selo = elemento('span', 'assistente-cartao__selo');
        selo.textContent = SELOS[p.status] || p.status;
        topo.appendChild(titulo);
        topo.appendChild(selo);
        c.appendChild(topo);

        var dl = elemento('dl');
        (resumo.campos || []).forEach(function (par) {
            var dt = elemento('dt');
            dt.textContent = par[0];
            var dd = elemento('dd');
            dd.textContent = par[1] === null || par[1] === undefined ? '—' : par[1];
            dl.appendChild(dt);
            dl.appendChild(dd);
        });
        c.appendChild(dl);

        if (p.status === 'pendente') {
            var botoes = elemento('div', 'assistente-cartao__botoes');
            var ok = elemento('button', 'assistente-cartao__confirmar');
            ok.type = 'button';
            ok.textContent = 'Confirmar';
            var nao = elemento('button', 'assistente-cartao__cancelar');
            nao.type = 'button';
            nao.textContent = 'Cancelar';
            botoes.appendChild(ok);
            botoes.appendChild(nao);
            c.appendChild(botoes);
            var nota = elemento('p', 'assistente-cartao__nota');
            nota.textContent = 'Nada foi gravado ainda. Confira os dados; a proposta vale 30 minutos.';
            c.appendChild(nota);
            ok.addEventListener('click', function () { decidir(c, p, 'confirmar', ok, nao); });
            nao.addEventListener('click', function () { decidir(c, p, 'cancelar', ok, nao); });
        } else if (p.resultado && p.resultado.texto) {
            var feito = elemento('p', 'assistente-cartao__nota');
            feito.textContent = p.resultado.texto + ' ';
            if (p.resultado.link && /^\/admin\//.test(p.resultado.link)) {
                var a = elemento('a');
                a.href = p.resultado.link;
                a.textContent = 'Abrir';
                feito.appendChild(a);
            }
            c.appendChild(feito);
        }

        return c;
    }

    function decidir(c, p, acao, ok, nao) {
        ok.disabled = true;
        nao.disabled = true;
        pedir('POST', '/admin/assistente/propostas/' + acao, { proposta_id: p.id }).then(function (j) {
            if (!j.ok) {
                desenharErro(j.message || 'Não foi possível concluir.');
                if (/expirou|já foi|cancelada/.test(j.message || '')) {
                    c.replaceWith(cartao(Object.assign({}, p, { status: /expirou/.test(j.message) ? 'expirada' : 'cancelada' })));
                } else {
                    ok.disabled = false;
                    nao.disabled = false;
                }
                return;
            }
            var novo = cartao(Object.assign({}, p, {
                status: acao === 'confirmar' ? 'confirmada' : 'cancelada',
                resultado: acao === 'confirmar' ? j.resultado : { texto: j.message }
            }));
            c.replaceWith(novo);
        }).catch(function (e) {
            ok.disabled = false;
            nao.disabled = false;
            desenharErro(e.message);
        });
    }

    // ------------------------------------------------------------
    // Markdown mínimo e seguro: escapa tudo primeiro.
    // ------------------------------------------------------------

    function escapar(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function inline(s) {
        var codigos = [];
        s = escapar(s).replace(/`([^`]+)`/g, function (_, c) {
            codigos.push('<code>' + c + '</code>');
            return '\u0000' + (codigos.length - 1) + '\u0000';
        });
        s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (todo, texto, url) {
            var u = url.replace(/&amp;/g, '&');
            if (/^\/(?!\/)/.test(u) || /^https:\/\//.test(u)) {
                var externo = /^https:/.test(u);
                return '<a href="' + escapar(u) + '"' + (externo ? ' target="_blank" rel="noopener noreferrer"' : '') + '>' + texto + '</a>';
            }
            return texto;
        });
        s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>').replace(/(^|[^*])\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');

        return s.replace(/\u0000(\d+)\u0000/g, function (_, i) { return codigos[+i]; });
    }

    function celulas(linha) {
        return linha.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map(function (c) { return c.trim(); });
    }

    function markdown(texto) {
        var linhas = String(texto).replace(/\r/g, '').split('\n');
        var html = [];
        var i = 0;
        while (i < linhas.length) {
            var l = linhas[i];
            if (/^\s*$/.test(l)) { i++; continue; }
            if (/^\s*\|.*\|\s*$/.test(l) && i + 1 < linhas.length && /^\s*\|?\s*:?-{2,}/.test(linhas[i + 1])) {
                var cab = celulas(l);
                i += 2;
                var corpo = [];
                while (i < linhas.length && /^\s*\|.*\|\s*$/.test(linhas[i])) { corpo.push(celulas(linhas[i])); i++; }
                var num = cab.map(function (_, k) {
                    return corpo.length > 0 && corpo.every(function (r) { return /^[-−]?\s*(R\$\s*)?[\d.,%\s-]+$/.test(r[k] || ''); });
                });
                var t = '<div class="assistente-tabela"><table><thead><tr>' + cab.map(function (c, k) { return '<th' + (num[k] ? ' class="num"' : '') + '>' + inline(c) + '</th>'; }).join('') + '</tr></thead><tbody>';
                corpo.forEach(function (r) {
                    t += '<tr>' + cab.map(function (_, k) { return '<td' + (num[k] ? ' class="num"' : '') + '>' + inline(r[k] || '') + '</td>'; }).join('') + '</tr>';
                });
                html.push(t + '</tbody></table></div>');
                continue;
            }
            if (/^#{1,6}\s/.test(l)) { html.push('<h4>' + inline(l.replace(/^#+\s*/, '')) + '</h4>'); i++; continue; }
            if (/^\s*[-*]\s+/.test(l) || /^\s*\d+[.)]\s+/.test(l)) {
                var ordenada = /^\s*\d+[.)]\s+/.test(l);
                var itens = [];
                while (i < linhas.length && (ordenada ? /^\s*\d+[.)]\s+/ : /^\s*[-*]\s+/).test(linhas[i])) {
                    itens.push('<li>' + inline(linhas[i].replace(/^\s*([-*]|\d+[.)])\s+/, '')) + '</li>');
                    i++;
                }
                html.push((ordenada ? '<ol>' : '<ul>') + itens.join('') + (ordenada ? '</ol>' : '</ul>'));
                continue;
            }
            var par = [inline(l)];
            i++;
            while (i < linhas.length && !/^\s*$/.test(linhas[i]) && !/^#{1,6}\s/.test(linhas[i]) && !/^\s*([-*]|\d+[.)])\s+/.test(linhas[i]) && !/^\s*\|.*\|\s*$/.test(linhas[i])) {
                par.push(inline(linhas[i]));
                i++;
            }
            html.push('<p>' + par.join('<br>') + '</p>');
        }

        return html.join('');
    }

    // ------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------

    function elemento(tag, classe) {
        var e = document.createElement(tag);
        if (classe) {
            e.className = classe;
        }
        return e;
    }

    function rolar() {
        lista.scrollTop = lista.scrollHeight;
    }

    function agora() {
        var d = new Date();
        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }
})();

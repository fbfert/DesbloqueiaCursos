/*
 * Importação de vendas antigas / sincronização de pendentes do financeiro gerencial.
 * Repete POSTs de lote (50 pedidos) até o servidor responder "terminou". Sem estado no servidor:
 * parar e recomeçar é seguro, porque cada lançamento tem chave de idempotência.
 */
(function () {
    'use strict';

    var form = document.getElementById('fin-importar');
    if (!form) {
        return;
    }

    var botaoIniciar = document.getElementById('fin-importar-iniciar');
    var botaoParar = document.getElementById('fin-importar-parar');
    var caixa = document.getElementById('fin-importar-progresso');
    var barra = document.getElementById('fin-importar-barra');
    var status = document.getElementById('fin-importar-status');
    var listaErros = document.getElementById('fin-importar-erros');
    var parar = false;

    function texto(el, valor) {
        el.textContent = valor;
    }

    function adicionarErro(mensagem) {
        var li = document.createElement('li');
        li.textContent = mensagem;
        listaErros.appendChild(li);
    }

    function enviarLote(ultimoId) {
        var dados = new FormData(form);
        dados.set('modo', form.getAttribute('data-modo'));
        dados.set('ultimo_id', String(ultimoId));

        return fetch(form.getAttribute('data-url'), {
            method: 'POST',
            body: dados,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (resposta) {
            return resposta.json().then(function (json) {
                if (!resposta.ok || !json.ok) {
                    throw new Error(json && json.message ? json.message : 'Falha ao processar o lote (HTTP ' + resposta.status + ').');
                }
                return json;
            });
        });
    }

    form.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (!form.reportValidity()) {
            return;
        }

        parar = false;
        botaoIniciar.disabled = true;
        botaoParar.hidden = false;
        caixa.hidden = false;
        listaErros.innerHTML = '';
        barra.removeAttribute('value');

        var processados = 0;
        var criados = 0;
        var lotes = 0;

        function proximo(ultimoId) {
            if (parar) {
                finalizar('Parado depois de ' + processados + ' pedidos e ' + criados + ' lançamentos. Para continuar, inicie de novo: o que já foi lançado não se repete.');
                return;
            }

            enviarLote(ultimoId).then(function (lote) {
                lotes++;
                processados += lote.processados;
                criados += lote.criados;
                (lote.erros || []).forEach(adicionarErro);
                texto(status, 'Lote ' + lotes + ': ' + processados + ' pedidos verificados, ' + criados + ' lançamentos criados…');

                if (lote.terminou) {
                    barra.value = 100;
                    finalizar('Concluído: ' + processados + ' pedidos verificados e ' + criados + ' lançamentos criados.');
                    return;
                }
                proximo(lote.ultimo_id);
            }).catch(function (erro) {
                adicionarErro(erro.message);
                finalizar('Interrompido por erro depois de ' + processados + ' pedidos. Corrija o problema e inicie de novo.');
            });
        }

        proximo(0);
    });

    botaoParar.addEventListener('click', function () {
        parar = true;
        botaoParar.disabled = true;
    });

    function finalizar(mensagem) {
        texto(status, mensagem);
        if (!barra.hasAttribute('value')) {
            barra.value = 0;
        }
        botaoIniciar.disabled = false;
        botaoParar.hidden = true;
        botaoParar.disabled = false;
    }
})();

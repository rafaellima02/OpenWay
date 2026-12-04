/* OpenWay - buscas recentes (guardadas só neste navegador) */
(function () {
    'use strict';

    var CHAVE = 'openway:buscas-recentes';
    var MAXIMO = 5;

    var ICONE_RELOGIO =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
        'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
        '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';

    function ler() {
        try {
            var lista = JSON.parse(localStorage.getItem(CHAVE) || '[]');
            if (!Array.isArray(lista)) { return []; }
            return lista
                .filter(function (t) { return typeof t === 'string' && t !== ''; })
                .slice(0, MAXIMO);
        } catch (erro) {
            return [];
        }
    }

    function gravar(lista) {
        try {
            localStorage.setItem(CHAVE, JSON.stringify(lista));
        } catch (erro) { /* navegador bloqueou o armazenamento: segue sem histórico */ }
    }

    function normalizar(texto) {
        return texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    }

    function lembrar(termo) {
        termo = termo.replace(/\s+/g, ' ').trim();
        if (termo === '') { return; }
        var lista = ler().filter(function (t) { return normalizar(t) !== normalizar(termo); });
        lista.unshift(termo);
        gravar(lista.slice(0, MAXIMO));
    }

    function iniciar(form, indice) {
        var campo = form.querySelector('input[type="search"]');
        if (!campo) { return; }

        var id = 'recentes-' + indice;
        var ativo = -1;

        // Monta o cartão de sugestões
        var painel = document.createElement('div');
        painel.className = 'recentes';
        painel.hidden = true;

        var topo = document.createElement('div');
        topo.className = 'recentes-topo';

        var titulo = document.createElement('span');
        titulo.className = 'recentes-titulo';
        titulo.id = id + '-titulo';
        titulo.textContent = 'Buscas recentes';

        var limpar = document.createElement('button');
        limpar.type = 'button';
        limpar.className = 'recentes-limpar';
        limpar.textContent = 'Limpar histórico';

        var lista = document.createElement('ul');
        lista.className = 'recentes-lista';
        lista.id = id;
        lista.setAttribute('role', 'listbox');
        lista.setAttribute('aria-labelledby', id + '-titulo');

        topo.appendChild(titulo);
        topo.appendChild(limpar);
        painel.appendChild(topo);
        painel.appendChild(lista);
        form.appendChild(painel);

        // Acessibilidade do campo (padrão "combobox")
        campo.setAttribute('role', 'combobox');
        campo.setAttribute('aria-expanded', 'false');
        campo.setAttribute('aria-controls', id);
        campo.setAttribute('aria-autocomplete', 'list');

        function opcoes() {
            return lista.querySelectorAll('[role="option"]');
        }

        function marcar(i) {
            var ops = opcoes();
            ativo = i;
            for (var k = 0; k < ops.length; k++) {
                ops[k].setAttribute('aria-selected', k === i ? 'true' : 'false');
            }
            if (i >= 0 && ops[i]) {
                campo.setAttribute('aria-activedescendant', ops[i].id);
            } else {
                campo.removeAttribute('aria-activedescendant');
            }
        }

        function fechar() {
            painel.hidden = true;
            campo.setAttribute('aria-expanded', 'false');
            marcar(-1);
        }

        function mostrar() {
            var digitado = normalizar(campo.value.trim());
            var itens = ler().filter(function (t) {
                return digitado === '' || normalizar(t).indexOf(digitado) !== -1;
            });

            lista.textContent = '';
            itens.forEach(function (termo, i) {
                var li = document.createElement('li');
                li.id = id + '-' + i;
                li.className = 'recentes-opcao';
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                li.dataset.termo = termo;
                li.insertAdjacentHTML('beforeend', ICONE_RELOGIO);

                var texto = document.createElement('span');
                texto.textContent = termo;
                li.appendChild(texto);

                lista.appendChild(li);
            });

            if (itens.length === 0) { fechar(); return; }

            painel.hidden = false;
            campo.setAttribute('aria-expanded', 'true');
            marcar(-1);
        }

        function escolher(termo) {
            campo.value = termo;
            fechar();
            lembrar(termo);
            form.submit();
        }

        campo.addEventListener('focus', mostrar);
        campo.addEventListener('click', mostrar);
        campo.addEventListener('input', mostrar);

        campo.addEventListener('keydown', function (e) {
            var ops = opcoes();

            if (e.key === 'Escape') {
                if (!painel.hidden) { fechar(); e.preventDefault(); }
                return;
            }
            if (e.key === 'ArrowDown') {
                if (painel.hidden) { mostrar(); ops = opcoes(); }
                if (ops.length) { marcar((ativo + 1) % ops.length); e.preventDefault(); }
                return;
            }
            if (e.key === 'ArrowUp') {
                if (!painel.hidden && ops.length) {
                    marcar(ativo <= 0 ? ops.length - 1 : ativo - 1);
                    e.preventDefault();
                }
                return;
            }
            if (e.key === 'Enter' && ativo >= 0 && ops[ativo]) {
                e.preventDefault();
                escolher(ops[ativo].dataset.termo);
            }
        });

        // Clicar no cartão não tira o foco do campo
        painel.addEventListener('mousedown', function (e) { e.preventDefault(); });

        painel.addEventListener('click', function (e) {
            var opcao = e.target.closest('[role="option"]');
            if (opcao) { escolher(opcao.dataset.termo); }
        });

        limpar.addEventListener('click', function () {
            gravar([]);
            fechar();
            campo.focus();
        });

        form.addEventListener('focusout', function (e) {
            if (!e.relatedTarget || !form.contains(e.relatedTarget)) { fechar(); }
        });

        form.addEventListener('submit', function () {
            lembrar(campo.value);
        });
    }

    document.querySelectorAll('form[data-recentes]').forEach(iniciar);
})();
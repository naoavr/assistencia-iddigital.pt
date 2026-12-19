/* IDDigital Suporte — portal do técnico v1.1.0 */
(function () {
    'use strict';

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    // Tempo decorrido das sessões em curso
    function atualizarDecorridos() {
        document.querySelectorAll('[data-inicio]').forEach(function (el) {
            var ini = parseInt(el.getAttribute('data-inicio'), 10) * 1000;
            var s = Math.max(0, Math.floor((Date.now() - ini) / 1000));
            el.textContent = Math.floor(s / 3600) + ':' + pad(Math.floor((s % 3600) / 60));
        });
    }
    atualizarDecorridos();
    setInterval(atualizarDecorridos, 15000);

    // Confirmações
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-confirmar]');
        if (b && !window.confirm(b.getAttribute('data-confirmar'))) {
            ev.preventDefault();
        }
    });

    // Página de entrada: rotação das imagens de fundo
    var fundos = document.querySelectorAll('.entrar-fundos img');
    var semMovimento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (fundos.length > 1 && !semMovimento) {
        var atual = Array.prototype.findIndex.call(fundos, function (img) { return img.classList.contains('ativa'); });
        if (atual < 0) { atual = 0; }
        setInterval(function () {
            var seguinte = (atual + 1) % fundos.length;
            fundos[seguinte].loading = 'eager';
            fundos[atual].classList.remove('ativa');
            fundos[seguinte].classList.add('ativa');
            atual = seguinte;
        }, 8000);
    }

    // Lista "Ligados agora" com atualização automática
    var corpo = document.getElementById('ligados');
    if (!corpo) { return; }

    var sujo = false;
    corpo.addEventListener('input', function () { sujo = true; });
    corpo.addEventListener('change', function () { sujo = true; });

    document.addEventListener('submit', function (ev) {
        if (ev.target && ev.target.hasAttribute('data-ligar')) {
            // A sessão abre num separador novo; esta página recarrega para mostrar a sessão em curso
            sujo = false;
            setTimeout(function () { window.location.reload(); }, 1500);
        }
    });

    function atualizar(forcar) {
        if (!forcar) {
            if (sujo) { return; }
            if (document.activeElement && corpo.contains(document.activeElement)) { return; }
        }
        fetch('ligados.php', { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) {
                if (r.status === 401) { window.location.href = 'login.php'; return null; }
                return r.ok ? r.text() : null;
            })
            .then(function (html) {
                if (html !== null && (forcar || !sujo)) {
                    corpo.innerHTML = html;
                    sujo = false;
                }
            })
            .catch(function () { /* rede em baixo: tenta no próximo ciclo */ });
    }

    setInterval(function () { atualizar(false); }, 10000);

    var botao = document.getElementById('atualizar-ligados');
    if (botao) {
        botao.addEventListener('click', function () { atualizar(true); });
    }
})();

/*
 * BPQ Dashboard — indicator light in the menu (v1.6.1, asked by N3MEL)
 *
 * A bell beside the clocks lights up for:
 *   - unread personal BBS mail for the station (and the extra accounts set
 *     in BBS Mail → Settings → Accounts), until it's read
 *   - new APRS messages to the station's APRS callsign, until the APRS
 *     Inbox is opened in this browser
 * Click it for the counts and a link to each. Only in the sysop's own
 * browser: it appears once an admin page has been opened here (visitors to
 * the public pages never see it). Loaded by bpq-nav-loader.js; reads
 * alerts-api.php (counts only) every minute.
 */
(function () {
    'use strict';
    if (window.__bpqAlerts) return;
    window.__bpqAlerts = true;

    var LS = {
        get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    };
    if (/^\/admin\//.test(location.pathname)) LS.set('bpqSysop', '1');
    if (LS.get('bpqSysop') !== '1') return;

    var css = '' +
        '.bpq-alert-btn{position:relative;width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;' +
        'background:#21262d;border:1px solid #30363d;color:#8b949e;cursor:pointer;font-size:15px;padding:0}' +
        '.bpq-alert-btn.on{color:#f0b429;border-color:#d29922;box-shadow:0 0 8px rgba(240,180,41,.55)}' +
        '.bpq-alert-btn .bpq-alert-n{position:absolute;top:-5px;right:-5px;min-width:16px;height:16px;padding:0 4px;border-radius:8px;background:#da3633;' +
        'color:#fff;font:700 10px/16px system-ui,sans-serif;display:none}' +
        '.bpq-alert-btn.on .bpq-alert-n{display:block}' +
        '.bpq-alert-pop{position:absolute;right:0;top:42px;min-width:250px;background:#161b22;border:1px solid #30363d;border-radius:8px;' +
        'box-shadow:0 8px 24px rgba(0,0,0,.45);padding:6px;z-index:2100;display:none;font:13px system-ui,sans-serif;color:#e6edf3}' +
        '.bpq-alert-pop.open{display:block}' +
        '.bpq-alert-pop a{display:block;padding:8px 10px;border-radius:6px;color:#e6edf3;text-decoration:none}' +
        '.bpq-alert-pop a:hover{background:#21262d}' +
        '.bpq-alert-pop small{display:block;color:#8b949e;margin-top:2px}' +
        '.bpq-alert-pop .none{padding:8px 10px;color:#8b949e}' +
        '.bpq-alert-wrap{position:relative;display:inline-flex}';

    function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    var btn, pop, n, last = null;

    function mount() {
        var right = document.querySelector('.bpq-nav-right .bpq-nav-clocks') || document.querySelector('.bpq-nav-right');
        if (!right) return false;
        var st = el('style'); st.textContent = css; document.head.appendChild(st);
        var wrap = el('span', 'bpq-alert-wrap');
        btn = el('button', 'bpq-alert-btn', '🔔<span class="bpq-alert-n"></span>');
        btn.type = 'button'; btn.title = 'New mail and APRS messages'; btn.setAttribute('aria-label', 'New mail and APRS messages');
        n = btn.querySelector('.bpq-alert-n');
        pop = el('div', 'bpq-alert-pop');
        btn.addEventListener('click', function (e) { e.stopPropagation(); render(); pop.classList.toggle('open'); });
        document.addEventListener('click', function () { pop.classList.remove('open'); });
        pop.addEventListener('click', function (e) { e.stopPropagation(); });
        wrap.appendChild(btn); wrap.appendChild(pop);
        right.insertBefore(wrap, right.firstChild);
        return true;
    }

    function counts() {
        var d = last || {}, mail = d.mail, aprs = d.aprs;
        var seen = parseInt(LS.get('aprsInboxSeen') || '0', 10) || 0;
        var aprsNew = aprs && aprs.ts ? aprs.ts.filter(function (t) { return t > seen; }).length : 0;
        return { mail: mail ? mail.unread : 0, aprs: aprsNew, d: d };
    }

    function render() {
        var c = counts(), d = c.d, rows = [];
        if (c.mail > 0) {
            var acc = d.mail.accounts || {}, parts = [];
            if (d.mail.station) parts.push((d.mail.call || 'you') + ' ' + d.mail.station);
            Object.keys(acc).forEach(function (k) { parts.push(k + ' ' + acc[k]); });
            rows.push('<a href="/admin/bbs-mail.html">✉ ' + c.mail + ' unread personal message' + (c.mail > 1 ? 's' : '') +
                '<small>' + esc(parts.join(' · ')) + ' — BBS Mail</small></a>');
        }
        if (c.aprs > 0) rows.push('<a href="/bpq-aprs.html#inbox">📡 ' + c.aprs + ' new APRS message' + (c.aprs > 1 ? 's' : '') +
            '<small>APRS Inbox</small></a>');
        if (!rows.length) rows.push('<div class="none">Nothing new: no unread personal mail, no new APRS messages.' +
            (d.mail === null ? '<br><small>(Mail: the message database isn\'t reachable.)</small>' : '') + '</div>');
        pop.innerHTML = rows.join('');
        var total = c.mail + c.aprs;
        btn.classList.toggle('on', total > 0);
        n.textContent = total > 99 ? '99+' : String(total);
        btn.title = total ? total + ' new: ' + (c.mail ? c.mail + ' mail' : '') + (c.mail && c.aprs ? ', ' : '') + (c.aprs ? c.aprs + ' APRS' : '') : 'Nothing new';
    }

    function poll() {
        fetch('/alerts-api.php', { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || d.enabled === false) { if (btn) btn.parentNode.style.display = 'none'; return; }
                last = d; render();
            }).catch(function () {});
    }

    function start() {
        if (!mount()) return setTimeout(start, 300);
        poll();
        setInterval(poll, 60000);
        window.addEventListener('storage', function (e) { if (e.key === 'aprsInboxSeen') render(); });   // Inbox opened in another tab
        window.__bpqAlertsRefresh = poll;
    }
    start();
})();

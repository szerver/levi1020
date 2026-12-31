/* Süti-hozzájárulás. A mérőkódok csak engedély után töltődnek be (Consent Mode v2). */
(function () {
	var c = window.sziSuti, d = document.getElementById('sz-suti');
	if (!c || !d) return;
	var el = function (i) { return document.getElementById(i); }, betoltve = {};
	function olvas() {
		var m = document.cookie.match(new RegExp('(?:^|; )' + c.nev + '=([^;]*)'));
		if (!m) return null;
		var r = decodeURIComponent(m[1]).split('.');
		return r[0] === c.ver ? { stat: r[1] === '1', mark: r[2] === '1' } : null;
	}
	function ir(v) {
		document.cookie = c.nev + '=' + [c.ver, v.stat ? 1 : 0, v.mark ? 1 : 0].join('.') + ';path=/;max-age=15552000;SameSite=Lax' + (c.ssl ? ';Secure' : '');
	}
	function script(src) { var s = document.createElement('script'); s.async = true; s.src = src; document.head.appendChild(s); }
	function alkalmaz(v) {
		if (v.stat && c.ga4 && !betoltve.ga) {
			betoltve.ga = 1; window.dataLayer = window.dataLayer || [];
			window.gtag = function () { window.dataLayer.push(arguments); };
			gtag('consent', 'default', { analytics_storage: 'granted', ad_storage: v.mark ? 'granted' : 'denied', ad_user_data: v.mark ? 'granted' : 'denied', ad_personalization: v.mark ? 'granted' : 'denied' });
			gtag('js', new Date()); gtag('config', c.ga4);
			script('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(c.ga4));
		}
		if (v.mark && c.pixel && !betoltve.fb) {
			betoltve.fb = 1;
			var n = window.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
			window._fbq = n; n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
			script('https://connect.facebook.net/hu_HU/fbevents.js'); fbq('init', c.pixel); fbq('track', 'PageView');
		}
	}
	function torol() { // visszavonáskor a mérősütik törlése
		document.cookie.split('; ').forEach(function (s) {
			var n = s.split('=')[0];
			if (/^(_ga|_gid|_gat|_fbp|_fbc)/.test(n)) ['', ';domain=.' + location.hostname.replace(/^www\./, '')].forEach(function (x) { document.cookie = n + '=;path=/;max-age=0' + x; });
		});
	}
	function dont(v) {
		var r = olvas(), vissza = r && ((r.stat && !v.stat) || (r.mark && !v.mark));
		ir(v); d.hidden = true;
		if (vissza) { torol(); location.reload(); } else alkalmaz(v);
	}
	document.addEventListener('click', function (e) {
		var g = e.target.closest('[data-suti]'); if (!g) return;
		var t = g.getAttribute('data-suti');
		if (t === 'nem') dont({ stat: false, mark: false });
		if (t === 'mind') dont({ stat: true, mark: true });
		if (t === 'ment') dont({ stat: el('sz-suti-stat').checked, mark: el('sz-suti-mark').checked });
		if (t === 'reszlet') { var r = el('sz-suti-reszlet'); r.hidden = !r.hidden; g.setAttribute('aria-expanded', String(!r.hidden)); }
		if (t === 'nyit') { e.preventDefault(); var v = olvas() || {}; el('sz-suti-stat').checked = !!v.stat; el('sz-suti-mark').checked = !!v.mark; el('sz-suti-reszlet').hidden = false; d.hidden = false; d.querySelector('button').focus(); }
	});
	var v = olvas(); if (v) alkalmaz(v); else d.hidden = false;
})();

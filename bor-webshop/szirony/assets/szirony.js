(function () {
	var g = document.querySelector('.menu-gomb'), n = document.querySelector('.fej nav');
	if (g && n) g.addEventListener('click', function () { g.setAttribute('aria-expanded', String(n.classList.toggle('nyitva'))); });
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.szin-valaszto button'); if (!b) return;
		var s = b.closest('td').querySelector('select'); s.value = b.dataset.ertek; s.dispatchEvent(new Event('change', { bubbles: true }));
		b.parentNode.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
	});
	var v = document.querySelector('.korbe video');
	if (v && matchMedia('(prefers-reduced-motion: reduce)').matches) { v.removeAttribute('autoplay'); v.pause(); v.controls = true; }
})();

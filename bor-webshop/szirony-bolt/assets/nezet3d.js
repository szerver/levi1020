/* 3D nézet: a (nagyobb) megjelenítő csak kattintásra töltődik be, a saját szerverről. */
document.addEventListener('click', function (e) {
	var g = e.target.closest('[data-3d]'); if (!g) return;
	g.disabled = true; g.textContent = 'Betöltés…';
	import(g.getAttribute('data-lib')).then(function () {
		var m = document.createElement('model-viewer');
		m.src = g.getAttribute('data-3d'); m.alt = g.getAttribute('data-cim');
		m.setAttribute('camera-controls', ''); m.setAttribute('touch-action', 'pan-y'); m.setAttribute('shadow-intensity', '1'); m.setAttribute('exposure', '1.05'); m.setAttribute('tone-mapping', 'aces'); m.setAttribute('camera-orbit', '-25deg 78deg auto');
		if (!matchMedia('(prefers-reduced-motion: reduce)').matches) m.setAttribute('auto-rotate', '');
		m.addEventListener('error', function () { m.replaceWith(document.createTextNode('A 3D nézet most nem érhető el.')); });
		g.replaceWith(m);
	}).catch(function () { g.disabled = false; g.textContent = 'Nem sikerült betölteni – próbáld újra'; });
});

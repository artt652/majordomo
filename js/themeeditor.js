/* MajorDoMo theme editor (bs5 MVP).
   Turns a small set of design tokens into a custom.css override block and
   injects it live into the preview iframe (#te-preview -> <style id="live">).
   No core dependency: the saved file is a normal theme-folder custom.css. */
(function () {
	'use strict';

	var FONTS = {
		base: '',
		system: 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
		sans: '"Helvetica Neue", Helvetica, Arial, sans-serif',
		serif: 'Georgia, "Times New Roman", Times, serif',
		mono: 'Consolas, "SF Mono", Menlo, "Liberation Mono", monospace'
	};

	var TOKENS = ['accent', 'bg1', 'bg2', 'text', 'border', 'radius', 'font'];

	function $(id) { return document.getElementById(id); }

	function toHex(c) {
		if (!c) return '';
		c = c.trim();
		if (c.charAt(0) === '#') {
			if (c.length === 4) { // #abc -> #aabbcc
				return '#' + c.charAt(1) + c.charAt(1) + c.charAt(2) + c.charAt(2) + c.charAt(3) + c.charAt(3);
			}
			return c.slice(0, 7).toLowerCase();
		}
		var m = c.match(/rgba?\(([^)]+)\)/i);
		if (!m) return '';
		var p = m[1].split(',');
		var r = parseInt(p[0], 10), g = parseInt(p[1], 10), b = parseInt(p[2], 10);
		if (isNaN(r) || isNaN(g) || isNaN(b)) return '';
		return '#' + [r, g, b].map(function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
	}

	function hexToRgb(hex) {
		hex = toHex(hex);
		if (hex.length !== 7) return '';
		return [parseInt(hex.substr(1, 2), 16), parseInt(hex.substr(3, 2), 16), parseInt(hex.substr(5, 2), 16)].join(', ');
	}

	// Darken a hex colour toward black by factor f (0..1), for hover/active shades.
	function darken(hex, f) {
		hex = toHex(hex);
		if (hex.length !== 7) return hex;
		var c = [1, 3, 5].map(function (i) {
			return Math.max(0, Math.min(255, Math.round(parseInt(hex.substr(i, 2), 16) * (1 - f))));
		});
		return '#' + c.map(function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
	}

	// Current token values from the controls.
	function readTokens() {
		return {
			accent: $('tk-accent').value,
			bg1: $('tk-bg1').value,
			bg2: $('tk-bg2').value,
			text: $('tk-text').value,
			border: $('tk-border').value,
			radius: parseInt($('tk-radius').value, 10) || 0,
			font: $('tk-font').value
		};
	}

	// Build the custom.css override block from tokens for the given scheme.
	// The folder is per-scheme, so rules load only under their own scheme;
	// dark vars are still scoped to [data-bs-theme=dark] to beat bs5's own dark values.
	function buildCss(t, scheme) {
		var dark = (scheme === 'dark');
		var sel = dark ? '[data-bs-theme="dark"]' : ':root';
		var btnSel = dark ? '[data-bs-theme="dark"] .btn-primary' : '.btn-primary';
		var hover = darken(t.accent, 0.12);
		var active = darken(t.accent, 0.18);

		var vars = [
			'\t--bs-primary: ' + t.accent + ';',
			'\t--bs-primary-rgb: ' + hexToRgb(t.accent) + ';',
			'\t--bs-body-bg: ' + t.bg1 + ';',
			'\t--bs-secondary-bg: ' + t.bg2 + ';',
			'\t--bs-tertiary-bg: ' + t.bg2 + ';',
			'\t--bs-body-color: ' + t.text + ';',
			'\t--bs-border-color: ' + t.border + ';',
			'\t--bs-border-radius: ' + t.radius + 'px;',
			'\t--bs-link-color: ' + t.accent + ';',
			'\t--bs-link-hover-color: ' + hover + ';'
		];
		if (t.font && FONTS[t.font]) {
			vars.push('\t--bs-body-font-family: ' + FONTS[t.font] + ';');
		}
		// bs5 compiles .btn-primary colours to literals, not var(--bs-primary),
		// so the accent must drive the button variables explicitly.
		var btn = [
			'\t--bs-btn-bg: ' + t.accent + ';',
			'\t--bs-btn-border-color: ' + t.accent + ';',
			'\t--bs-btn-hover-bg: ' + hover + ';',
			'\t--bs-btn-hover-border-color: ' + hover + ';',
			'\t--bs-btn-active-bg: ' + active + ';',
			'\t--bs-btn-active-border-color: ' + active + ';'
		];
		var meta = 'accent=' + t.accent + ';bg1=' + t.bg1 + ';bg2=' + t.bg2 +
			';text=' + t.text + ';border=' + t.border + ';radius=' + t.radius + ';font=' + t.font;
		return '/* === theme-editor:begin v1 === */\n' +
			'/* tokens: ' + meta + ' */\n' +
			sel + ' {\n' + vars.join('\n') + '\n}\n' +
			btnSel + ' {\n' + btn.join('\n') + '\n}\n' +
			'/* === theme-editor:end === */\n';
	}

	function scheme() { return $('te-scheme') ? $('te-scheme').value : 'light'; }
	function area() { return $('te-area') ? $('te-area').value : 'admin'; }

	// Fill the base-theme dropdown from window.TE_THEMES for the current area+scheme.
	function fillBases() {
		var sel = $('te-base');
		if (!sel || !window.TE_THEMES) return;
		var a = area(), s = scheme();
		sel.innerHTML = '';
		(window.TE_THEMES || []).forEach(function (t) {
			if (t.area === a && t.scheme === s) {
				var o = document.createElement('option');
				o.value = t.id; o.textContent = t.label || t.id;
				sel.appendChild(o);
			}
		});
		if (!sel.options.length) {
			var o = document.createElement('option');
			o.value = ''; o.textContent = '—'; o.disabled = true;
			sel.appendChild(o);
		}
	}

	// Push the generated CSS into the preview iframe and the save buffer.
	function apply() {
		var css = buildCss(readTokens(), scheme());
		var out = $('te-css');
		if (out) out.value = css;
		var ifr = $('te-preview');
		try {
			var doc = ifr && ifr.contentDocument;
			var live = doc && doc.getElementById('live');
			if (live) live.textContent = css;
		} catch (e) { /* cross-origin or not ready */ }
	}

	// Seed the colour + radius controls from the base theme actually rendered
	// in the iframe, so the editor opens on the base look (no drift).
	function seedFromBase() {
		var ifr = $('te-preview');
		var doc, win;
		try { doc = ifr.contentDocument; win = ifr.contentWindow; } catch (e) { return; }
		if (!doc || !doc.documentElement) return;
		var cs = win.getComputedStyle(doc.documentElement);
		var map = { accent: '--bs-primary', bg1: '--bs-body-bg', bg2: '--bs-tertiary-bg', text: '--bs-body-color', border: '--bs-border-color' };
		Object.keys(map).forEach(function (k) {
			var v = toHex(cs.getPropertyValue(map[k]));
			if (v) $('tk-' + k).value = v;
		});
		// radius from a real rendered button (resolved px)
		var btn = doc.querySelector('.btn');
		if (btn) {
			var r = parseInt(win.getComputedStyle(btn).borderTopLeftRadius, 10);
			if (!isNaN(r)) { $('tk-radius').value = r; syncRadiusLabel(); }
		}
	}

	function syncRadiusLabel() {
		var l = $('tk-radius-val');
		if (l) l.textContent = $('tk-radius').value + 'px';
	}

	// (Re)load the preview iframe for the current area/base/scheme.
	function reloadPreview() {
		var ifr = $('te-preview');
		if (!ifr) return;
		var src = ifr.getAttribute('data-src-base');
		if (!src) return; // standalone harness sets src directly
		var area = $('te-area') ? $('te-area').value : 'admin';
		var base = $('te-base') ? $('te-base').value : '';
		ifr.src = src + '&area=' + encodeURIComponent(area) + '&base=' + encodeURIComponent(base) + '&scheme=' + encodeURIComponent(scheme());
	}

	function onPreviewLoad() {
		seedFromBase();
		apply();
	}

	function bind() {
		['tk-accent', 'tk-bg1', 'tk-bg2', 'tk-text', 'tk-border', 'tk-font'].forEach(function (id) {
			var el = $(id); if (el) el.addEventListener('input', apply);
		});
		var rad = $('tk-radius');
		if (rad) rad.addEventListener('input', function () { syncRadiusLabel(); apply(); });

		['te-area', 'te-scheme'].forEach(function (id) {
			var el = $(id); if (el) el.addEventListener('change', function () { fillBases(); reloadPreview(); });
		});
		var baseSel = $('te-base');
		if (baseSel) baseSel.addEventListener('change', reloadPreview);

		var ifr = $('te-preview');
		if (ifr) ifr.addEventListener('load', onPreviewLoad);

		var reset = $('te-reset');
		if (reset) reset.addEventListener('click', function () { seedFromBase(); apply(); });

		// Sync hidden fields into the save form just before it posts.
		var form = $('te-form');
		if (form) form.addEventListener('submit', function (e) {
			if ($('te-f-area')) $('te-f-area').value = area();
			if ($('te-f-scheme')) $('te-f-scheme').value = scheme();
			if ($('te-f-base')) $('te-f-base').value = $('te-base') ? $('te-base').value : '';
			var name = $('te-name');
			if (name && !/^[a-z0-9_]+$/.test(name.value)) {
				e.preventDefault();
				alert('Name: only a-z, 0-9, _');
			}
		});

		// Initial populate + first preview load.
		fillBases();
		reloadPreview();
		syncRadiusLabel();
	}

	window.themeEditor = { apply: apply, buildCss: buildCss, readTokens: readTokens, seedFromBase: seedFromBase };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bind);
	} else { bind(); }
})();

/* Bootstrap 3 compatibility for Bootstrap 5.3 (MajorDoMo).
   Load after jQuery and bootstrap.bundle.js.
   - copies Bootstrap 3 data attributes (data-toggle, data-target, ...) to data-bs-*;
   - keeps the Bootstrap 3 "in" class in sync with Bootstrap 5 "show" on collapses and fades;
   - marks the active tab link and its list item the way both versions expect;
   - restores the Bootstrap 3 radio/checkbox button groups (data-toggle="buttons"). */
(function () {
	'use strict';

	var TOGGLES = ['modal', 'collapse', 'dropdown', 'tab', 'pill', 'popover', 'tooltip'];
	var OPTIONS = ['target', 'dismiss', 'parent', 'backdrop', 'keyboard', 'placement', 'content', 'trigger', 'html', 'container', 'delay', 'offset', 'animation'];
	var SYNCED = '.collapse, .collapsing, .fade';

	function hasClass(el, name) {
		return (' ' + el.className + ' ').indexOf(' ' + name + ' ') > -1;
	}

	function upgrade(el) {
		if (el.nodeType !== 1) return;
		var toggle = el.getAttribute('data-toggle');
		var dismiss = el.getAttribute('data-dismiss');
		if ((toggle && TOGGLES.indexOf(toggle) > -1) || dismiss || hasClass(el, 'modal') || el.hasAttribute('data-content')) {
			if (toggle && !el.hasAttribute('data-bs-toggle')) el.setAttribute('data-bs-toggle', toggle);
			for (var i = 0; i < OPTIONS.length; i++) {
				var name = OPTIONS[i];
				if (el.hasAttribute('data-' + name) && !el.hasAttribute('data-bs-' + name)) {
					el.setAttribute('data-bs-' + name, el.getAttribute('data-' + name));
				}
			}
		}
		if (toggle === 'tab' || toggle === 'pill') {
			var li = el.parentNode;
			if (li && li.tagName === 'LI' && hasClass(li, 'active') && !hasClass(el, 'active')) el.classList.add('active');
		}
		if (el.matches && el.matches(SYNCED) && hasClass(el, 'in') && !hasClass(el, 'show')) el.classList.add('show');
	}

	function upgradeTree(root) {
		if (root.nodeType !== 1) return;
		upgrade(root);
		var els = root.querySelectorAll('[data-toggle], [data-dismiss], [data-content], .modal, .collapse.in, .fade.in');
		for (var i = 0; i < els.length; i++) upgrade(els[i]);
	}

	function syncClass(el, oldValue) {
		if (!el.matches || !el.matches(SYNCED)) return;
		var was = ' ' + (oldValue || '') + ' ';
		var hadShow = was.indexOf(' show ') > -1, hadIn = was.indexOf(' in ') > -1;
		var show = hasClass(el, 'show'), inn = hasClass(el, 'in');
		if (show !== hadShow && inn !== show) el.classList.toggle('in', show);
		else if (inn !== hadIn && show !== inn) el.classList.toggle('show', inn);
	}

	function start() {
		upgradeTree(document.documentElement);
		new MutationObserver(function (list) {
			for (var i = 0; i < list.length; i++) {
				var m = list[i];
				if (m.type === 'attributes') syncClass(m.target, m.oldValue);
				else for (var j = 0; j < m.addedNodes.length; j++) upgradeTree(m.addedNodes[j]);
			}
		}).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'], attributeOldValue: true });
	}

	// Bootstrap 3 styles the active tab by its list item
	document.addEventListener('shown.bs.tab', function (e) {
		var li = e.target.parentNode;
		if (!li || li.tagName !== 'LI') return;
		var items = li.parentNode.children;
		for (var i = 0; i < items.length; i++) if (items[i] !== li) items[i].classList.remove('active');
		li.classList.add('active');
	});

	// Bootstrap 3 button groups with radio buttons or checkboxes inside
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-toggle="buttons"] .btn') : null;
		if (!btn) return;
		var input = btn.querySelector('input[type="radio"], input[type="checkbox"]');
		if (!input) return;
		if (input.type === 'radio') {
			if (input.checked && hasClass(btn, 'active')) return;
			var group = btn.closest('[data-toggle="buttons"]').querySelectorAll('.btn');
			for (var i = 0; i < group.length; i++) group[i].classList.remove('active');
			btn.classList.add('active');
			input.checked = true;
		} else {
			if (e.target !== input) input.checked = !input.checked;
			btn.classList.toggle('active', input.checked);
		}
		if (e.target !== input) e.preventDefault();
		if (window.jQuery) window.jQuery(input).trigger('change'); else input.dispatchEvent(new Event('change', { bubbles: true }));
	});

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

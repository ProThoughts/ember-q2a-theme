/* Ember theme for Question2Answer. Everything here is an extra: pages work without it. */
(function () {
	'use strict';

	var root = document.documentElement;
	var $1 = function (s, el) { return (el || document).querySelector(s); };
	var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
	var calm = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;

	function save(key, value) {
		try { localStorage.setItem('ember-' + key, value); } catch (e) { /* private browsing */ }
	}

	/* Account menu, and the menu on the left */
	function panel(button, open) {
		var box = document.getElementById(button.getAttribute('data-em-open'));
		if (box) {
			box.hidden = !open;
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
	}

	function closeAll(except) {
		$$('[data-em-open]').forEach(function (b) { if (b !== except) panel(b, false); });
	}

	var phone = window.matchMedia('(max-width:860px)');
	function drawer(open) {
		root.classList.toggle('em-open', open);
		$$('[data-em-side]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
		var to = $1(open ? '.em-side a' : '.em-lead [data-em-side]');
		if (to) to.focus({ preventScroll: true });
	}
	/* Open the answer form: Q2A keeps it closed until its own Answer button is used */
	function answer() {
		var form = $1('#anew'), button = document.getElementById('q_doanswer');
		if (!form) {
			if (button) button.click();
			return;
		}
		if (form.offsetParent === null && button && !form.qa_disabled) button.click();
		form.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
		var field = $1('textarea', form);
		if (field && field.offsetParent) field.focus({ preventScroll: true });
	}

	document.addEventListener('click', function (e) {
		var on = function (s) { return e.target.closest(s); };

		var opener = on('[data-em-open]');
		if (opener) {
			e.preventDefault();
			closeAll(opener);
			panel(opener, opener.getAttribute('aria-expanded') !== 'true');
			return;
		}
		if (on('[data-em-mode]')) {
			root.dataset.mode = root.dataset.mode === 'dark' ? 'light' : 'dark';
			save('mode', root.dataset.mode);
			return;
		}
		if (on('[data-em-side]')) {
			closeAll();
			if (phone.matches) drawer(!root.classList.contains('em-open'));
			return;
		}
		if (!on('.em-pop')) closeAll();
		if (!on('.qa-search')) $$('.em-hits').forEach(function (h) { h.hidden = true; });

		var copy = on('.em-copy');
		if (copy) {
			var code = $1('pre', copy.parentNode), pick = function () { getSelection().selectAllChildren(code); };
			if (navigator.clipboard) navigator.clipboard.writeText(code.textContent.replace(/\n$/, '')).then(function () {
				copy.textContent = words.copied;
				setTimeout(function () { copy.textContent = words.copy; }, 1500);
			}, pick);
			else pick();
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		var open = $1('[data-em-open][aria-expanded=true]');
		closeAll();
		if (open) open.focus();
		else if (root.classList.contains('em-open')) drawer(false);
		$$('.em-hits').forEach(function (h) { h.hidden = true; });
	});

	if (location.hash === '#answer') window.addEventListener('load', answer);

	/* Suggestions while typing, from the same place as "similar questions" on the ask page */
	$$('.qa-search').forEach(function (box) {
		var field = $1('.qa-search-field', box), hits = $1('.em-hits', box), timer, last = '';
		if (!field || !hits) return;

		function show(html, text) {
			hits.innerHTML = html;
			$$('.qa-ask-similar-title', hits).forEach(function (t) { t.remove(); });
			$$('a', hits).forEach(function (a) { a.removeAttribute('target'); });
			if (box.dataset.ask) {
				var form = document.createElement('form'), title = document.createElement('input'), again = title.cloneNode(), button = document.createElement('button');
				form.method = 'post';
				form.action = box.dataset.ask;
				form.style.all = 'unset';
				title.type = again.type = 'hidden';
				title.name = 'title';
				title.value = text;
				again.name = 'doask1';
				again.value = '1';
				button.textContent = box.dataset.askLabel.replace('^', function () { return text; });
				form.append(title, again, button);
				hits.append(form);
			}
			hits.hidden = !hits.childNodes.length;
		}

		field.addEventListener('input', function () {
			clearTimeout(timer);
			var text = field.value.trim();
			if (text.length < 3) {
				last = '';
				hits.hidden = true;
				return;
			}
			timer = setTimeout(function () {
				last = text;
				qa_ajax_post('asktitle', { title: text }, function (lines) {
					if (last === text && lines[0] === '1') show(lines.slice(2).join('\n'), text);
				});
			}, 260);
		});
		field.addEventListener('focus', function () { if (last && hits.childNodes.length) hits.hidden = false; });
	});

	/* The small logo and ask button appear in the bar once the band has scrolled away */
	var band = $1('.em-band');
	if (band && window.IntersectionObserver) {
		new IntersectionObserver(function (seen) {
			root.classList.toggle('em-past', !seen[0].isIntersecting);
		}, { rootMargin: '-52px 0px 0px' }).observe(band);
	}

	/* A copy button on every code block, also in answers and comments added later */
	var main = $1('.qa-main'), words = main && $1('.em-page').dataset;
	function copies() {
		$$('.qa-post-content pre, .qa-c-item-content pre', main).forEach(function (pre) {
			if (pre.parentNode.classList.contains('em-code')) return;
			var box = document.createElement('div'), button = document.createElement('button');
			box.className = 'em-code';
			button.type = 'button';
			button.className = 'em-copy';
			button.textContent = words.copy;
			pre.parentNode.insertBefore(box, pre);
			box.append(pre, button);
			var text = document.createRange();
			text.selectNodeContents(pre);
			if (text.getBoundingClientRect().width > pre.clientWidth - 110) box.className += ' em-long'; // keep the button off the code
		});
	}
	if (main && words.copy) {
		copies();
		if (window.MutationObserver) new MutationObserver(copies).observe(main, { childList: true, subtree: true });
	}

	/* Keep the chosen tab in view on narrow screens */
	$$('.qa-nav-sub').forEach(function (nav) {
		var on = $1('.qa-nav-sub-selected', nav);
		if (on && nav.scrollWidth > nav.clientWidth) nav.scrollLeft += on.getBoundingClientRect().left - nav.getBoundingClientRect().left - 40;
	});

	/* Choosing a best answer also changes the heading and the other answers, so reload once it is saved */
	var answers = $1('#a_list');
	if (answers && window.MutationObserver) {
		var best = function () {
			return $$('.em-best', answers).map(function (a) { return a.id; }).join();
		};
		var before = best();
		new MutationObserver(function () {
			var now = best();
			if (now !== before) {
				before = now;
				location.reload();
			}
		}).observe(answers, { childList: true });
	}

	/* The editor writes in its own small page, so give that page the dark colours too, and keep pictures in shape */
	function inkEditors() {
		var c = window.CKEDITOR, now = getComputedStyle(root), dark = root.dataset.mode === 'dark';
		if (!c) return;
		Object.keys(c.instances).forEach(function (key) {
			var doc = c.instances[key].document && c.instances[key].document.$, style;
			if (!doc || !doc.head) return;
			style = doc.getElementById('em-ink');
			if (!style) {
				style = doc.createElement('style');
				style.id = 'em-ink';
				doc.head.appendChild(style);
			}
			style.textContent = 'img{max-width:100%;object-fit:contain}img[style*=width],img[width]{height:auto!important}' + (dark ? 'html{color-scheme:dark}html,body{background:' + now.getPropertyValue('--ground') + '!important;color:' + now.getPropertyValue('--ink') +
				'!important}a{color:' + now.getPropertyValue('--act') + '}' : '');
		});
	}
	function watchEditors() {
		var c = window.CKEDITOR, add = function (editor) { editor.on('contentDom', inkEditors); };
		if (!c) return;
		Object.keys(c.instances).forEach(function (key) { add(c.instances[key]); });
		c.on('instanceCreated', function (e) { add(e.editor); });
		c.on('instanceReady', inkEditors);
		inkEditors();
		new MutationObserver(inkEditors).observe(root, { attributes: true, attributeFilter: ['data-mode'] });
	}
	if (document.readyState === 'complete') watchEditors();
	else window.addEventListener('load', watchEditors);
})();

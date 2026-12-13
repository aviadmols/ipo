/**
 * Product catalog (page-templates/products-catalog.php): category filter, sort,
 * grid size, and the quick view with previous / next between products.
 *
 * Each card holds its quick view in a <template>. Previous / next follow the
 * grid as it is shown: filtered and sorted. The open product is in the address
 * (#product-123), so it can be shared as a link.
 */
(function () {
	var root = document.querySelector('.ipo-cat');
	var grid = root && root.querySelector('.ipo-cat-grid');
	if (!grid) { return; }

	var rtl = getComputedStyle(root).direction === 'rtl';
	var cards = Array.prototype.slice.call(grid.children);

	function each(selector, fn, scope) {
		Array.prototype.forEach.call((scope || root).querySelectorAll(selector), fn);
	}

	function shown() {
		return cards.filter(function (card) { return !card.hidden; });
	}

	/* ------------------------------------------------------------ Grid size */

	function setView(view) {
		grid.dataset.view = view;
		each('[data-view][aria-pressed]', function (button) {
			button.setAttribute('aria-pressed', String(button.dataset.view === view));
		});
	}

	each('[data-view][aria-pressed]', function (button) {
		button.addEventListener('click', function () {
			setView(button.dataset.view);
			try { localStorage.setItem('ipoCatView', button.dataset.view); } catch (e) {}
		});
	});

	try {
		if (localStorage.getItem('ipoCatView') === 'large') { setView('large'); }
	} catch (e) {}

	/* ----------------------------------------------------- Filter and sort */

	var count = root.querySelector('.ipo-cat-bar__count');
	var select = root.querySelector('.ipo-cat-bar__sort select');

	function filter(cat) {
		cards.forEach(function (card) {
			card.hidden = cat !== '' && card.dataset.cats.split(' ').indexOf(cat) === -1;
		});
		each('[data-cat]', function (button) {
			button.setAttribute('aria-pressed', String(button.dataset.cat === cat));
		});
		var total = shown().length;
		count.textContent = total === 1 ? root.dataset.one : root.dataset.many.replace('%d', total);
	}

	each('[data-cat]', function (button) {
		button.addEventListener('click', function () { filter(button.dataset.cat); });
	});

	var order = {
		index: function (a, b) { return a.dataset.index - b.dataset.index; },
		'new': function (a, b) { return b.dataset.date - a.dataset.date || order.index(a, b); },
		az: function (a, b) { return a.dataset.title.localeCompare(b.dataset.title, document.documentElement.lang); },
		za: function (a, b) { return order.az(b, a); }
	};

	function sort() {
		cards.sort(order[select.value] || order.index).forEach(function (card) { grid.appendChild(card); });
	}

	select.addEventListener('change', sort);
	// The browser may restore an earlier choice on back / reload.
	if (select.value !== 'index') { sort(); }

	/* ---------------------------------------------------------- Quick view */

	var dialog = root.querySelector('.ipo-cat-dialog');
	var view = dialog.querySelector('.ipo-cat-view');
	var position = dialog.querySelector('.ipo-cat-dialog__position');
	var current = null;

	function setHash(hash) {
		history.replaceState(history.state, '', location.pathname + location.search + hash);
	}

	function showImage(index) {
		var images = view.querySelectorAll('.ipo-cat-view__img');
		if (!images.length) { return; }
		index = (index + images.length) % images.length;
		each('.ipo-cat-view__img', function (img, i) { img.classList.toggle('is-active', i === index); }, view);
		each('.ipo-cat-view__thumb', function (thumb, i) {
			thumb.classList.toggle('is-active', i === index);
			if (i === index) { thumb.setAttribute('aria-current', 'true'); } else { thumb.removeAttribute('aria-current'); }
		}, view);
	}

	function activeImage() {
		return Array.prototype.indexOf.call(view.querySelectorAll('.ipo-cat-view__img'), view.querySelector('.ipo-cat-view__img.is-active'));
	}

	function show(card) {
		var list = shown();

		current = card;
		view.textContent = '';
		view.appendChild(document.importNode(card.querySelector('template').content, true));
		view.classList.remove('is-in');
		void view.offsetWidth; // Restart the fade.
		view.classList.add('is-in');
		view.scrollTop = 0;

		position.textContent = (list.indexOf(card) + 1) + ' / ' + list.length;
		dialog.classList.toggle('is-single', list.length < 2);
		setHash('#' + card.id);
	}

	function open(card) {
		if (!card || dialog.open) { return; }
		var width = document.documentElement.clientWidth;

		show(card);
		document.documentElement.classList.add('ipo-cat-lock');
		// Keep the page from jumping sideways when its scrollbar goes away.
		document.body.style.paddingRight = Math.max(0, document.documentElement.clientWidth - width) + 'px';
		dialog.showModal();
	}

	function step(by) {
		var list = shown();
		if (list.length < 2) { return; }
		show(list[(list.indexOf(current) + by + list.length) % list.length]);
	}

	// The whole card opens it; the button in the title is the keyboard's way in.
	grid.addEventListener('click', function (e) {
		var card = e.target.closest('.ipo-cat-card');
		if (card) { open(card); }
	});

	dialog.addEventListener('click', function (e) {
		var thumb = e.target.closest('.ipo-cat-view__thumb');
		var nav = e.target.closest('[data-step]');

		if (e.target === dialog || e.target.closest('.ipo-cat-dialog__close')) {
			dialog.close();
		} else if (nav) {
			step(Number(nav.dataset.step));
		} else if (thumb) {
			showImage(Array.prototype.indexOf.call(thumb.parentNode.children, thumb));
		}
	});

	dialog.addEventListener('keydown', function (e) {
		if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') { return; }
		e.preventDefault();
		step((e.key === 'ArrowLeft') === rtl ? 1 : -1);
	});

	// A swipe on the picture: the next picture, or the next product after the last one.
	var startX = null;
	var startY = null;

	view.addEventListener('touchstart', function (e) {
		var onStage = e.touches.length === 1 && e.target.closest('.ipo-cat-view__stage');
		startX = onStage ? e.touches[0].clientX : null;
		startY = onStage ? e.touches[0].clientY : null;
	}, { passive: true });

	view.addEventListener('touchend', function (e) {
		if (startX === null) { return; }
		var dx = e.changedTouches[0].clientX - startX;
		var dy = e.changedTouches[0].clientY - startY;
		startX = null;
		if (Math.abs(dx) < 45 || Math.abs(dx) < Math.abs(dy) * 1.5) { return; }

		var by = (dx > 0) === rtl ? 1 : -1;
		var target = activeImage() + by;
		if (target < 0 || target >= view.querySelectorAll('.ipo-cat-view__img').length) {
			step(by);
		} else {
			showImage(target);
		}
	}, { passive: true });

	dialog.addEventListener('close', function () {
		document.documentElement.classList.remove('ipo-cat-lock');
		document.body.style.paddingRight = '';
		setHash('');
		if (current && !current.hidden) {
			current.querySelector('.ipo-cat-card__open').focus({ preventScroll: true });
			current.scrollIntoView({ block: 'nearest' });
		}
		view.textContent = '';
		current = null;
	});

	function openFromHash() {
		var match = /^#product-\d+$/.test(location.hash) && document.getElementById(location.hash.slice(1));
		if (match && cards.indexOf(match) !== -1) { open(match); }
	}

	window.addEventListener('hashchange', openFromHash);
	openFromHash();
})();

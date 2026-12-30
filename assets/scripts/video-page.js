/**
 * Video page (page-templates/video-page.php): the picture turns into the
 * YouTube player on click. Nothing loads from the player before that.
 * Below it: the "save to calendar" menu and the language switch.
 */
(function () {
	document.querySelectorAll('.ipo-video__player').forEach(function (player) {
		var link = player.querySelector('.ipo-video__play');
		var img = link.querySelector('img[data-fallback]');

		// A video without a large picture gets YouTube's 120px grey one.
		if (img) {
			var check = function () {
				if (img.naturalWidth <= 120 && img.src !== img.dataset.fallback) img.src = img.dataset.fallback;
			};
			if (img.complete) check();
			else {
				img.addEventListener('load', check);
				img.addEventListener('error', check);
			}
		}

		link.addEventListener('click', function (e) {
			// A new tab or window was asked for: let the link do it.
			if (e.ctrlKey || e.metaKey || e.shiftKey) return;
			e.preventDefault();

			var frame = document.createElement('iframe');
			frame.src = 'https://www.youtube.com/embed/' + encodeURIComponent(player.dataset.video) + '?autoplay=1&playsinline=1&rel=0';
			frame.title = player.dataset.title;
			frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			frame.referrerPolicy = 'strict-origin-when-cross-origin';
			frame.allowFullscreen = true;
			player.replaceChildren(frame);
			frame.focus();
		});
	});

	/* ------------------------------------------------------ Calendar menu */

	var menus = document.querySelectorAll('.ipo-video__calendar');

	function closeMenus(except) {
		menus.forEach(function (menu) {
			if (menu !== except) menu.open = false;
		});
	}

	document.addEventListener('click', function (e) {
		closeMenus(e.target.closest('.ipo-video__menu a') ? null : e.target.closest('.ipo-video__calendar'));
	});
	document.addEventListener('keydown', function (e) {
		var open = e.key === 'Escape' && document.querySelector('.ipo-video__calendar[open]');
		if (!open) return;
		open.open = false;
		open.querySelector('summary').focus();
	});

	/* ---------------------------------------------------- Language switch */

	var bodies = document.querySelectorAll('.ipo-video__body');
	var upcoming = document.querySelector('.ipo-video-upcoming');
	var upcomingEn = null;
	var loading = null;
	var current = '';

	document.querySelectorAll('.ipo-video__switch').forEach(function (button) {
		button.addEventListener('click', function () {
			current = button.dataset.to;
			bodies.forEach(function (body) {
				body.hidden = body.dataset.lang !== current;
			});
			closeMenus();
			var back = document.querySelector('.ipo-video__body:not([hidden]) .ipo-video__switch');
			if (back) back.focus({ preventScroll: true });

			showUpcoming();
			if (current === 'en' && upcoming && upcoming.dataset.enHome && !loading) {
				// On failure the Hebrew carousel stays, and the next switch tries again.
				loading = loadUpcoming().then(showUpcoming, function () { loading = null; });
			}
		});
	});

	function showUpcoming() {
		if (!upcomingEn) return;
		var en = current === 'en';
		upcoming.hidden = en;
		upcomingEn.hidden = !en;
		window.jQuery(en ? upcomingEn : upcoming).find('.upcoming-slider').trigger('refresh.owl.carousel');
	}

	// The same carousel from the English home page, with the slider settings of
	// the Hebrew one (assets/scripts/main.js) in the other direction.
	function loadUpcoming() {
		var page = fetch(upcoming.dataset.enHome).then(function (res) {
			if (!res.ok) throw new Error(res.status);
			return res.text();
		});

		return Promise.all([page, sliderOptions()]).then(function (all) {
			var section = new DOMParser().parseFromString(all[0], 'text/html').querySelector('.upcoming_area');
			if (!section) throw new Error('no carousel');

			// The entrance animations only know what was there on page load.
			section.querySelectorAll('[data-aos]').forEach(function (el) {
				el.classList.add('aos-init', 'aos-animate');
			});

			var box = document.createElement('div');
			box.className = 'ipo-video-upcoming';
			box.lang = 'en-US';
			box.dir = 'ltr';
			box.appendChild(document.importNode(section, true));
			upcoming.after(box);

			var $ = window.jQuery;
			$(box).find('.upcoming-slider').owlCarousel($.extend(true, {}, all[1], { rtl: false }));
			if (window.ipoUpcomingLazy) window.ipoUpcomingLazy($(box).find('.upcoming_area[data-rest-ids]'));
			upcomingEn = box;
		});
	}

	// The site's scripts start on the first interaction, so wait for the slider.
	function sliderOptions() {
		return new Promise(function (resolve, reject) {
			var tries = 0;
			(function check() {
				var $ = window.jQuery;
				var owl = $ && $(upcoming).find('.upcoming-slider').data('owl.carousel');
				if (owl) resolve(owl.options);
				else if (++tries > 100) reject(new Error('no slider'));
				else setTimeout(check, 100);
			})();
		});
	}
})();

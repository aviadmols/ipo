/**
 * Video page (page-templates/video-page.php): the picture turns into the
 * YouTube player on click. Nothing loads from the player before that.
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
})();

/**
 * The "more images" picker of a product (includes/ipo-products-admin.php).
 */
jQuery(function ($) {
	var $list = $('#ipo-product-gallery');
	var $ids = $('#ipo-product-gallery-ids');
	var frame;

	if (!$list.length) { return; }

	function save() {
		$ids.val($list.children().map(function () { return $(this).data('id'); }).get().join(','));
	}

	function add(id, src) {
		if ($list.children('[data-id="' + id + '"]').length) { return; }
		$('<li>').attr('data-id', id)
			.append($('<img>', { src: src, alt: '' }))
			.append($('<button>', { type: 'button', 'aria-label': 'הסרת התמונה', html: '&times;' }))
			.appendTo($list);
	}

	$('#ipo-product-gallery-add').on('click', function () {
		if (!frame) {
			frame = wp.media({ title: 'תמונות נוספות למוצר', button: { text: 'הוספה למוצר' }, library: { type: 'image' }, multiple: 'add' });
			frame.on('select', function () {
				frame.state().get('selection').each(function (image) {
					var data = image.toJSON();
					add(data.id, data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url);
				});
				save();
			});
			frame.on('open', function () { frame.state().get('selection').reset(); });
		}
		frame.open();
	});

	$list.on('click', 'button', function () {
		$(this).parent().remove();
		save();
	});

	$list.sortable({ update: save });
});

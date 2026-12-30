/* Home page "upcoming" strip: the page renders only the first program cards;
   the rest (data-rest-ids on the section) are fetched a batch at a time while
   the visitor moves through the slider. Server side: includes/ipo-upcoming-lazy.php */
// Also called for a strip that is added later (assets/scripts/video-page.js).
window.ipoUpcomingLazy = function ($section) {
    var $ = jQuery;
    if (!$section.length) return;

    var $slider = $section.find('.upcoming-slider').first();
    var rest = String($section.attr('data-rest-ids') || '').split(',').filter(Boolean);
    var url = $section.attr('data-cards-url');
    var lang = $section.attr('data-lang') || '';
    var batch = parseInt($section.attr('data-batch'), 10) || 8;
    var loading = false;

    function addCards(html) {
        var $cards = $($.parseHTML(html)).filter('.loop-program');
        if (!$cards.length) return;
        // AOS only reveals what it saw on page load: show the new cards as already animated
        $cards.find('[data-aos]').addBack('[data-aos]').addClass('aos-init aos-animate');

        if ($slider.data('owl.carousel')) {
            $cards.each(function () { $slider.trigger('add.owl.carousel', [this]); });
            $slider.trigger('refresh.owl.carousel');
        } else {
            $slider.append($cards);
        }
    }

    function loadMore() {
        if (loading || !rest.length) return;
        loading = true;
        var ids = rest.splice(0, batch);
        $.ajax({ url: url, type: 'GET', dataType: 'json', data: { action: 'ipo_upcoming_cards', ids: ids.join(','), lang: lang } })
            .done(function (res) {
                if (res && res.success && res.data && res.data.html) addCards(res.data.html);
                // a batch whose programs all ended renders nothing: keep going
                if (res && res.success && !(res.data && res.data.html)) setTimeout(loadMore, 0);
            })
            .fail(function () { rest = ids.concat(rest); }) // retried on the next move
            .always(function () { loading = false; });
    }

    // Phones show the first 4 cards without a slider: nothing to load there.
    function isPhone() { return window.matchMedia('(max-width: 768px)').matches; }

    // Fetch the next batch while the visitor is still two screens of cards from the end.
    $slider.on('changed.owl.carousel', function (e) {
        if (isPhone() || !e.item || !e.property || e.property.name !== 'position') return;
        var size = (e.page && e.page.size) || 4;
        if (e.item.index + size * 2 >= e.item.count) loadMore();
    });
};

jQuery(function ($) {
    window.ipoUpcomingLazy($('.upcoming_area[data-rest-ids]').first());
});

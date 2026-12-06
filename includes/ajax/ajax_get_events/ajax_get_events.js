jQuery(window).on('load', function() {

    (function($) {

        function request_events_ajax($events) {

            $ajax_container = $('.ajax-calendar-events');
            $ajax_container.addClass('loading');
            $ajax_container.closest('.calendar_area').addClass('section-loading');

            $data = {
                action: 'ajax_get_events',
                events: $events,
            };

            console.log('starting get_events ajax for events:' + $events);

            $.ajax({
                url: ajax_get_events.ajaxurl,
                type: "get",
                dataType: "json",
                data: $data,
                success: function(response) {

                    console.log('AJAX success, messages ' + response.message);

                    $ajax_container.html(response.data.content);

                    if (!response.data.count) {
                        $ajax_container.addClass('no-more-results');
                    }

                    reveal_events($ajax_container);

                    //$ajax_container.removeClass('loading');
                    $ajax_container.closest('.calendar_area').removeClass('section-loading');

                },
                error: function(xhr, ajaxOptions, thrownError) {
                    console.log('AJAX Failed ' + xhr.status);
                    console.log(xhr.responseText);
                    $ajax_container.removeClass('loading');
                    $ajax_container.closest('.calendar_area').removeClass('section-loading');

                }
            });


        }



        $('body').on('click', '[data-ajax-trigger][data-events] label', function(e) {
            console.log('clicked');
            $events = $(this).closest('[data-ajax-trigger][data-events]').attr('data-events');

            console.log($events);
            // if ($events)
            //     request_events_ajax($events);


            toggleDaysEvents($events);

        });

        $(document).on('click', '.calendar_area .splide__arrow[disabled] svg', function(e) {
            //$(document).on('click', '.calendar_area .splide__arrow svg', function(e) {

            // ---- ADDED ----
            // Check if .splide__list, which is the child of .splide__track is at the edge of the container
            // If it is, then we need to load the next month
            /*
            $parent = $(this).closest('.splide__arrow');
            $splide_track = $(this).closest('.splide__track');
            $splide_list = $splide_track.find('.splide__list');

            $splide_list_width = $splide_list.width();
            $splide_track_width = $splide_track.width();

            //$splide_list_left = $splide_list.position().left;
            // Find different solution. $splide_list is not defined
            $splide_list_left = $splide_track.position().left;
            $splide_list_right = $splide_list_left + $splide_list_width;

            $splide_track_left = $splide_track.position().left;
            $splide_track_right = $splide_track_left + $splide_track_width;

            console.log('splide_list_left ' + $splide_list_left);
            console.log('splide_list_right ' + $splide_list_right);
            console.log('splide_track_left ' + $splide_track_left);
            console.log('splide_track_right ' + $splide_track_right);

            if ($parent.hasClass('splide__arrow--prev') && $splide_list_left >= $splide_track_left) {
                e.preventDefault();
                console.log('prev');
                $('.calendar_area .ajax-get-month-trigger .prev.trigger').trigger('click');
                $parent.addClass('load-next');

            } else if ($parent.hasClass('splide__arrow--next') && $splide_list_right <= $splide_track_right) {
                e.preventDefault();
                console.log('next');
                $('.calendar_area .ajax-get-month-trigger .next.trigger').trigger('click');
                $parent.addClass('load-next');

            }


            */
            // ---- ----- ----


            $parent = $(this).closest('.splide__arrow');

            if ($parent.hasClass('splide__arrow--prev') && $parent.hasClass('load-next')) {
                $('.calendar_area .ajax-get-month-trigger .prev.trigger').trigger('click');
            } else if ($parent.hasClass('splide__arrow--next') && $parent.hasClass('load-next')) {
                $('.calendar_area .ajax-get-month-trigger .next.trigger').trigger('click');
            }

            $parent.addClass('load-next');

        });

    })(jQuery);

});

// Switching days in the home calendar strip.
// All events of the month are already in the page, so nothing is fetched: fade the
// list out, swap which cards show while it is invisible (holding its height so the
// page below does not move), rebuild the slider in place, then ease to the new
// height and fade the cards back in. Only the latest call finishes, because on load
// both the auto-selected day's click and 'item_activated' call this.
var ipoDaySwapToken = 0;

function toggleDaysEvents($events) {

    var $ = jQuery;
    var $c = $('.ajax-calendar-events');
    if (!$c.length) {
        return;
    }

    var token = ++ipoDaySwapToken;
    var ids = $events ? String($events).split(',').filter(Boolean) : [];
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var FADE_OUT = reduceMotion ? 0 : 200;
    var SETTLE = reduceMotion ? 0 : 350;

    $('.calendar_area .splide__arrow').removeClass('load-next');

    // Freeze the current height and fade out.
    $c.css({ height: '', overflow: '', transition: '' });
    $c.css('min-height', $c.outerHeight() + 'px');
    $c.removeClass('ipo-day-in loading').addClass('ipo-day-out');

    setTimeout(function() {
        if (token !== ipoDaySwapToken) {
            return;
        }

        var from = $c.outerHeight();

        if ($c.hasClass('slick-initialized')) {
            $c.slick('unslick');
        }

        // A card's data-event_id can hold several ids separated by commas.
        var shown = 0;
        $c.find('.loop-calendar-horizontal-event').each(function() {
            var cardIds = String($(this).attr('data-event_id') || '').split(',');
            var show = false;
            for (var i = 0; i < cardIds.length; i++) {
                if (cardIds[i] && ids.indexOf(cardIds[i]) !== -1) {
                    show = true;
                    break;
                }
            }
            $(this).toggle(show).toggleClass('revealed', show);
            if (show) {
                shown++;
            }
        });

        $('.calendar_area .events-no-results').toggle(shown === 0);

        if (shown) {
            calendar_slider();
            $c.find('.loop-calendar-horizontal-event:not(.revealed)').hide();
        }

        // Measure the new height, then ease from the old one to it.
        $c.css('min-height', '');
        var to = $c.outerHeight();

        $c.removeClass('ipo-day-out').addClass('ipo-day-in');

        if (SETTLE && Math.abs(to - from) > 1) {
            $c.css({ height: from + 'px', overflow: 'hidden' });
            $c[0].offsetHeight; // apply the start height before transitioning
            $c.css({ transition: 'height ' + SETTLE + 'ms ease, opacity .2s ease', height: to + 'px' });
            setTimeout(function() {
                if (token === ipoDaySwapToken) {
                    $c.css({ height: '', overflow: '', transition: '' });
                    if ($c.hasClass('slick-initialized')) {
                        $c.slick('setPosition');
                    }
                }
            }, SETTLE + 30);
        }
    }, FADE_OUT);
}

function calendar_slider() {

    console.log('running calendar_slider');
    $rtl = true;
    // Check html lang
    if ($('html').attr('lang') == 'en-US') {
        $rtl = false;
    }
    // Guard against double-init: re-initializing Slick on an already
    // initialized element skips buildOut() and leaves $slides null, which
    // throws "initADA: Cannot read properties of null (reading 'add')".
    if ($('.calendar-slider').hasClass('slick-initialized')) {
        $('.calendar-slider').slick('unslick');
    }
    $('.calendar-slider').not('.slick-initialized').slick({
        slidesToShow: 1,
        slidesToScroll: 1,
        // autoplay: true,
        autoplaySpeed: 2000,
        arrows:  true,
  nav: true,
    navText: [
                    '<img src="/wp-content/uploads/2022/09/arrow_right.svg" alt="">',
                    '<img src="/wp-content/uploads/2022/09/arrow_left.svg" alt="">'
                ],
infinite: false,
        dots: false,
        rtl: $rtl,
        slide: '.revealed',
        variableWidth: true,
        swipe: true,
        responsive: [{
                breakpoint: 990,
                settings: {
                    slidesToShow: 2,
                }
            },
            {
                breakpoint: 600,
                settings: {
                    slidesToShow: 1,
                    variableWidth: false,
                }
            }
        ]
    });

}
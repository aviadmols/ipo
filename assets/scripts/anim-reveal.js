jQuery(document).ready(function($) {


    // Go over all h1 and h2 elements, wrap each letter in a span '.letter' and then the whole container in a span '.letters'
    $('.home .animate-letters').each(function() {
      

        var $this = $(this);
        var $letters = $(this);
        var $rtl = $('html').attr('lang') == 'en-US' ? false : true;
        // Find if the element already has a child with class 'letters'

            if ($this.find('.letters').length) {
                // select the existing element
                $letters = $this.find('.letters');
            } else {
                // Wrap the text inside the element in a span '.letters'
                $this.wrapInner('<span class="letters"></span>');
                // Select the newly created element
                $letters = $this.find('.letters');
            }


            // Split the text inside .letters into spans '.letter' (letters, numbers, apostrophes, spaces).
            // The letters of each word sit together in a '.word' span that can't break, so on a
            // narrow screen a heading wraps between words only, never in the middle of one.
            $letters.each(function() {
                var esc = function(c) { return $('<div>').text(c).html(); };
                var html = $(this).text().replace(/\s+/g, ' ').trim().split(' ').map(function(word) {
                    var letters = Array.from(word).map(function(c) {
                        return /[^\x00-\x80]|\w|'/.test(c) ? "<span class='letter'>" + esc(c) + "</span>" : esc(c);
                    }).join('');
                    return "<span class='word'>" + letters + "</span>";
                }).join("<span class='letter letter-space'> </span>");
                $(this).html(html);
            });

            // If RTL is set to false, reverse the order of the letters
            if (!$rtl) {
                // Get letter spans
            }

        
        // Add the class 'title-rendered' to the element
        $this.addClass('title-rendered');

        // Add unique ID to the element
        $this.attr('id', 'title-rendered-' + Math.floor(Math.random() * 1000000));

    });

    $(window).on('scroll load', function() {

        $('.title-rendered:not(.title-animated)').each(function() {
            if (isScrolledIntoView($(this), 120)) {

                $(this).addClass('title-animated');

                // Get unique ID of the element
                var element_id = $(this).attr('id');

                // get the element selector from $(this).find('.letter')
                var letter_selector = '#' + element_id + ' .letter';
                var parent_selector = '#' + element_id;

                var delay = 0;

                // Set timeout

                setTimeout(function() {

                    anime.timeline({ loop: false })
                        .add({
                            targets: letter_selector,
                            rotateY: [-90, 0],
                            rotateX: [0, 0],
                            duration: 1000,
                            delay: (el, i) => 50 * i
                        });
                    // add class 'title-animated' to the element
                }, delay);

            } else {

            }
        });

    });

    function tryPlayLinksAreaLottie($section) {
        if (!$section || !$section.length || $section.data('links-lottie-played')) return;
        var el = $section.find('#links_areaLottie, [id*="links_areaLottie"]').get(0) || $section.find('lottie-player').get(0);
        if (el && typeof el.play === 'function') {
            el.play();
            $section.data('links-lottie-played', true);
        }
    }

    $(window).on('scroll load', function() {
        $('[data-load-on-view]').each(function() {
            var $el = $(this);
            if (isScrolledIntoView($el, 900)) {
                $el.addClass('loaded');
                if ($el.hasClass('links_area')) tryPlayLinksAreaLottie($el);
            } else {
                $el.removeClass('loaded');
            }
        });
    });

    // When cached or not logged in, Lottie DOM may appear late: retry playing links_area Lottie
    setTimeout(function() {
        $('.links_area.loaded').each(function() { tryPlayLinksAreaLottie($(this)); });
    }, 800);
    setTimeout(function() {
        $('.links_area.loaded').each(function() { tryPlayLinksAreaLottie($(this)); });
    }, 2000);
});

/* ************************ */
/* REVEAL ANIMATION (WOW)   */
/* Migrated from admin code-manager snippet ID 25942 — this was the ONLY active */
/* WOW init (the legacy block below stayed commented out). Keep a single init.   */
/* ************************ */
jQuery(document).ready(function ($) {

    $('.animate_wow').addClass('wow fadeInUp');
    var lastScrollTop = 0;
    $(window).scroll(function () {
        var st = $(this).scrollTop();
        if (st > lastScrollTop) {
            $('.animate_wow').addClass('no-wow fadeInUp').removeClass('fadeInDown');
        }
        lastScrollTop = st;
    });

    // NOTE: assets/scripts/wow.js ships EMPTY in this theme, so the global WOW is
    // undefined and these reveals never actually run. Guard so it doesn't throw a
    // ReferenceError on every page (it threw before too, inside admin snippet
    // 25942). To enable WOW reveals, load a real wow.js; otherwise the
    // .animate_wow elements simply display without the entrance animation.
    if (typeof WOW !== 'undefined') {
        WOW.prototype.addBox = function (element) {
            this.boxes.push(element);
        };

        var wow = new WOW({
            boxClass: 'wow',
            animateClass: 'animated',
            offset: 100,
            mobile: true,
            live: true
        });

        wow.init();

        $('.wow-w').on('scrollSpy:exit', function () {
            $(this).css({ 'visibility': 'hidden', 'animation-name': 'none' }).removeClass('animated');
            wow.addBox(this);
        }).scrollSpy();
    }

});

/* Legacy variant (kept commented for reference): */
/*
jQuery(document).ready(function($) {

    $(".animate_wow").addClass("wow fadeInUp");
    var lastScrollTop = 0;
    $(window).scroll(function(event) {
        var st = $(this).scrollTop();
        if (st > lastScrollTop) {
            // downscroll code
            $(".animate_wow").addClass("wow fadeInUp").removeClass("fadeInDown");
        } else {
            // upscroll code
            $(".animate_wow").addClass("wow fadeInDown").removeClass("fadeInUp");
        }
        lastScrollTop = st;
    });

    // Helper function for add element box list in WOW
    WOW.prototype.addBox = function(element) {
        this.boxes.push(element);
    };

    var wow = new WOW({
        boxClass: 'wow', // default
        animateClass: 'animated', // default
        offset: 100, // default
        mobile: true, // default
        live: true // default
    });

    wow.init();

    // $('.wow').on('scrollSpy:exit', function() {
    // 	$(this).css({
    // 		'visibility': 'hidden',
    // 		'animation-name': 'none'
    // 	}).removeClass('animated');
    // 	wow.addBox(this);
    // }).scrollSpy();

});
*/
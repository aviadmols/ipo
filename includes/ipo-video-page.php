<?php
/**
 * Video page: a YouTube video (or live broadcast) on top, texts below it.
 *
 * Pages that use the template "עמוד סרטון" (page-templates/video-page.php):
 * - the link to the video and the line under the title: the box "סרטון" below;
 * - the picture behind the play button: the page's main image, or else the
 *   video's own picture on YouTube;
 * - the texts: the page's content, and in the box the same in English;
 * - the date for "save to calendar": the box;
 * - the carousel at the bottom: the home page's (parts/section-upcoming.php).
 *
 * Styles: assets/styles/video-page.css
 * Script: assets/scripts/video-page.js (both on that template only)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_VIDEO_TEMPLATE = 'page-templates/video-page.php';
const IPO_VIDEO_URL      = '_ipo_video_url';
const IPO_VIDEO_SUBTITLE = '_ipo_video_subtitle';
const IPO_VIDEO_START    = '_ipo_video_start'; // Israel time, 2027-01-06T20:00.
const IPO_VIDEO_END      = '_ipo_video_end';

const IPO_VIDEO_EN_TITLE    = '_ipo_video_en_title';
const IPO_VIDEO_EN_SUBTITLE = '_ipo_video_en_subtitle';
const IPO_VIDEO_EN_CONTENT  = '_ipo_video_en_content';

require_once __DIR__ . '/ipo-video-page-seed.php';

/**
 * The ID in any kind of YouTube link: watch, live, youtu.be, embed, shorts.
 */
function ipo_video_id( $url ) {
	$pattern = '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:live/|embed/|shorts/|v/|watch\?(?:[^#]*&)?v=))([\w-]{11})(?![\w-])~i';
	return preg_match( $pattern, (string) $url, $match ) ? $match[1] : '';
}

/* -------------------------------------------------------------------------
 * Page
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', 'ipo_video_enqueue', 30 );
function ipo_video_enqueue() {
	if ( ! is_page_template( IPO_VIDEO_TEMPLATE ) ) {
		return;
	}

	$uri = get_stylesheet_directory_uri();
	$dir = get_stylesheet_directory();

	wp_enqueue_style( 'ipo-video-page', $uri . '/assets/styles/video-page.css', array(), filemtime( $dir . '/assets/styles/video-page.css' ) );
	wp_enqueue_script( 'ipo-video-page', $uri . '/assets/scripts/video-page.js', array(), filemtime( $dir . '/assets/scripts/video-page.js' ), true );
}

// Runs on page load, not on the first interaction (includes/ipo-delay-js.php),
// so the first click on the play button already plays.
add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		return 'ipo-video-page' === $handle ? str_replace( '<script ', '<script data-ipo-nodelay defer ', $tag ) : $tag;
	},
	10,
	2
);

// The menu sits on white, so it takes the site's dark-text look.
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_page_template( IPO_VIDEO_TEMPLATE ) ) {
			$classes[] = 'white-intro';
		}
		return $classes;
	}
);

/* -------------------------------------------------------------------------
 * Texts and languages
 * ---------------------------------------------------------------------- */

/**
 * The page's texts by language, the page's own language first. English is there
 * when the box has an English title; the visitor switches on the same URL.
 */
function ipo_video_texts( $page_id ) {
	$own   = defined( 'ICL_LANGUAGE_CODE' ) && 'en' === ICL_LANGUAGE_CODE ? 'en' : 'he';
	$texts = array(
		$own => array(
			'title'    => get_the_title( $page_id ),
			'subtitle' => trim( (string) get_post_meta( $page_id, IPO_VIDEO_SUBTITLE, true ) ),
		),
	);

	$title_en = trim( (string) get_post_meta( $page_id, IPO_VIDEO_EN_TITLE, true ) );
	if ( 'he' === $own && '' !== $title_en ) {
		$texts['en'] = array(
			'title'    => $title_en,
			'subtitle' => trim( (string) get_post_meta( $page_id, IPO_VIDEO_EN_SUBTITLE, true ) ),
			'content'  => wpautop( wptexturize( (string) get_post_meta( $page_id, IPO_VIDEO_EN_CONTENT, true ) ) ),
		);
	}

	return $texts;
}

/* -------------------------------------------------------------------------
 * Save to calendar
 * ---------------------------------------------------------------------- */

/**
 * Start and end of the broadcast in UTC, or null without a date. The box holds
 * Israel time; the site's own timezone is a fixed offset, wrong in winter.
 */
function ipo_video_times( $page_id ) {
	$zone  = new DateTimeZone( 'Asia/Jerusalem' );
	$start = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', (string) get_post_meta( $page_id, IPO_VIDEO_START, true ), $zone );
	if ( ! $start ) {
		return null;
	}

	$end = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', (string) get_post_meta( $page_id, IPO_VIDEO_END, true ), $zone );
	if ( ! $end || $end <= $start ) {
		$end = $start->modify( '+2 hours' );
	}

	$utc = new DateTimeZone( 'UTC' );
	return array(
		'start' => $start->setTimezone( $utc ),
		'end'   => $end->setTimezone( $utc ),
	);
}

/**
 * The event as calendars show it.
 */
function ipo_video_event( $page_id, $title, $lang ) {
	$url = get_permalink( $page_id );
	return array(
		'title'    => wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) . ( 'en' === $lang ? ' | Israel Philharmonic' : ' | הפילהרמונית הישראלית' ),
		'details'  => ( 'en' === $lang ? 'Watch here: ' : 'לצפייה: ' ) . $url,
		'location' => $url,
	);
}

function ipo_video_google_url( $times, $event ) {
	return 'https://calendar.google.com/calendar/render?' . http_build_query(
		array(
			'action'   => 'TEMPLATE',
			'text'     => $event['title'],
			'dates'    => $times['start']->format( 'Ymd\THis\Z' ) . '/' . $times['end']->format( 'Ymd\THis\Z' ),
			'details'  => $event['details'],
			'location' => $event['location'],
		),
		'',
		'&',
		PHP_QUERY_RFC3986
	);
}

function ipo_video_ics( $page_id, $times, $event ) {
	$text = function ( $value ) {
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\\;', '\\,', '\\n' ), $value );
	};

	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Israel Philharmonic//Video page//EN',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		'UID:ipo-video-' . $page_id . '@ipo.co.il',
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . $times['start']->format( 'Ymd\THis\Z' ),
		'DTEND:' . $times['end']->format( 'Ymd\THis\Z' ),
		'SUMMARY:' . $text( $event['title'] ),
		'DESCRIPTION:' . $text( $event['details'] ),
		'LOCATION:' . $text( $event['location'] ),
		'URL:' . $event['location'],
		'END:VEVENT',
		'END:VCALENDAR',
	);

	// A line holds 75 bytes at most; the rest continues after a space.
	$out = '';
	foreach ( $lines as $line ) {
		while ( strlen( $line ) > 75 ) {
			$part = mb_strcut( $line, 0, 75, 'UTF-8' );
			$out .= $part . "\r\n";
			$line = ' ' . substr( $line, strlen( $part ) );
		}
		$out .= $line . "\r\n";
	}
	return $out;
}

/**
 * admin-ajax: ?action=ipo_video_ics&id=1&in=en: the event as a calendar file.
 */
add_action( 'wp_ajax_ipo_video_ics', 'ipo_video_ics_ajax' );
add_action( 'wp_ajax_nopriv_ipo_video_ics', 'ipo_video_ics_ajax' );
function ipo_video_ics_ajax() {
	$page_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$lang    = isset( $_GET['in'] ) && 'en' === $_GET['in'] ? 'en' : 'he';
	$times   = 'publish' === get_post_status( $page_id ) && IPO_VIDEO_TEMPLATE === get_page_template_slug( $page_id ) ? ipo_video_times( $page_id ) : null;
	if ( ! $times ) {
		wp_die( '', '', array( 'response' => 404 ) );
	}

	$title_en = 'en' === $lang ? trim( (string) get_post_meta( $page_id, IPO_VIDEO_EN_TITLE, true ) ) : '';
	$title    = '' !== $title_en ? $title_en : get_the_title( $page_id );

	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="israel-philharmonic-live.ics"' );
	echo ipo_video_ics( $page_id, $times, ipo_video_event( $page_id, $title, $lang ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

/**
 * The buttons under the video: save to calendar, and the other language.
 */
function ipo_video_render_actions( $page_id, $lang, $title, $has_switch ) {
	$en    = 'en' === $lang;
	$times = ipo_video_times( $page_id );
	if ( $times && $times['end'] < new DateTimeImmutable( 'now' ) ) {
		$times = null; // It is over.
	}
	if ( ! $times && ! $has_switch ) {
		return;
	}
	?>
	<div class="ipo-video__actions">
		<?php if ( $times ) : ?>
			<details class="ipo-video__calendar">
				<summary class="ipo-video__button">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3.5 5.5h17v15h-17zM3.5 10h17M8 3v4.5M16 3v4.5M12 12.5v5M9.5 15h5"/></svg>
					<?php echo $en ? 'Save to calendar' : 'שמירה ליומן'; ?>
				</summary>
				<div class="ipo-video__menu">
					<a href="<?php echo esc_url( ipo_video_google_url( $times, ipo_video_event( $page_id, $title, $lang ) ) ); ?>" target="_blank" rel="noopener">Google Calendar</a>
					<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=ipo_video_ics&id=' . $page_id . '&in=' . $lang ) ); ?>">Apple / Outlook</a>
				</div>
			</details>
		<?php endif; ?>
		<?php if ( $has_switch ) : ?>
			<button type="button" class="ipo-video__button ipo-video__switch" data-to="<?php echo $en ? 'he' : 'en'; ?>" lang="<?php echo $en ? 'he' : 'en'; ?>"><?php echo $en ? 'עברית' : 'English'; ?></button>
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Edit screen
 * ---------------------------------------------------------------------- */

add_action( 'add_meta_boxes_page', 'ipo_video_add_box' );
function ipo_video_add_box( $post ) {
	if ( IPO_VIDEO_TEMPLATE === get_page_template_slug( $post ) ) {
		add_meta_box( 'ipo-video', 'סרטון', 'ipo_video_render_box', 'page', 'normal', 'high' );
	}
}

function ipo_video_render_box( $post ) {
	wp_nonce_field( 'ipo_video_save', 'ipo_video_nonce' );

	$input = function ( $key, $label, $type = 'text', $dir = 'rtl' ) use ( $post ) {
		$name = ltrim( $key, '_' );
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="%3$s" id="%1$s" name="%1$s" dir="%4$s" value="%5$s"%6$s></p>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $dir ),
			esc_attr( get_post_meta( $post->ID, $key, true ) ),
			'datetime-local' === $type ? '' : ' class="widefat"'
		);
	};

	$input( IPO_VIDEO_URL, 'קישור לסרטון ב-YouTube', 'url', 'ltr' );
	$input( IPO_VIDEO_SUBTITLE, 'שורה מתחת לכותרת' );
	echo '<p class="description">התמונה שמאחורי כפתור ה-Play היא התמונה הראשית של העמוד. בלי תמונה ראשית מוצגת התמונה של הסרטון מ-YouTube.</p>';

	echo '<hr><h3>שמירה ליומן</h3>';
	$input( IPO_VIDEO_START, 'התחלה (שעון ישראל)', 'datetime-local', 'ltr' );
	$input( IPO_VIDEO_END, 'סיום (שעון ישראל)', 'datetime-local', 'ltr' );
	echo '<p class="description">בלי מועד התחלה, ואחרי מועד הסיום, הכפתור לא מוצג. בלי מועד סיום: שעתיים.</p>';

	echo '<hr><h3>אנגלית</h3><p class="description">כשיש כותרת באנגלית מוצג בעמוד כפתור English, שמחליף את הטקסטים בלי לעבור לכתובת אחרת.</p>';
	$input( IPO_VIDEO_EN_TITLE, 'כותרת באנגלית', 'text', 'ltr' );
	$input( IPO_VIDEO_EN_SUBTITLE, 'שורה מתחת לכותרת, באנגלית', 'text', 'ltr' );
	echo '<p><strong>הטקסט באנגלית</strong></p>';
	wp_editor(
		(string) get_post_meta( $post->ID, IPO_VIDEO_EN_CONTENT, true ),
		ltrim( IPO_VIDEO_EN_CONTENT, '_' ),
		array(
			'media_buttons' => false,
			'textarea_rows' => 14,
			'tinymce'       => array( 'directionality' => 'ltr' ),
		)
	);
}

add_action( 'save_post_page', 'ipo_video_save_box' );
function ipo_video_save_box( $post_id ) {
	if ( ! isset( $_POST['ipo_video_nonce'], $_POST['post_ID'] )
		|| (int) $_POST['post_ID'] !== (int) $post_id // Not a translation saved along with this page.
		|| ! wp_verify_nonce( sanitize_key( $_POST['ipo_video_nonce'] ), 'ipo_video_save' )
		|| ! current_user_can( 'edit_post', $post_id )
		|| wp_is_post_revision( $post_id ) ) {
		return;
	}

	$fields = array(
		IPO_VIDEO_URL         => 'esc_url_raw',
		IPO_VIDEO_SUBTITLE    => 'sanitize_text_field',
		IPO_VIDEO_START       => 'sanitize_text_field',
		IPO_VIDEO_END         => 'sanitize_text_field',
		IPO_VIDEO_EN_TITLE    => 'sanitize_text_field',
		IPO_VIDEO_EN_SUBTITLE => 'sanitize_text_field',
		IPO_VIDEO_EN_CONTENT  => 'wp_kses_post',
	);
	foreach ( $fields as $key => $clean ) {
		$name = ltrim( $key, '_' );
		if ( isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ) {
			update_post_meta( $post_id, $key, wp_slash( $clean( wp_unslash( $_POST[ $name ] ) ) ) );
		}
	}
}

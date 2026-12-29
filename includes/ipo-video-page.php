<?php
/**
 * Video page: a YouTube video (or live broadcast) on top, texts below it.
 *
 * Pages that use the template "עמוד סרטון" (page-templates/video-page.php):
 * - the link to the video and the line under the title: the box "סרטון" below;
 * - the picture behind the play button: the page's main image, or else the
 *   video's own picture on YouTube;
 * - the texts: the page's content.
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
	?>
	<p>
		<label for="ipo-video-url"><strong>קישור לסרטון ב-YouTube</strong></label>
		<input type="url" class="widefat" dir="ltr" id="ipo-video-url" name="ipo_video_url" value="<?php echo esc_attr( get_post_meta( $post->ID, IPO_VIDEO_URL, true ) ); ?>">
	</p>
	<p>
		<label for="ipo-video-subtitle"><strong>שורה מתחת לכותרת</strong></label>
		<input type="text" class="widefat" id="ipo-video-subtitle" name="ipo_video_subtitle" value="<?php echo esc_attr( get_post_meta( $post->ID, IPO_VIDEO_SUBTITLE, true ) ); ?>">
	</p>
	<p class="description">התמונה שמאחורי כפתור ה-Play היא התמונה הראשית של העמוד. בלי תמונה ראשית מוצגת התמונה של הסרטון מ-YouTube.</p>
	<?php
}

add_action( 'save_post_page', 'ipo_video_save_box' );
function ipo_video_save_box( $post_id ) {
	if ( ! isset( $_POST['ipo_video_nonce'], $_POST['ipo_video_url'], $_POST['ipo_video_subtitle'], $_POST['post_ID'] )
		|| (int) $_POST['post_ID'] !== (int) $post_id // Not a translation saved along with this page.
		|| ! wp_verify_nonce( sanitize_key( $_POST['ipo_video_nonce'] ), 'ipo_video_save' )
		|| ! current_user_can( 'edit_post', $post_id )
		|| wp_is_post_revision( $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, IPO_VIDEO_URL, esc_url_raw( wp_unslash( $_POST['ipo_video_url'] ) ) );
	update_post_meta( $post_id, IPO_VIDEO_SUBTITLE, wp_slash( sanitize_text_field( wp_unslash( $_POST['ipo_video_subtitle'] ) ) ) );
}

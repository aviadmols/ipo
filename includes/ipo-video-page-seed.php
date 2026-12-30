<?php
/**
 * One time: the date and the English texts of the 90th festival broadcast page
 * (/90th-fest-live/). Filled in on the first admin screen an administrator opens
 * after this is deployed. A field that already has a value is left alone.
 *
 * Once they are there, this file and its line in ipo-video-page.php can be
 * deleted.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_VIDEO_SEED_PAGE = 68654;
const IPO_VIDEO_SEED_DONE = 'ipo_video_page_english';

add_action( 'admin_init', 'ipo_video_seed', 60 );
function ipo_video_seed() {

	if ( wp_doing_ajax() || get_option( IPO_VIDEO_SEED_DONE ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( IPO_VIDEO_TEMPLATE !== get_page_template_slug( IPO_VIDEO_SEED_PAGE ) ) {
		return;
	}

	// add_option() is false when another screen got here first.
	if ( ! add_option( IPO_VIDEO_SEED_DONE, 'done', '', false ) ) {
		return;
	}

	$fields = array(
		IPO_VIDEO_START       => '2027-01-06T20:00',
		IPO_VIDEO_END         => '2027-01-06T22:00',
		IPO_VIDEO_EN_TITLE    => 'Live from the 90th Festival',
		IPO_VIDEO_EN_SUBTITLE => 'Wednesday | January 6 | 8:00 PM (Israel time)',
		IPO_VIDEO_EN_CONTENT  => ipo_video_seed_content(),
	);
	foreach ( $fields as $key => $value ) {
		if ( '' === (string) get_post_meta( IPO_VIDEO_SEED_PAGE, $key, true ) ) {
			update_post_meta( IPO_VIDEO_SEED_PAGE, $key, wp_slash( $value ) );
		}
	}

	clean_post_cache( IPO_VIDEO_SEED_PAGE );
}

function ipo_video_seed_content() {
	$artist = function ( $id, $name ) {
		return 'publish' === get_post_status( $id )
			? '<a href="' . esc_url( apply_filters( 'wpml_permalink', get_permalink( $id ), 'en' ) ) . '">' . $name . '</a>'
			: $name;
	};

	return implode(
		"\n\n",
		array(
			"<strong>Lahav Shani</strong>, conductor\n<strong>Martha Argerich</strong>, piano",
			"<strong>Beethoven</strong>: Piano Concerto No. 1\n<strong>Beethoven</strong>: Symphony No. 9",
			'-----------------------',
			'Beethoven’s iconic Ninth Symphony, which has become a universal symbol of unity and brotherhood and is performed on historic and celebratory occasions, will be streamed live from the Israel Philharmonic’s 90th Anniversary Festival, conducted by Lahav Shani. The concert will open with legendary pianist Martha Argerich performing Beethoven’s brilliant Piano Concerto No. 1.',
			'Join us live from the Charles Bronfman Auditorium in Tel Aviv, wherever you are in the world, and celebrate 90 years of the Israel Philharmonic with us.',
			'-----------------------',
			'<strong>Artists</strong>',
			'Conductor: ' . $artist( 26190, 'Lahav Shani' ) . "\n"
				. 'Piano: ' . $artist( 26792, 'Martha Argerich' ) . "\n"
				. 'Soprano: ' . $artist( 26793, 'Chen Reiss' ) . "\n"
				. 'Alto: ' . $artist( 67092, 'Valerie Eickhoff' ) . "\n"
				. 'Tenor: ' . $artist( 67097, 'Bernard Richter' ) . "\n"
				. 'Bass: ' . $artist( 67101, 'René Pape' ) . "\n"
				. $artist( 26201, 'The Gary Bertini Israeli Choir' ) . "\n"
				. $artist( 67507, 'The Jerusalem Chamber Choir' ),
		)
	);
}

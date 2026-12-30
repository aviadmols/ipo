<?php
/**
 * Home page "upcoming" strip: load the cards in batches.
 *
 * The strip can hold 70+ programs, and every card costs the server roughly a
 * tenth of a second (program, events, fields, terms, image), so rendering all
 * of them made the home page take ~10s to build whenever the page cache was
 * cold (and always for logged-in users). The page now renders the first
 * IPO_UPCOMING_FIRST_RENDER cards; the rest are listed in data-rest-ids on the
 * section and assets/scripts/upcoming-lazy.js fetches them here, a batch at a
 * time, while the visitor moves through the slider.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'IPO_UPCOMING_FIRST_RENDER' ) ) {
	define( 'IPO_UPCOMING_FIRST_RENDER', 12 );
}
if ( ! defined( 'IPO_UPCOMING_BATCH' ) ) {
	define( 'IPO_UPCOMING_BATCH', 8 );
}

/**
 * Split the strip's program ids into the ones rendered with the page and the
 * ones loaded later. Only the home page and the video page are split.
 *
 * @return array{0: int[], 1: int[]} [ render now, load later ]
 */
function ipo_upcoming_split_ids( $ids ) {
	$ids = array_values( (array) $ids );

	if ( ! is_page_template( array( 'page-templates/template-home.php', 'page-templates/video-page.php' ) ) || count( $ids ) <= IPO_UPCOMING_FIRST_RENDER ) {
		return array( $ids, array() );
	}

	return array( array_slice( $ids, 0, IPO_UPCOMING_FIRST_RENDER ), array_slice( $ids, IPO_UPCOMING_FIRST_RENDER ) );
}

/**
 * admin-ajax: ?action=ipo_upcoming_cards&ids=1,2,3&lang=en → { html }
 */
function ipo_upcoming_cards_ajax() {
	global $theme;

	if ( ! is_object( $theme ) || ! method_exists( $theme, 'get_part' ) ) {
		$theme = new wpstack_theme();
	}

	$lang = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	if ( $lang ) {
		do_action( 'wpml_switch_language', $lang );
	}

	$ids = isset( $_GET['ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) : array();
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) ), 0, IPO_UPCOMING_BATCH );

	$html = '';
	foreach ( $ids as $id ) {
		if ( 'publish' !== get_post_status( $id ) || ! in_array( get_post_type( $id ), array( 'program', 'artist_plan' ), true ) ) {
			continue;
		}
		// Same arguments as parts/section-upcoming.php.
		$html .= $theme->get_part(
			'loop-program',
			array(
				'post_id'         => $id,
				'e_class'         => 'wow fadeInUp',
				'override_home'   => true,
				'html_attributes' => array( 0 ),
			)
		);
	}

	wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_ipo_upcoming_cards', 'ipo_upcoming_cards_ajax' );
add_action( 'wp_ajax_nopriv_ipo_upcoming_cards', 'ipo_upcoming_cards_ajax' );

<?php
/**
 * One time: a draft page for the live broadcast of the 90th festival,
 * 6 January 2027. Created on the first admin screen an administrator opens
 * after this is deployed; nothing shows on the site until it is published.
 *
 * Once the page is there, this file and its line in ipo-video-page.php can be
 * deleted.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_VIDEO_SEEDED = 'ipo_video_page_seeded';

add_action( 'admin_init', 'ipo_video_seed', 60 );
function ipo_video_seed() {

	if ( wp_doing_ajax() || get_option( IPO_VIDEO_SEEDED ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// add_option() is false when another screen got here first.
	if ( ! add_option( IPO_VIDEO_SEEDED, 'started', '', false ) ) {
		return;
	}

	// The page is in Hebrew, whatever language the admin screen is in.
	$language = apply_filters( 'wpml_current_language', null );
	do_action( 'wpml_switch_language', 'he' );

	$title   = 'פסטיבל ה-90 בשידור חי: הסימפוניה התשיעית של בטהובן';
	$page_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $title,
				'post_name'    => '90th-fest-live',
				'post_content' => ipo_video_seed_content(),
			)
		)
	);

	if ( $page_id ) {
		update_post_meta( $page_id, '_wp_page_template', IPO_VIDEO_TEMPLATE );
		update_post_meta( $page_id, IPO_VIDEO_URL, 'https://www.youtube.com/live/kXZenzpp6yY' );
		update_post_meta( $page_id, IPO_VIDEO_SUBTITLE, "להב שני, מנצח | מרתה ארגריץ', פסנתרנית" );
		do_action(
			'wpml_set_element_language_details',
			array(
				'element_id'           => $page_id,
				'element_type'         => 'post_page',
				'trid'                 => false,
				'language_code'        => 'he',
				'source_language_code' => null,
			)
		);

		// The video's picture. Without it the page shows it from YouTube.
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$image_id = media_sideload_image( 'https://i.ytimg.com/vi/kXZenzpp6yY/maxresdefault.jpg', $page_id, $title, 'id' );
		if ( ! is_wp_error( $image_id ) ) {
			set_post_thumbnail( $page_id, $image_id );
		}
	}

	do_action( 'wpml_switch_language', $language );
	update_option( IPO_VIDEO_SEEDED, (int) $page_id, false );
}

function ipo_video_seed_content() {
	$artist = function ( $id, $name ) {
		return 'publish' === get_post_status( $id )
			? '<a href="' . esc_url( get_permalink( $id ) ) . '">' . $name . '</a>'
			: $name;
	};

	return implode(
		"\n\n",
		array(
			'<strong>השידור החי: יום רביעי, 6 בינואר 2027, בשעה 20:00 (שעון ישראל)</strong>',
			'הסימפוניה התשיעית האייקונית של בטהובן, שהפכה לסמל אוניברסלי של אחדות ואחווה ומבוצעת ברגעים היסטוריים ובאירועים חגיגיים, תשודר בשידור חי מפסטיבל ה-90 של הפילהרמונית הישראלית, בניצוחו של להב שני.',
			"את הקונצרט תפתח הפסנתרנית האגדית מרתה ארגריץ' בקונצ'רטו לפסנתר מס' 1 המבריק של בטהובן.",
			"הצטרפו אלינו בשידור חי מהיכל התרבות ע\"ש צ'רלס ברונפמן בתל אביב, מכל מקום בעולם, וחגגו איתנו 90 שנה לפילהרמונית הישראלית.",
			'<h2>בתוכנית:</h2>',
			"בטהובן: קונצ'רטו לפסנתר מס' 1\nבטהובן: סימפוניה מס' 9",
			'<h2>אמנים:</h2>',
			'מנצח: ' . $artist( 26168, 'להב שני' ) . "\n"
				. 'פסנתרנית: ' . $artist( 26771, "מרתה ארגריץ'" ) . "\n"
				. 'סופרן: ' . $artist( 26774, 'חן רייס' ) . "\n"
				. 'אלט: ' . $artist( 67090, 'ולרי אייקהוף' ) . "\n"
				. 'טנור: ' . $artist( 67095, 'ברנאר ריכטר' ) . "\n"
				. 'באס: ' . $artist( 67099, 'רנה פאפה' ),
			'<h2>בהשתתפות:</h2>',
			$artist( 26185, 'המקהלה הישראלית ע"ש גארי ברתיני' ) . "\n" . $artist( 67505, 'המקהלה הקאמרית ירושלים' ),
		)
	);
}

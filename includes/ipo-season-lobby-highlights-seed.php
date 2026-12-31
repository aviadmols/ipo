<?php
/**
 * One time: a copy of the 90th festival lobby (page 67610) with the highlights
 * carousel filled in.
 *
 * On the first admin screen an administrator opens after this is deployed, a
 * draft page is created with every field of the original, which is not touched.
 * All slides share one sample picture until the real ones are chosen.
 *
 * Once the page is there, this file, its line in ipo-season-lobby-highlights.php
 * and assets/images/festival-carousel-sample.jpg can be deleted.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_SL_COPY_SOURCE = 67610;
const IPO_SL_COPY_DONE   = 'ipo_season_lobby_highlights_page';
const IPO_SL_COPY_IMAGE  = 'assets/images/festival-carousel-sample.jpg';

add_action( 'admin_init', 'ipo_sl_seed_highlights_page', 60 );
function ipo_sl_seed_highlights_page() {

	if ( wp_doing_ajax() || get_option( IPO_SL_COPY_DONE ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( IPO_SL_TEMPLATE !== get_page_template_slug( IPO_SL_COPY_SOURCE ) ) {
		return;
	}

	// add_option() is false when another screen got here first.
	if ( ! add_option( IPO_SL_COPY_DONE, 'started', '', false ) ) {
		return;
	}

	// The page is in Hebrew, whatever language the admin screen is in.
	$language = apply_filters( 'wpml_current_language', null );
	do_action( 'wpml_switch_language', 'he' );

	$page_id = ipo_sl_create_highlights_page();
	if ( $page_id ) {
		ipo_sl_copy_page_fields( IPO_SL_COPY_SOURCE, $page_id );
		ipo_sl_seed_highlights_fields( $page_id, ipo_sl_seed_sample_image( $page_id ) );
	}

	do_action( 'wpml_switch_language', $language );
	update_option( IPO_SL_COPY_DONE, (int) $page_id, false );
}

/**
 * The empty draft, as a Hebrew page of its own (not a translation). 0 on failure.
 */
function ipo_sl_create_highlights_page() {
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'פסטיבל ה-90 – גרסה עם קרוסלה',
			'post_name'    => '90th-festival-new',
			'post_content' => '',
		)
	);

	if ( $page_id ) {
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
	}

	return $page_id;
}

/**
 * The sample picture in the media library: its ID, or 0 if it could not be added.
 */
function ipo_sl_seed_sample_image( $page_id ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// The upload moves the file it gets, so hand it a copy.
	$copy = wp_tempnam( basename( IPO_SL_COPY_IMAGE ) );
	if ( ! $copy || ! copy( get_stylesheet_directory() . '/' . IPO_SL_COPY_IMAGE, $copy ) ) {
		return 0;
	}

	$image_id = media_handle_sideload(
		array(
			'name'     => basename( IPO_SL_COPY_IMAGE ),
			'tmp_name' => $copy,
		),
		$page_id,
		'תמונה לדוגמה – קרוסלת הפסטיבל'
	);

	if ( is_wp_error( $image_id ) ) {
		wp_delete_file( $copy );
		return 0;
	}

	return $image_id;
}

/**
 * The carousel's fields the way ACF stores them: each value under its name, and
 * the field's key under the same name with an underscore.
 */
function ipo_sl_seed_highlights_fields( $page_id, $image_id ) {
	$save = function ( $name, $field_key, $value ) use ( $page_id ) {
		update_post_meta( $page_id, $name, wp_slash( $value ) );
		update_post_meta( $page_id, '_' . $name, $field_key );
	};

	$slides = ipo_sl_seed_slides();

	$save( 'sl_highlights_title', 'field_ipo_sl_highlights_title', 'חוגגים 90 גם מחוץ לאולם' );
	$save( 'sl_highlights_subtitle', 'field_ipo_sl_highlights_subtitle', 'לאורך ימי פסטיבל יתקיימו בהיכל התרבות אירועים ותכנים מיוחדים לפני הקונצרטים. אנחנו מזמינים אתכם להגיע כשעתיים לפני תחילת הקונצרט וליהנות מכל מה שהכנו לכם.' );
	$save( 'sl_highlights_slides', 'field_ipo_sl_highlights_slides', count( $slides ) );

	foreach ( $slides as $i => $slide ) {
		$slide['image'] = $image_id ? $image_id : '';
		foreach ( ipo_sl_highlights_slide_fields() as $field ) {
			$name = $field['name'];
			$save( "sl_highlights_slides_{$i}_{$name}", $field['key'], isset( $slide[ $name ] ) ? $slide[ $name ] : '' );
		}
	}
}

function ipo_sl_seed_slides() {
	return array(
		array(
			'title' => '90 שנה בוידאו ארט',
			'text'  => "וידאו מרגש באורך 12 דקות על הפילהרמונית הישראלית, שהופקה במיוחד לכבוד החגיגות, תוקרן באולם כחצי שעה לפני תחילת הקונצרטים באולם לאוי בערב (בשעה 19:30, וב־7.1 בשעה 18:30).\n\nבקונצרטים הקאמריים בצוקר הוידאו יוקרן בתחילת הקונצרט.",
		),
		array(
			'title' => 'התזמורת יוצאת אל הכיכר',
			'text'  => 'מדי ערב תהפוך חזית היכל התרבות למסך ענק, שעליו תוקרן עבודת וידאו מיוחדת שתוציא את נגני הפילהרמונית אל כיכר התרבות.',
		),
		array(
			'title' => '90 שנה של כרזות',
			'text'  => 'עמוד המודעות של פעם בגרסה דיגיטלית. מיצב מיוחד בפואייה יציג כרזות מקוריות ומתחלפות מארכיון הפילהרמונית, מראשית דרכה ועד היום.',
		),
		array(
			'title' => 'אוצרות מארכיון הפילהרמונית',
			'text'  => 'תערוכה מיוחדת בפואייה תציג תצלומים, מסמכים ופריטים היסטוריים המספרים את סיפורה של התזמורת לאורך תשעה עשורים.',
		),
		array(
			'title' => 'כתבו לנו ברכה ליום ההולדת!',
			'text'  => 'בספר האורחים שהכנו במיוחד לפסטיבל תוכלו להשאיר ברכה לתזמורת. לצדו יוצג ספר האורחים ההיסטורי, שבו כתבו מנצחים וסולנים שהתארחו על במת הפילהרמונית לאורך השנים.',
		),
		array(
			'title'       => 'קחו איתכם מזכרת מהפילהרמונית',
			'text'        => "לראשונה, קולקציית מוצרים של הפילהרמונית הישראלית: צעיפים, תיקים, מחברות, כובעים, בקבוקים, כרזות ועוד.\n\nהמוצרים יוצעו למכירה בחנות הפופ־אפ בפואייה בימי הפסטיבל.",
			'button_text' => "לצפייה במרצ'נדייז",
		),
		array(
			'title'       => '90 שנות היסטוריה במרחק קליק',
			'text'        => 'לכבוד חגיגות ה־90 השקנו את אתר הארכיון הדיגיטלי של הפילהרמונית, המאפשר לראשונה לקהל הרחב לגלות כרזות, תצלומים, מכתבים ופריטים נוספים מארכיון התזמורת, משנת 1936 ועד היום.',
			'button_text' => 'לאתר הארכיון',
		),
		array(
			'title'       => 'התוכנייה הדיגיטלית של פסטיבל ה-90',
			'text'        => 'כל התוכניות, האמנים והיצירות של הפסטיבל מרוכזים בתוכנייה הדיגיטלית שהכנו עבורכם.',
			'button_text' => 'לצפייה בתוכנייה',
		),
		array(
			'title'       => 'יש משהו חדש וחגיגי בערב בהיכל',
			'text'        => "כוס היין הראשונה, המפגש עם החברים, הציפייה למופע.\n\nאנחנו שמחים להיות חלק מהחוויה, עם פתיחת הלאונג׳ החדש שלנו בהיכל התרבות.",
			'button_text' => 'להזמנת מקום',
		),
	);
}

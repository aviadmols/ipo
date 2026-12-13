<?php
/**
 * One time: the first products of the catalog and a draft page for them.
 *
 * On the first admin screen an administrator opens after this is deployed, the
 * four products below are created with their images (assets/images/products/),
 * and a draft page with the catalog template. Nothing shows on the site until
 * that page is published.
 *
 * Runs once (option below). Once the products are there, this file, its line in
 * ipo-products.php and assets/images/products/ can be deleted.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_PRODUCT_SEEDED = 'ipo_products_seeded';

function ipo_products_seed_items() {
	return array(
		array(
			'title'    => 'תיק בד טוסקאניני 1936',
			'category' => 'תיקים',
			'text'     => 'תיק בד שחור עם כרזת הקונצרט הראשון של התזמורת: טוסקאניני מנצח על התזמורת הארץ-ישראלית, מוצאי שבת 26.12.1936.',
			'details'  => 'צבע: שחור',
			'images'   => array( 'tote-toscanini-1936.jpg' ),
		),
		array(
			'title'    => 'תיק בד הוברמן וטוסקניני 1937',
			'category' => 'תיקים',
			'text'     => 'תיק בד לבן עם כרזת עונת 1937: הוברמן באוקטובר, טוסקניני בנובמבר, והשאלה "ההזמנת לך כרטיס מנוי?"',
			'details'  => 'צבע: לבן',
			'images'   => array( 'tote-huberman-1937.jpg' ),
		),
		array(
			'title'    => 'סט עפרונות 90',
			'category' => 'כלי כתיבה',
			'text'     => 'עפרונות בנרתיק עם לוגו שנת ה-90 של הפילהרמונית.',
			'details'  => 'צבעי הנרתיק: ורוד וסגול, ירוק ובורדו',
			'images'   => array( 'pencils-90.jpg' ),
		),
		array(
			'title'    => 'פאזל הפילהרמונית לילדים',
			'category' => 'פאזלים',
			'text'     => 'פאזל מאויר של נגנים, כלי נגינה ובעלי חיים שחוגגים 90 לפילהרמונית, בקופסה עגולה.',
			'details'  => 'מספר חלקים: 108',
			'images'   => array( 'puzzle-kids-front.jpg', 'puzzle-kids-back.jpg', 'puzzle-kids-box.jpg' ),
		),
	);
}

add_action( 'admin_init', 'ipo_products_seed', 60 );
function ipo_products_seed() {

	if ( wp_doing_ajax() || get_option( IPO_PRODUCT_SEEDED ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// add_option() is false when another screen got here first.
	if ( ! add_option( IPO_PRODUCT_SEEDED, 'started', '', false ) ) {
		return;
	}

	// The products are in Hebrew, whatever language the admin screen is in.
	$language = apply_filters( 'wpml_current_language', null );
	do_action( 'wpml_switch_language', 'he' );

	foreach ( ipo_products_seed_items() as $order => $item ) {
		$product_id = wp_insert_post(
			array(
				'post_type'    => IPO_PRODUCT_TYPE,
				'post_status'  => 'publish',
				'post_title'   => $item['title'],
				'post_content' => $item['text'],
				'menu_order'   => $order + 1,
			)
		);
		if ( ! $product_id ) {
			continue;
		}
		ipo_products_seed_language( $product_id, 'post_' . IPO_PRODUCT_TYPE );

		update_post_meta( $product_id, IPO_PRODUCT_DETAILS, wp_slash( $item['details'] ) );

		$term = term_exists( $item['category'], IPO_PRODUCT_CAT );
		if ( ! $term ) {
			$term = wp_insert_term( $item['category'], IPO_PRODUCT_CAT );
			if ( ! is_wp_error( $term ) ) {
				ipo_products_seed_language( $term['term_taxonomy_id'], 'tax_' . IPO_PRODUCT_CAT );
			}
		}
		if ( ! is_wp_error( $term ) ) {
			wp_set_object_terms( $product_id, (int) $term['term_id'], IPO_PRODUCT_CAT );
		}

		$images = array_values( array_filter( array_map(
			function ( $file ) use ( $product_id, $item ) {
				return ipo_products_seed_image( $file, $product_id, $item['title'] );
			},
			$item['images']
		) ) );
		if ( $images ) {
			set_post_thumbnail( $product_id, array_shift( $images ) );
		}
		if ( $images ) {
			update_post_meta( $product_id, IPO_PRODUCT_GALLERY, implode( ',', $images ) );
		}
	}

	$page_id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'draft',
			'post_title'  => 'קטלוג מוצרים',
			'post_name'   => 'products',
		)
	);
	if ( $page_id ) {
		update_post_meta( $page_id, '_wp_page_template', IPO_PRODUCT_TEMPLATE );
		ipo_products_seed_language( $page_id, 'post_page' );
	}

	do_action( 'wpml_switch_language', $language );
	update_option( IPO_PRODUCT_SEEDED, (int) $page_id, false );
}

function ipo_products_seed_language( $element_id, $element_type ) {
	do_action(
		'wpml_set_element_language_details',
		array(
			'element_id'           => $element_id,
			'element_type'         => $element_type,
			'trid'                 => false,
			'language_code'        => 'he',
			'source_language_code' => null,
		)
	);
}

/**
 * Copy an image of the theme into the media library. Returns its ID, or 0.
 */
function ipo_products_seed_image( $file, $product_id, $title ) {
	$path = get_stylesheet_directory() . '/assets/images/products/' . $file;
	if ( ! is_readable( $path ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$upload = wp_upload_bits( $file, null, file_get_contents( $path ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$image_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$product_id
	);
	if ( ! $image_id ) {
		return 0;
	}

	wp_update_attachment_metadata( $image_id, wp_generate_attachment_metadata( $image_id, $upload['file'] ) );
	update_post_meta( $image_id, '_wp_attachment_image_alt', wp_slash( $title ) );

	return $image_id;
}

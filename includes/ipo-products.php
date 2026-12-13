<?php
/**
 * Product catalog: a shop-like page without a shop. No WooCommerce, no cart.
 *
 * Products are the post type "ipo_product" (menu "מוצרים"), grouped by the
 * taxonomy "ipo_product_cat". A product has no page of its own: it shows on the
 * pages that use the template "קטלוג מוצרים" (page-templates/products-catalog.php)
 * and opens there in a quick view, with previous / next between products.
 *
 * Product fields: name, main image, text (the editor), and from the box in
 * includes/ipo-products-admin.php: price, more images, details.
 * Order on the page: the "Order" number, then newest first.
 *
 * Styles: assets/styles/products-catalog.css
 * Script: assets/scripts/products-catalog.js (both on that template only)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IPO_PRODUCT_TYPE     = 'ipo_product';
const IPO_PRODUCT_CAT      = 'ipo_product_cat';
const IPO_PRODUCT_TEMPLATE = 'page-templates/products-catalog.php';

const IPO_PRODUCT_PRICE   = '_ipo_product_price';
const IPO_PRODUCT_GALLERY = '_ipo_product_gallery'; // Attachment IDs, comma separated.
const IPO_PRODUCT_DETAILS = '_ipo_product_details'; // One per line, "label: value".

require_once __DIR__ . '/ipo-products-admin.php';
require_once __DIR__ . '/ipo-products-seed.php';

/* -------------------------------------------------------------------------
 * Post type
 * ---------------------------------------------------------------------- */

add_action( 'init', 'ipo_products_register' );
function ipo_products_register() {

	register_post_type(
		IPO_PRODUCT_TYPE,
		array(
			'labels'              => array(
				'name'                  => 'מוצרים',
				'singular_name'         => 'מוצר',
				'menu_name'             => 'מוצרים',
				'all_items'             => 'כל המוצרים',
				'add_new'               => 'הוספת מוצר',
				'add_new_item'          => 'הוספת מוצר חדש',
				'edit_item'             => 'עריכת מוצר',
				'new_item'              => 'מוצר חדש',
				'search_items'          => 'חיפוש מוצרים',
				'not_found'             => 'לא נמצאו מוצרים',
				'not_found_in_trash'    => 'אין מוצרים בפח',
				'featured_image'        => 'תמונה ראשית',
				'set_featured_image'    => 'בחירת תמונה ראשית',
				'remove_featured_image' => 'הסרת התמונה הראשית',
				'use_featured_image'    => 'שימוש כתמונה ראשית',
			),
			// Shown through the catalog page only: no page, archive or search result.
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-products',
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
		)
	);

	register_taxonomy(
		IPO_PRODUCT_CAT,
		array( IPO_PRODUCT_TYPE ),
		array(
			'labels'             => array(
				'name'          => 'קטגוריות מוצרים',
				'singular_name' => 'קטגוריית מוצרים',
				'menu_name'     => 'קטגוריות',
				'all_items'     => 'כל הקטגוריות',
				'edit_item'     => 'עריכת קטגוריה',
				'update_item'   => 'עדכון קטגוריה',
				'add_new_item'  => 'הוספת קטגוריה חדשה',
				'new_item_name' => 'שם הקטגוריה',
				'search_items'  => 'חיפוש קטגוריות',
			),
			'hierarchical'       => true,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_admin_column'  => true,
			'show_in_quick_edit' => true,
			'show_in_nav_menus'  => false,
			'rewrite'            => false,
			'query_var'          => false,
		)
	);
}

/* -------------------------------------------------------------------------
 * Page
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', 'ipo_products_enqueue', 30 );
function ipo_products_enqueue() {
	if ( ! is_page_template( IPO_PRODUCT_TEMPLATE ) ) {
		return;
	}

	$uri = get_stylesheet_directory_uri();
	$dir = get_stylesheet_directory();

	wp_enqueue_style( 'ipo-products-catalog', $uri . '/assets/styles/products-catalog.css', array(), filemtime( $dir . '/assets/styles/products-catalog.css' ) );
	wp_enqueue_script( 'ipo-products-catalog', $uri . '/assets/scripts/products-catalog.js', array(), filemtime( $dir . '/assets/scripts/products-catalog.js' ), true );
}

// Runs on page load, not on the first interaction (includes/ipo-delay-js.php):
// it has no dependencies, and a shared link to a product opens it right away.
add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		return 'ipo-products-catalog' === $handle ? str_replace( '<script ', '<script data-ipo-nodelay defer ', $tag ) : $tag;
	},
	10,
	2
);

/**
 * Without a banner the menu sits on white, so it takes the site's dark-text look.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_page_template( IPO_PRODUCT_TEMPLATE ) && ! has_post_thumbnail( get_queried_object_id() ) ) {
			$classes[] = 'white-intro';
		}
		return $classes;
	}
);

/**
 * A text of the page in the visitor's language.
 */
function ipo_products_t( $he, $en ) {
	return defined( 'ICL_LANGUAGE_CODE' ) && 'en' === ICL_LANGUAGE_CODE ? $en : $he;
}

function ipo_products_count_text( $count ) {
	if ( 1 === (int) $count ) {
		return ipo_products_t( 'מוצר אחד', '1 product' );
	}
	return sprintf( ipo_products_t( '%d מוצרים', '%d products' ), $count );
}

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

/**
 * "label: value" lines as rows. A line without a colon is a value on its own.
 */
function ipo_products_parse_details( $text ) {
	$rows = array();

	foreach ( preg_split( '/\R/u', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts  = array_map( 'trim', explode( ':', $line, 2 ) );
		$rows[] = 2 === count( $parts ) && '' !== $parts[0] && '' !== $parts[1]
			? array( 'label' => $parts[0], 'value' => $parts[1] )
			: array( 'label' => '', 'value' => $line );
	}

	return $rows;
}

/**
 * Every published product, ready for the page.
 */
function ipo_products_get() {
	$query = new WP_Query(
		array(
			'post_type'      => IPO_PRODUCT_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'no_found_rows'  => true,
		)
	);

	$products = array();

	foreach ( $query->posts as $post ) {
		$terms  = get_the_terms( $post, IPO_PRODUCT_CAT );
		$terms  = is_array( $terms ) ? $terms : array();
		$images = wp_parse_id_list( get_post_meta( $post->ID, IPO_PRODUCT_GALLERY, true ) );
		array_unshift( $images, (int) get_post_thumbnail_id( $post ) );

		$products[] = array(
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'date'    => (int) get_post_time( 'U', true, $post ),
			'price'   => trim( (string) get_post_meta( $post->ID, IPO_PRODUCT_PRICE, true ) ),
			'images'  => array_values( array_unique( array_filter( $images, 'wp_attachment_is_image' ) ) ),
			'text'    => wpautop( wptexturize( do_shortcode( $post->post_content ) ) ),
			'details' => ipo_products_parse_details( get_post_meta( $post->ID, IPO_PRODUCT_DETAILS, true ) ),
			'terms'   => $terms,
		);
	}

	return $products;
}

/**
 * The categories in use, with how many products each has.
 */
function ipo_products_categories( $products ) {
	$categories = array();

	foreach ( $products as $product ) {
		foreach ( $product['terms'] as $term ) {
			if ( ! isset( $categories[ $term->term_id ] ) ) {
				$categories[ $term->term_id ] = array(
					'name'  => $term->name,
					'count' => 0,
				);
			}
			$categories[ $term->term_id ]['count']++;
		}
	}

	return $categories;
}

/* -------------------------------------------------------------------------
 * Markup
 * ---------------------------------------------------------------------- */

/**
 * One product on the grid, and its quick view content in a <template>: nothing
 * in there loads until the script copies it into the dialog.
 */
function ipo_products_render_card( $product, $index ) {
	$dom_id = 'product-' . $product['id'];
	$sizes  = '(max-width: 767px) 50vw, (max-width: 1199px) 33vw, 420px';
	$first  = isset( $product['images'][0] ) ? $product['images'][0] : 0;
	$second = isset( $product['images'][1] ) ? $product['images'][1] : 0;
	?>
	<li class="ipo-cat-card<?php echo $second ? ' has-second' : ''; ?>"
		id="<?php echo esc_attr( $dom_id ); ?>"
		data-index="<?php echo (int) $index; ?>"
		data-date="<?php echo (int) $product['date']; ?>"
		data-title="<?php echo esc_attr( wp_strip_all_tags( $product['title'] ) ); ?>"
		data-cats="<?php echo esc_attr( implode( ' ', wp_list_pluck( $product['terms'], 'term_id' ) ) ); ?>">

		<div class="ipo-cat-card__media">
			<?php
			if ( $first ) {
				echo wp_get_attachment_image( $first, 'large', false, array( 'class' => 'ipo-cat-card__img', 'sizes' => $sizes, 'alt' => '' ) );
			}
			if ( $second ) {
				echo wp_get_attachment_image( $second, 'large', false, array( 'class' => 'ipo-cat-card__img ipo-cat-card__img--second', 'sizes' => $sizes, 'alt' => '', 'loading' => 'lazy' ) );
			}
			?>
			<span class="ipo-cat-card__quick" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
				<span><?php echo esc_html( ipo_products_t( 'הצצה מהירה', 'Quick view' ) ); ?></span>
			</span>
		</div>

		<h2 class="ipo-cat-card__title">
			<button type="button" class="ipo-cat-card__open" aria-haspopup="dialog"><?php echo esc_html( $product['title'] ); ?></button>
		</h2>
		<?php if ( '' !== $product['price'] ) : ?>
			<p class="ipo-cat-card__price"><?php echo esc_html( $product['price'] ); ?></p>
		<?php endif; ?>

		<template><?php ipo_products_render_quick_view( $product ); ?></template>
	</li>
	<?php
}

function ipo_products_render_quick_view( $product ) {
	$images = $product['images'];
	$many   = count( $images ) > 1;
	?>
	<div class="ipo-cat-view__gallery">
		<div class="ipo-cat-view__stage">
			<?php
			foreach ( $images as $i => $image_id ) {
				$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
				echo wp_get_attachment_image(
					$image_id,
					'full',
					false,
					array(
						'class'   => 'ipo-cat-view__img' . ( 0 === $i ? ' is-active' : '' ),
						'sizes'   => '(max-width: 899px) 100vw, 600px',
						'loading' => 'eager',
						'alt'     => $alt ? $alt : wp_strip_all_tags( $product['title'] ),
					)
				);
			}
			?>
		</div>
		<?php if ( $many ) : ?>
			<div class="ipo-cat-view__thumbs">
				<?php foreach ( $images as $i => $image_id ) : ?>
					<button type="button" class="ipo-cat-view__thumb<?php echo 0 === $i ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( ipo_products_t( 'תמונה %d', 'Image %d' ), $i + 1 ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>>
						<?php echo wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'eager' ) ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<div class="ipo-cat-view__info">
		<?php if ( $product['terms'] ) : ?>
			<p class="ipo-cat-view__cat"><?php echo esc_html( implode( ', ', wp_list_pluck( $product['terms'], 'name' ) ) ); ?></p>
		<?php endif; ?>
		<h2 class="ipo-cat-view__title" id="ipo-cat-view-title" tabindex="-1"><?php echo esc_html( $product['title'] ); ?></h2>
		<?php if ( '' !== $product['price'] ) : ?>
			<p class="ipo-cat-view__price"><?php echo esc_html( $product['price'] ); ?></p>
		<?php endif; ?>
		<?php if ( trim( $product['text'] ) ) : ?>
			<div class="ipo-cat-view__text"><?php echo wp_kses_post( $product['text'] ); ?></div>
		<?php endif; ?>
		<?php if ( $product['details'] ) : ?>
			<dl class="ipo-cat-view__details">
				<?php foreach ( $product['details'] as $row ) : ?>
					<div<?php echo '' === $row['label'] ? ' class="is-single"' : ''; ?>>
						<?php if ( '' !== $row['label'] ) : ?>
							<dt><?php echo esc_html( $row['label'] ); ?></dt>
						<?php endif; ?>
						<dd><?php echo esc_html( $row['value'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>
	</div>
	<?php
}

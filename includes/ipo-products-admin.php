<?php
/**
 * Products in the admin: the box with the price, the images and the details,
 * and the columns of the products list.
 *
 * A plain WordPress box, not ACF: field groups defined in code don't reach the
 * edit screens on this site (see includes/ipo-season-lobby.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_' . IPO_PRODUCT_TYPE, 'ipo_products_add_box' );
function ipo_products_add_box() {
	add_meta_box( 'ipo-product', 'פרטי המוצר', 'ipo_products_render_box', IPO_PRODUCT_TYPE, 'normal', 'high' );
}

function ipo_products_render_box( $post ) {
	$gallery = wp_parse_id_list( get_post_meta( $post->ID, IPO_PRODUCT_GALLERY, true ) );
	wp_nonce_field( 'ipo_product_save', 'ipo_product_nonce' );
	?>
	<p>
		<label for="ipo-product-price"><strong>מחיר</strong></label><br>
		<input type="text" id="ipo-product-price" name="ipo_product_price" class="regular-text" value="<?php echo esc_attr( get_post_meta( $post->ID, IPO_PRODUCT_PRICE, true ) ); ?>" placeholder="89 ₪">
		<br><span class="description">מוצג כמו שנכתב, למשל "89 ₪" או "החל מ-59 ₪". ריק = בלי מחיר.</span>
	</p>

	<p><strong>תמונות נוספות</strong><br>
		<span class="description">מוצגות בהצצה המהירה אחרי התמונה הראשית. הראשונה מוצגת גם במעבר עכבר על המוצר. גוררים כדי לשנות סדר.</span>
	</p>
	<ul id="ipo-product-gallery">
		<?php foreach ( $gallery as $image_id ) : ?>
			<?php $src = wp_get_attachment_image_url( $image_id, 'thumbnail' ); ?>
			<?php if ( $src ) : ?>
				<li data-id="<?php echo (int) $image_id; ?>"><img src="<?php echo esc_url( $src ); ?>" alt=""><button type="button" aria-label="הסרת התמונה">&times;</button></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<input type="hidden" id="ipo-product-gallery-ids" name="ipo_product_gallery" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>">
	<p><button type="button" class="button" id="ipo-product-gallery-add">הוספת תמונות</button></p>

	<p>
		<label for="ipo-product-details"><strong>פרטים נוספים</strong></label><br>
		<textarea id="ipo-product-details" name="ipo_product_details" rows="5" class="large-text" placeholder="חומר: כותנה&#10;מידות: 38 × 42 ס&quot;מ"><?php echo esc_textarea( get_post_meta( $post->ID, IPO_PRODUCT_DETAILS, true ) ); ?></textarea>
		<span class="description">שורה לכל פרט, בצורה "שם: ערך". מוצג כטבלה בהצצה המהירה.</span>
	</p>
	<?php
}

add_action( 'save_post_' . IPO_PRODUCT_TYPE, 'ipo_products_save_box' );
function ipo_products_save_box( $post_id ) {
	if (
		! isset( $_POST['ipo_product_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['ipo_product_nonce'] ), 'ipo_product_save' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| ! current_user_can( 'edit_post', $post_id )
		// WPML can save the translations in the same request: only the product on screen.
		|| ! isset( $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $post_id
	) {
		return;
	}

	$values = array(
		IPO_PRODUCT_PRICE   => isset( $_POST['ipo_product_price'] ) ? sanitize_text_field( wp_unslash( $_POST['ipo_product_price'] ) ) : '',
		IPO_PRODUCT_GALLERY => isset( $_POST['ipo_product_gallery'] ) ? implode( ',', array_filter( wp_parse_id_list( wp_unslash( $_POST['ipo_product_gallery'] ) ) ) ) : '',
		IPO_PRODUCT_DETAILS => isset( $_POST['ipo_product_details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ipo_product_details'] ) ) : '',
	);

	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}
}

add_action( 'admin_enqueue_scripts', 'ipo_products_admin_assets' );
function ipo_products_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || IPO_PRODUCT_TYPE !== $screen->post_type ) {
		return;
	}

	wp_register_style( 'ipo-products-admin', false, array(), '1' );
	wp_enqueue_style( 'ipo-products-admin' );
	wp_add_inline_style(
		'ipo-products-admin',
		'#ipo-product-gallery{display:flex;flex-wrap:wrap;gap:10px;margin:0}
		#ipo-product-gallery li{position:relative;width:90px;height:90px;margin:0;cursor:move}
		#ipo-product-gallery img{width:100%;height:100%;object-fit:cover;border:1px solid #c3c4c7}
		#ipo-product-gallery button{position:absolute;top:4px;left:4px;width:24px;height:24px;padding:0;border:0;border-radius:50%;background:#1d2327;color:#fff;font-size:16px;line-height:1;cursor:pointer}
		.column-ipo_image{width:70px}.column-ipo_image img{width:56px;height:56px;object-fit:cover}.column-ipo_price{width:120px}.column-ipo_order{width:70px}'
	);

	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		$rel = '/assets/scripts/ipo-products-admin.js';
		wp_enqueue_media();
		wp_enqueue_script( 'ipo-products-admin', get_stylesheet_directory_uri() . $rel, array( 'jquery', 'jquery-ui-sortable' ), filemtime( get_stylesheet_directory() . $rel ), true );
	}
}

/* -------------------------------------------------------------------------
 * List columns
 * ---------------------------------------------------------------------- */

add_filter( 'manage_' . IPO_PRODUCT_TYPE . '_posts_columns', 'ipo_products_columns' );
function ipo_products_columns( $columns ) {
	$out = array();

	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$out['ipo_image'] = 'תמונה';
		}
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['ipo_price'] = 'מחיר';
		}
	}
	$out['ipo_order'] = 'סדר';

	return $out;
}

add_action( 'manage_' . IPO_PRODUCT_TYPE . '_posts_custom_column', 'ipo_products_column', 10, 2 );
function ipo_products_column( $column, $post_id ) {
	if ( 'ipo_image' === $column ) {
		echo get_the_post_thumbnail( $post_id, 'thumbnail' );
	} elseif ( 'ipo_price' === $column ) {
		$price = get_post_meta( $post_id, IPO_PRODUCT_PRICE, true );
		echo '' !== $price ? esc_html( $price ) : '—';
	} elseif ( 'ipo_order' === $column ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}

// The list in the order of the page.
add_action( 'pre_get_posts', 'ipo_products_list_order' );
function ipo_products_list_order( $query ) {
	if ( is_admin() && $query->is_main_query() && IPO_PRODUCT_TYPE === $query->get( 'post_type' ) && ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
	}
}

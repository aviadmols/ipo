<?php
/*
* Template Name: קטלוג מוצרים
*/

/**
 * Product catalog: every product of the post type "ipo_product" on a shop-like
 * grid, with a quick view. The page's main image is an optional banner and its
 * content an optional text under the title. See includes/ipo-products.php.
 */

get_header();

$page_id    = get_the_ID();
$banner_id  = (int) get_post_thumbnail_id( $page_id );
$intro      = trim( (string) get_post_field( 'post_content', $page_id ) );
$products   = ipo_products_get();
$categories = ipo_products_categories( $products );
$filters    = count( $categories ) > 1;
?>

<div class="main-content ipo-cat<?php echo $banner_id ? ' ipo-cat--banner' : ''; ?>" data-ipo-live data-one="<?php echo esc_attr( ipo_products_count_text( 1 ) ); ?>" data-many="<?php echo esc_attr( ipo_products_t( '%d מוצרים', '%d products' ) ); ?>">

	<?php if ( $banner_id ) : ?>
		<div class="ipo-cat-banner"><?php echo wp_get_attachment_image( $banner_id, 'full', false, array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?></div>
	<?php endif; ?>

	<div class="ipo-cat-head">
		<h1 class="ipo-cat-head__title"><?php echo esc_html( get_the_title( $page_id ) ); ?></h1>
		<?php if ( '' !== $intro ) : ?>
			<div class="ipo-cat-head__text"><?php echo apply_filters( 'the_content', $intro ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
	</div>

	<?php if ( ! $products ) : ?>

		<p class="ipo-cat-empty"><?php echo esc_html( ipo_products_t( 'מוצרים חדשים יעלו כאן בקרוב.', 'New products are coming soon.' ) ); ?></p>

	<?php else : ?>

		<div class="ipo-cat-bar">
			<div class="ipo-cat-bar__views" role="group" aria-label="<?php echo esc_attr( ipo_products_t( 'גודל תצוגה', 'Grid size' ) ); ?>">
				<button type="button" data-view="large" aria-pressed="false" aria-label="<?php echo esc_attr( ipo_products_t( 'תמונות גדולות', 'Large images' ) ); ?>">
					<svg viewBox="0 0 18 18" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M0 0h8v8H0zM10 0h8v8h-8zM0 10h8v8H0zM10 10h8v8h-8z"/></svg>
				</button>
				<button type="button" data-view="small" aria-pressed="true" aria-label="<?php echo esc_attr( ipo_products_t( 'תמונות קטנות', 'Small images' ) ); ?>">
					<svg viewBox="0 0 18 18" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M0 0h4v4H0zM7 0h4v4H7zM14 0h4v4h-4zM0 7h4v4H0zM7 7h4v4H7zM14 7h4v4h-4zM0 14h4v4H0zM7 14h4v4H7zM14 14h4v4h-4z"/></svg>
				</button>
			</div>
			<p class="ipo-cat-bar__count" aria-live="polite"><?php echo esc_html( ipo_products_count_text( count( $products ) ) ); ?></p>
			<label class="ipo-cat-bar__sort">
				<span class="ipo-cat-sr"><?php echo esc_html( ipo_products_t( 'מיון המוצרים', 'Sort products' ) ); ?></span>
				<select>
					<option value="index"><?php echo esc_html( ipo_products_t( 'מומלצים', 'Featured' ) ); ?></option>
					<option value="new"><?php echo esc_html( ipo_products_t( 'חדש ביותר', 'Newest' ) ); ?></option>
					<option value="az"><?php echo esc_html( ipo_products_t( 'לפי שם, א–ת', 'Name, A–Z' ) ); ?></option>
					<option value="za"><?php echo esc_html( ipo_products_t( 'לפי שם, ת–א', 'Name, Z–A' ) ); ?></option>
				</select>
			</label>
		</div>

		<div class="ipo-cat-layout<?php echo $filters ? ' has-filters' : ''; ?>">

			<?php if ( $filters ) : ?>
				<div class="ipo-cat-filters" role="group" aria-labelledby="ipo-cat-filters-title">
					<h2 class="ipo-cat-filters__title" id="ipo-cat-filters-title"><?php echo esc_html( ipo_products_t( 'קטגוריות', 'Categories' ) ); ?></h2>
					<div class="ipo-cat-filters__list">
						<button type="button" data-cat="" aria-pressed="true"><?php echo esc_html( ipo_products_t( 'כל המוצרים', 'All products' ) ); ?> <span>(<?php echo count( $products ); ?>)</span></button>
						<?php foreach ( $categories as $term_id => $category ) : ?>
							<button type="button" data-cat="<?php echo (int) $term_id; ?>" aria-pressed="false"><?php echo esc_html( $category['name'] ); ?> <span>(<?php echo (int) $category['count']; ?>)</span></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<ul class="ipo-cat-grid" data-view="small">
				<?php
				foreach ( $products as $index => $product ) {
					ipo_products_render_card( $product, $index );
				}
				?>
			</ul>
		</div>

		<dialog class="ipo-cat-dialog" aria-labelledby="ipo-cat-view-title">
			<div class="ipo-cat-dialog__box">
				<button type="button" class="ipo-cat-dialog__close" aria-label="<?php echo esc_attr( ipo_products_t( 'סגירה', 'Close' ) ); ?>">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
				</button>
				<div class="ipo-cat-view"></div>
				<div class="ipo-cat-dialog__nav">
					<button type="button" data-step="-1">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
						<span><?php echo esc_html( ipo_products_t( 'המוצר הקודם', 'Previous product' ) ); ?></span>
					</button>
					<p class="ipo-cat-dialog__position" aria-live="polite"></p>
					<button type="button" data-step="1">
						<span><?php echo esc_html( ipo_products_t( 'המוצר הבא', 'Next product' ) ); ?></span>
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
					</button>
				</div>
			</div>
		</dialog>

	<?php endif; ?>
</div>

<?php get_footer(); ?>

<?php
/**
 * Season lobby: the highlights carousel above the main events.
 *
 * Things around the concerts that are not events (an exhibition, a shop): a
 * picture above a title, a text and a button. The card is the event carousel's
 * (assets/styles/season-lobby.css), and so is the slider
 * (ipo_sl_carousel_script), with its arrows on phones too, above the cards.
 *
 * The section shows only on pages that have slides, so the other lobbies are
 * not affected.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/ipo-season-lobby-highlights-seed.php';

/* -------------------------------------------------------------------------
 * Fields
 * ---------------------------------------------------------------------- */

const IPO_SL_HIGHLIGHTS_GROUP          = 'group_ipo_season_lobby_highlights';
const IPO_SL_HIGHLIGHTS_FIELDS_CREATED = 'ipo_season_lobby_highlights_fields';

/**
 * Create the field group in ACF once, like ipo_sl_create_field_group().
 */
add_action( 'admin_init', 'ipo_sl_create_highlights_group' );
function ipo_sl_create_highlights_group() {

	if ( get_option( IPO_SL_HIGHLIGHTS_FIELDS_CREATED ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'acf_import_field_group' ) ) {
		return;
	}

	update_option( IPO_SL_HIGHLIGHTS_FIELDS_CREATED, 1, false );

	if ( ! acf_get_field_group( IPO_SL_HIGHLIGHTS_GROUP ) ) {
		acf_import_field_group( ipo_sl_highlights_group() );
	}
}

/**
 * Bring the help texts of slide fields that already exist in line with the code,
 * once. The group lives in the database, so changing
 * ipo_sl_highlights_slide_fields() alone only affects a new group. Bump the
 * option name to run it again after changing a help text.
 */
const IPO_SL_HIGHLIGHTS_HELP = 'ipo_season_lobby_highlights_help_2';

add_action( 'admin_init', 'ipo_sl_sync_highlights_help', 20 );
function ipo_sl_sync_highlights_help() {

	if ( get_option( IPO_SL_HIGHLIGHTS_HELP ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'acf_update_field' ) ) {
		return;
	}

	update_option( IPO_SL_HIGHLIGHTS_HELP, 1, false );

	foreach ( ipo_sl_highlights_slide_fields() as $wanted ) {
		$field = acf_get_field( $wanted['key'] );
		$help  = isset( $wanted['instructions'] ) ? $wanted['instructions'] : '';
		if ( $field && ! empty( $field['ID'] ) && $help !== $field['instructions'] ) {
			$field['instructions'] = $help;
			acf_update_field( $field );
		}
	}
}

function ipo_sl_highlights_group() {
	return array(
		'key'                   => IPO_SL_HIGHLIGHTS_GROUP,
		'title'                 => 'עמוד עונה – קרוסלה מעל האירועים',
		'fields'                => array(
			array(
				'key'   => 'field_ipo_sl_highlights_title',
				'label' => 'כותרת',
				'name'  => 'sl_highlights_title',
				'type'  => 'text',
			),
			array(
				'key'          => 'field_ipo_sl_highlights_subtitle',
				'label'        => 'טקסט מתחת לכותרת',
				'name'         => 'sl_highlights_subtitle',
				'type'         => 'wysiwyg',
				'tabs'         => 'visual',
				'toolbar'      => 'basic',
				'media_upload' => 0,
				'delay'        => 1,
			),
			array(
				'key'          => 'field_ipo_sl_highlights_slides',
				'label'        => 'שקופיות',
				'name'         => 'sl_highlights_slides',
				'type'         => 'repeater',
				'instructions' => 'בלי שקופיות הקרוסלה לא מוצגת.',
				'layout'       => 'block',
				'collapsed'    => 'field_ipo_sl_highlights_slide_title',
				'button_label' => 'הוספת שקופית',
				'sub_fields'   => ipo_sl_highlights_slide_fields(),
			),
		),
		'location'              => array(
			array(
				array(
					'param'    => 'page_template',
					'operator' => '==',
					'value'    => IPO_SL_TEMPLATE,
				),
			),
		),
		'menu_order'            => 1,
		// Not "normal": see ipo_sl_field_group().
		'position'              => 'acf_after_title',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'active'                => true,
	);
}

function ipo_sl_highlights_slide_fields() {
	return array(
		array(
			'key'   => 'field_ipo_sl_highlights_slide_title',
			'label' => 'כותרת',
			'name'  => 'title',
			'type'  => 'text',
		),
		array(
			'key'           => 'field_ipo_sl_highlights_slide_image',
			'label'         => 'תמונה',
			'name'          => 'image',
			'type'          => 'image',
			'return_format' => 'id',
			'preview_size'  => 'medium',
			'instructions'  => 'לרוחב, יחס 2:1. מומלץ 1600×800 פיקסלים.',
			'wrapper'       => array( 'width' => '50' ),
		),
		array(
			'key'           => 'field_ipo_sl_highlights_slide_image_mobile',
			'label'         => 'תמונה למובייל',
			'name'          => 'image_mobile',
			'type'          => 'image',
			'return_format' => 'id',
			'preview_size'  => 'medium',
			'instructions'  => 'ריק = התמונה הרגילה.',
			'wrapper'       => array( 'width' => '50' ),
		),
		array(
			'key'          => 'field_ipo_sl_highlights_slide_text',
			'label'        => 'טקסט',
			'name'         => 'text',
			'type'         => 'wysiwyg',
			'tabs'         => 'all',
			'toolbar'      => 'basic',
			'media_upload' => 0,
			'delay'        => 1,
		),
		array(
			'key'          => 'field_ipo_sl_highlights_slide_button_text',
			'label'        => 'טקסט הכפתור',
			'name'         => 'button_text',
			'type'         => 'text',
			'instructions' => 'ריק = בלי כפתור.',
			'wrapper'      => array( 'width' => '50' ),
		),
		array(
			'key'          => 'field_ipo_sl_highlights_slide_button_link',
			'label'        => 'לינק לכפתור',
			'name'         => 'button_link',
			'type'         => 'url',
			'instructions' => 'ריק = הכפתור אפור ולא לחיץ.',
			'wrapper'      => array( 'width' => '50' ),
		),
	);
}

/* -------------------------------------------------------------------------
 * Markup
 * ---------------------------------------------------------------------- */

function ipo_sl_render_highlights( $page_id ) {
	$slides = get_field( 'sl_highlights_slides', $page_id );
	if ( empty( $slides ) || ! is_array( $slides ) ) {
		return;
	}

	$title    = (string) get_field( 'sl_highlights_title', $page_id );
	$subtitle = (string) get_field( 'sl_highlights_subtitle', $page_id );
	?>
	<section class="ipo-sl-section ipo-sl-section--highlights">
		<div class="ipo-sl-wrap">
			<div class="splide ipo-sl-splide ipo-sl-splide--highlights" aria-label="<?php echo esc_attr( $title ? $title : get_the_title( $page_id ) ); ?>">

				<div class="ipo-sl-head">
					<?php if ( $title ) : ?>
						<h2 class="ipo-sl-head__title"><?php echo esc_html( $title ); ?></h2>
					<?php endif; ?>
					<?php if ( $subtitle ) : ?>
						<div class="ipo-sl-head__subtitle"><?php echo wp_kses_post( $subtitle ); ?></div>
					<?php endif; ?>
				</div>

				<div class="ipo-sl-splide__cards">
					<?php // Splide uses these instead of its own; ipo_sl_carousel_script() puts the arrow images in. ?>
					<div class="splide__arrows">
						<button class="splide__arrow splide__arrow--prev" type="button"></button>
						<button class="splide__arrow splide__arrow--next" type="button"></button>
					</div>
					<div class="splide__track">
						<ul class="splide__list">
							<?php foreach ( $slides as $slide ) : ?>
								<li class="splide__slide"><?php ipo_sl_render_highlight( $slide ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>

			</div>
		</div>
	</section>
	<?php
}

/**
 * One slide: the event carousel's card, with a title and free text.
 */
function ipo_sl_render_highlight( $slide ) {
	$picture = ipo_sl_picture( ipo_sl_image_id( $slide['image'] ), ipo_sl_image_id( $slide['image_mobile'] ), $slide['title'] );
	?>
	<article class="ipo-sl-card ipo-sl-card--carousel">

		<?php if ( $picture ) : ?>
			<div class="ipo-sl-card__media"><?php echo $picture; // phpcs:ignore WordPress.Security.EscapeOutput -- built from wp_get_attachment_image ?></div>
		<?php endif; ?>

		<div class="ipo-sl-card__body">
			<div class="ipo-sl-card__inner">

				<?php if ( $slide['title'] ) : ?>
					<h3 class="ipo-sl-card__title"><?php echo esc_html( $slide['title'] ); ?></h3>
				<?php endif; ?>

				<?php if ( $slide['text'] ) : ?>
					<div class="ipo-sl-card__text"><?php echo wp_kses_post( $slide['text'] ); ?></div>
				<?php endif; ?>

				<?php if ( $slide['button_text'] && $slide['button_link'] ) : ?>
					<a class="ipo-sl-card__btn" href="<?php echo esc_url( $slide['button_link'] ); ?>"><?php echo esc_html( $slide['button_text'] ); ?></a>
				<?php elseif ( $slide['button_text'] ) : ?>
					<span class="ipo-sl-card__btn is-disabled"><?php echo esc_html( $slide['button_text'] ); ?></span>
				<?php endif; ?>

			</div>
		</div>
	</article>
	<?php
}

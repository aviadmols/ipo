<?php
/*
* Template Name: עמוד סרטון
*/

/**
 * A YouTube video on top and the page's texts below it.
 * See includes/ipo-video-page.php.
 */

get_header();

global $theme;

$page_id  = get_the_ID();
$title    = get_the_title( $page_id );
$video_id = ipo_video_id( get_post_meta( $page_id, IPO_VIDEO_URL, true ) );
$texts    = ipo_video_texts( $page_id );
$home_id  = (int) get_option( 'page_on_front' );
$english  = defined( 'ICL_LANGUAGE_CODE' ) && 'en' === ICL_LANGUAGE_CODE;
$play     = ( $english ? 'Play video: ' : 'ניגון הסרטון: ' ) . wp_strip_all_tags( $title );
?>

<div class="main-content ipo-video" data-ipo-live>

	<?php if ( $video_id && ! post_password_required() ) : ?>
		<div class="ipo-video__player" data-video="<?php echo esc_attr( $video_id ); ?>" data-title="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>">
			<?php // Without JavaScript the link opens the video on YouTube. ?>
			<a class="ipo-video__play" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $video_id ); ?>" aria-label="<?php echo esc_attr( $play ); ?>">
				<?php
				if ( has_post_thumbnail( $page_id ) ) {
					echo get_the_post_thumbnail(
						$page_id,
						'full',
						array(
							'alt'           => '',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => '(max-width: 1023px) 100vw, 1080px',
						)
					);
				} else {
					$poster = 'https://i.ytimg.com/vi/' . $video_id . '/';
					?>
					<img src="<?php echo esc_url( $poster . 'maxresdefault.jpg' ); ?>" data-fallback="<?php echo esc_url( $poster . 'hqdefault.jpg' ); ?>" alt="" width="1280" height="720" fetchpriority="high">
				<?php } ?>
				<svg class="ipo-video__icon" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><circle cx="50" cy="50" r="48"/><path d="M39 29v42l35-21z"/></svg>
			</a>
		</div>
	<?php endif; ?>

	<?php foreach ( $texts as $lang => $text ) : ?>
		<div class="ipo-video__body" data-lang="<?php echo esc_attr( $lang ); ?>"<?php echo 'en' === $lang ? ' lang="en-US" dir="ltr"' : ''; ?><?php echo array_key_first( $texts ) === $lang ? '' : ' hidden'; ?>>
			<?php ipo_video_render_actions( $page_id, $lang, $text['title'], count( $texts ) > 1 ); ?>
			<h1 class="ipo-video__title"><?php echo esc_html( $text['title'] ); ?></h1>
			<?php if ( '' !== $text['subtitle'] ) : ?>
				<p class="ipo-video__subtitle"><?php echo esc_html( $text['subtitle'] ); ?></p>
			<?php endif; ?>
			<div class="ipo-video__text">
				<?php
				if ( isset( $text['content'] ) ) {
					echo wp_kses_post( $text['content'] );
				} else {
					while ( have_posts() ) {
						the_post();
						the_content();
					}
				}
				?>
			</div>
		</div>
	<?php endforeach; ?>

</div>

<?php // The home page's carousel. Its English one is taken from the English home page when the visitor switches. ?>
<div class="ipo-video-upcoming"<?php echo isset( $texts['en'], $texts['he'] ) ? ' data-en-home="' . esc_url( apply_filters( 'wpml_permalink', home_url( '/' ), 'en' ) ) . '"' : ''; ?>>
	<?php $theme->the_part( 'section-upcoming', array( 'source_id' => $home_id ) ); ?>
</div>

<?php get_footer(); ?>

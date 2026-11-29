<?php
/**
 * Rich text on the front end looks the way it does in the editor.
 *
 * Two things in the theme kept editor formatting from reaching the page:
 *
 * - Colours. Several templates paint whole sections with a rule such as
 *   `.subscribe-section * { color: #000 !important }` (and sometimes
 *   -webkit-text-fill-color, which paints over `color`). A colour set in the
 *   editor is an inline style without !important, so it lost every time.
 * - Lists. The base reset in assets/styles/style.css strips markers, indent
 *   and spacing from every <ul>/<ol>, so numbered lists lost their numbers
 *   and the text after a list sat right against it.
 *
 * The fix is applied to the HTML on its way out, so it covers every WYSIWYG
 * field on every template without touching them one by one:
 *
 * - An element the editor gave a text colour gets the class `ipo-rt-color`,
 *   and its inline colour gets !important. An inline !important beats any
 *   stylesheet rule, and the rules in ipo-custom.css make its contents
 *   follow it.
 * - Each <ul>/<ol> gets the class `ipo-rt-list`, which ipo-custom.css gives
 *   back its markers and spacing, at class weight so a template that styles
 *   its own lists still wins.
 *
 * Hooked before shortcodes run, so markup a shortcode produces (menus,
 * breadcrumbs, forms) is left as it is. Marking is idempotent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mark the editor formatting in a piece of rich text.
 *
 * @param string $html Rich text HTML.
 * @return string
 */
function ipo_rich_text_mark( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	// Most fields have neither, so skip the regex.
	if ( false === stripos( $html, 'color' ) && false === stripos( $html, '<ul' ) && false === stripos( $html, '<ol' ) ) {
		return $html;
	}

	$marked = preg_replace_callback( '/<([a-z][a-z0-9]*)(\s[^<>]*)?>/i', 'ipo_rich_text_mark_tag', $html );

	return null === $marked ? $html : $marked;
}

/**
 * One opening tag.
 *
 * @param array $m Regex match: 1 = tag name, 2 = attributes.
 * @return string
 */
function ipo_rich_text_mark_tag( $m ) {
	$tag   = strtolower( $m[1] );
	$attrs = isset( $m[2] ) ? $m[2] : '';
	$add   = array();

	if ( 'ul' === $tag || 'ol' === $tag ) {
		$add[] = 'ipo-rt-list';
	}

	if ( '' !== $attrs && preg_match( '/\sstyle\s*=\s*("|\')(.*?)\1/is', $attrs, $sm ) ) {
		$count = 0;

		// `color` at the start or after a `;` only, so background-color is left alone.
		$style = preg_replace_callback(
			'/(^|;)(\s*)color\s*:\s*([^;]+?)\s*(?=;|$)/i',
			function ( $c ) {
				if ( false !== stripos( $c[3], '!important' ) ) {
					return $c[0];
				}

				return $c[1] . $c[2] . 'color: ' . $c[3] . ' !important';
			},
			$sm[2],
			-1,
			$count
		);

		if ( $count ) {
			$add[] = 'ipo-rt-color';

			if ( null !== $style && $style !== $sm[2] ) {
				$quote = $sm[1];
				$attrs = str_replace( $sm[0], ' style=' . $quote . $style . $quote, $attrs );
			}
		}
	}

	if ( empty( $add ) ) {
		return $m[0];
	}

	// Keep a self-closing slash at the end.
	$self_closing = '';
	if ( '/' === substr( rtrim( $attrs ), -1 ) ) {
		$attrs        = substr( rtrim( $attrs ), 0, -1 );
		$self_closing = ' /';
	}

	if ( preg_match( '/\sclass\s*=\s*("|\')(.*?)\1/is', $attrs, $cm ) ) {
		$existing = preg_split( '/\s+/', trim( $cm[2] ) );
		$classes  = array_unique( array_filter( array_merge( $existing, $add ) ) );
		$attrs    = str_replace( $cm[0], ' class=' . $cm[1] . implode( ' ', $classes ) . $cm[1], $attrs );
	} else {
		$attrs .= ' class="' . implode( ' ', $add ) . '"';
	}

	return '<' . $m[1] . $attrs . $self_closing . '>';
}

/**
 * Whether this request renders the front end (or front-end AJAX).
 */
function ipo_rich_text_is_front() {
	return ! is_admin() || wp_doing_ajax();
}

// ACF WYSIWYG fields: ACF runs their value through `acf_the_content`, which
// does wpautop at 10 and shortcodes at 11. 9 = before shortcodes.
add_filter(
	'acf_the_content',
	function ( $value ) {
		return ipo_rich_text_is_front() ? ipo_rich_text_mark( $value ) : $value;
	},
	9
);

// Post content (the classic editor of pages and posts). Same position.
add_filter(
	'the_content',
	function ( $content ) {
		return ipo_rich_text_is_front() ? ipo_rich_text_mark( $content ) : $content;
	},
	9
);

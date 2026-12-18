<?php
/**
 * Gutenberg blocks (server-side rendered, no build step needed).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	wp_register_script(
		'lp-block-editor',
		LP_URL . 'assets/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n', 'wp-data', 'wp-core-data' ),
		LP_VERSION,
		true
	);

	$str  = array( 'type' => 'string' );
	$num  = array( 'type' => 'number' );
	$bool = array( 'type' => 'boolean' );

	register_block_type( 'lundberg/portfolio', array(
		'api_version'     => 3,
		'title'           => __( 'Portfolio', 'lundberg-portfolio' ),
		'category'        => 'media',
		'icon'            => 'portfolio',
		'editor_script'   => 'lp-block-editor',
		'style'           => 'lundberg-portfolio',
		'supports'        => array( 'align' => array( 'wide', 'full' ), 'html' => false ),
		'attributes'      => array(
			'layout'         => $str + array( 'default' => 'grid' ),
			'columns'        => $num + array( 'default' => 3 ),
			'columns_tablet' => $num + array( 'default' => 2 ),
			'columns_mobile' => $num + array( 'default' => 1 ),
			'gap'            => $num + array( 'default' => 16 ),
			'ratio'          => $str + array( 'default' => '4/3' ),
			'row_height'     => $num + array( 'default' => 280 ),
			'count'          => $num + array( 'default' => -1 ),
			'per_page'       => $num + array( 'default' => 0 ),
			'category'       => $str + array( 'default' => '' ),
			'filter'         => $bool + array( 'default' => true ),
			'orderby'        => $str + array( 'default' => 'menu_order' ),
			'order'          => $str + array( 'default' => 'ASC' ),
			'hover'          => $str + array( 'default' => 'overlay' ),
			'link'           => $str + array( 'default' => 'page' ),
			'meta'           => $str + array( 'default' => 'category' ),
			'priority'       => $num + array( 'default' => 0 ),
			// '' = not chosen yet (renders projects on the site), 'images' or 'projects'.
			'source'         => $str + array( 'default' => '' ),
			'images'         => array(
				'type'    => 'array',
				'default' => array(),
				'items'   => array( 'type' => 'object' ),
			),
			'align'          => $str,
			'className'      => $str,
		),
		'render_callback' => function ( $attrs ) {
			$attrs['filter'] = ! empty( $attrs['filter'] ) ? 'yes' : 'no';
			$attrs['class']  = trim( ( isset( $attrs['className'] ) ? $attrs['className'] : '' ) . ( ! empty( $attrs['align'] ) ? ' align' . $attrs['align'] : '' ) );
			unset( $attrs['className'], $attrs['align'] );
			$is_images = isset( $attrs['source'] ) && 'images' === $attrs['source'];
			$html      = $is_images ? lp_render_images( $attrs ) : lp_render_portfolio( $attrs );
			if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return '<p>' . ( $is_images
					? esc_html__( 'Inga bilder valda ännu.', 'lundberg-portfolio' )
					: esc_html__( 'Inga projekt med utvald bild hittades.', 'lundberg-portfolio' ) ) . '</p>';
			}
			return $html;
		},
	) );
} );

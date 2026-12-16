<?php
/**
 * Single project page: fact box + gallery appended to the content, and schema.org data.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'portfolio' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! apply_filters( 'lp_auto_append', true, get_the_ID() ) ) {
		return $content;
	}

	$post_id = get_the_ID();
	$facts   = '';
	foreach ( lp_meta_fields() as $key => $label ) {
		$value = get_post_meta( $post_id, $key, true );
		if ( ! $value ) {
			continue;
		}
		if ( 'lp_url' === $key ) {
			$host  = wp_parse_url( $value, PHP_URL_HOST );
			$value = sprintf( '<a href="%s" rel="noopener" target="_blank">%s</a>', esc_url( $value ), esc_html( $host ? preg_replace( '/^www\./', '', $host ) : $value ) );
		} else {
			$value = esc_html( $value );
		}
		$facts .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
	}
	if ( $facts ) {
		wp_enqueue_style( 'lundberg-portfolio' );
		$content = '<dl class="lp-facts">' . $facts . '</dl>' . $content;
	}

	if ( lp_get_gallery_ids( $post_id ) && false === strpos( $content, 'lp-context-gallery' ) && ! has_shortcode( get_post_field( 'post_content', $post_id ), 'lp_gallery' ) ) {
		$content .= lp_render_gallery( apply_filters( 'lp_single_gallery_args', array( 'project' => $post_id ) ) );
	}

	return $content;
}, 20 );

/**
 * JSON-LD: tells Google this is a creative work by the site's company.
 */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'portfolio' ) || ! apply_filters( 'lp_schema', true ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	$images  = array();
	foreach ( array_merge( array( (int) get_post_thumbnail_id( $post_id ) ), lp_get_gallery_ids( $post_id ) ) as $id ) {
		if ( $id && ( $src = wp_get_attachment_image_url( $id, 'full' ) ) ) {
			$images[] = $src;
		}
	}

	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'CreativeWork',
		'name'        => get_the_title( $post_id ),
		'url'         => get_permalink( $post_id ),
		'description' => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
		'creator'     => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		),
		'datePublished' => get_the_date( 'c', $post_id ),
	);
	if ( $images ) {
		$data['image'] = array_values( array_unique( $images ) );
	}
	if ( $year = get_post_meta( $post_id, 'lp_year', true ) ) {
		$data['dateCreated'] = $year;
	}
	if ( $client = get_post_meta( $post_id, 'lp_client', true ) ) {
		$data['sourceOrganization'] = array( '@type' => 'Organization', 'name' => $client );
	}
	$terms = get_the_terms( $post_id, 'portfolio_category' );
	if ( is_array( $terms ) ) {
		$data['genre'] = wp_list_pluck( $terms, 'name' );
	}

	echo '<script type="application/ld+json">' . wp_json_encode( apply_filters( 'lp_schema_data', $data, $post_id ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
} );

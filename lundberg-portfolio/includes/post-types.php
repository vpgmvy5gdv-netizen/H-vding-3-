<?php
/**
 * Post type and taxonomies.
 *
 * Uses the same names as Visual Portfolio (portfolio, portfolio_category, portfolio_tag)
 * so that existing projects, categories and URLs keep working after the switch.
 */

defined( 'ABSPATH' ) || exit;

function lp_register_post_types() {
	if ( ! post_type_exists( 'portfolio' ) ) {
		register_post_type( 'portfolio', array(
			'labels'        => array(
				'name'               => __( 'Portfolio', 'lundberg-portfolio' ),
				'singular_name'      => __( 'Projekt', 'lundberg-portfolio' ),
				'add_new'            => __( 'Nytt projekt', 'lundberg-portfolio' ),
				'add_new_item'       => __( 'Lägg till projekt', 'lundberg-portfolio' ),
				'edit_item'          => __( 'Redigera projekt', 'lundberg-portfolio' ),
				'all_items'          => __( 'Alla projekt', 'lundberg-portfolio' ),
				'search_items'       => __( 'Sök projekt', 'lundberg-portfolio' ),
				'not_found'          => __( 'Inga projekt hittades', 'lundberg-portfolio' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => true,
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 20,
			'rewrite'       => array( 'slug' => apply_filters( 'lp_portfolio_slug', 'portfolio' ) ),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
		) );
	}

	if ( ! taxonomy_exists( 'portfolio_category' ) ) {
		register_taxonomy( 'portfolio_category', 'portfolio', array(
			'labels'            => array(
				'name'          => __( 'Kategorier', 'lundberg-portfolio' ),
				'singular_name' => __( 'Kategori', 'lundberg-portfolio' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio-kategori' ),
		) );
	}

	if ( ! taxonomy_exists( 'portfolio_tag' ) ) {
		register_taxonomy( 'portfolio_tag', 'portfolio', array(
			'labels'            => array(
				'name'          => __( 'Taggar', 'lundberg-portfolio' ),
				'singular_name' => __( 'Tagg', 'lundberg-portfolio' ),
			),
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio-tagg' ),
		) );
	}
}
// Priority 20 so that Visual Portfolio (if still active) registers first and we don't collide.
add_action( 'init', 'lp_register_post_types', 20 );

/**
 * Thumbnail column in the admin list.
 */
add_filter( 'manage_portfolio_posts_columns', function ( $cols ) {
	return array_slice( $cols, 0, 1, true ) + array( 'lp_thumb' => '' ) + array_slice( $cols, 1, null, true );
} );

add_action( 'manage_portfolio_posts_custom_column', function ( $col, $post_id ) {
	if ( 'lp_thumb' === $col ) {
		echo get_the_post_thumbnail( $post_id, array( 60, 60 ), array( 'style' => 'width:60px;height:60px;object-fit:cover;border-radius:4px' ) );
	}
}, 10, 2 );

add_action( 'admin_head', function () {
	echo '<style>.column-lp_thumb{width:70px}</style>';
} );

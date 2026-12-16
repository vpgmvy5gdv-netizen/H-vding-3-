<?php
/**
 * Switching from Visual Portfolio.
 *
 * - Projects, categories and tags are reused as-is (same post type and taxonomy names).
 * - When Visual Portfolio is deactivated, its shortcode and blocks keep rendering
 *   (as a standard portfolio grid) so no page goes blank before you have replaced them.
 * - Portfolio → Byt från Visual Portfolio lists every page that still uses it.
 */

defined( 'ABSPATH' ) || exit;

function lp_vp_is_active() {
	return class_exists( 'Visual_Portfolio' ) || defined( 'VISUAL_PORTFOLIO_VERSION' );
}

add_action( 'init', function () {
	if ( lp_vp_is_active() ) {
		return;
	}
	$fallback = function () {
		return lp_render_portfolio( apply_filters( 'lp_vp_fallback_args', array() ) );
	};
	if ( ! shortcode_exists( 'visual_portfolio' ) ) {
		add_shortcode( 'visual_portfolio', $fallback );
	}
	$registry = WP_Block_Type_Registry::get_instance();
	foreach ( array( 'visual-portfolio/block', 'visual-portfolio/saved' ) as $name ) {
		if ( ! $registry->is_registered( $name ) ) {
			register_block_type( $name, array(
				'render_callback' => $fallback,
				'attributes'      => array(), // Unknown VP attributes are ignored.
			) );
		}
	}
}, 30 );

add_action( 'admin_notices', function () {
	if ( ! lp_vp_is_active() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'Lundberg Portfolio är aktivt. Visual Portfolio kan inaktiveras – projekten finns kvar.', 'lundberg-portfolio' ),
		esc_url( admin_url( 'edit.php?post_type=portfolio&page=lp-migrate' ) ),
		esc_html__( 'Se vilka sidor som behöver uppdateras', 'lundberg-portfolio' )
	);
} );

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=portfolio',
		__( 'Byt från Visual Portfolio', 'lundberg-portfolio' ),
		__( 'Byt från Visual Portfolio', 'lundberg-portfolio' ),
		'edit_pages',
		'lp-migrate',
		'lp_render_migration_page'
	);
} );

function lp_render_migration_page() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results(
		"SELECT ID, post_title, post_type, post_status FROM {$wpdb->posts}
		 WHERE post_status IN ('publish','draft','private','future')
		 AND post_type NOT IN ('revision','vp_lists')
		 AND ( post_content LIKE '%[visual_portfolio%' OR post_content LIKE '%wp:visual-portfolio/%' )
		 ORDER BY post_type, post_title"
	);

	echo '<div class="wrap"><h1>' . esc_html__( 'Byt från Visual Portfolio', 'lundberg-portfolio' ) . '</h1>';
	echo '<ol>';
	echo '<li>' . esc_html__( 'Dina projekt, kategorier och taggar används direkt – inget behöver flyttas.', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Ersätt Visual Portfolio-blocken nedan med blocket "Portfolio" (eller kortkoden [lundberg_portfolio]).', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Inaktivera Visual Portfolio. Sidor du inte hunnit uppdatera visar ett standardrutnät i stället för att bli tomma.', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Lägg gärna in galleribilder i "Projektdetaljer" på varje projekt.', 'lundberg-portfolio' ) . '</li>';
	echo '</ol>';

	if ( ! $rows ) {
		echo '<p><strong>' . esc_html__( 'Inga sidor använder Visual Portfolio längre. ✓', 'lundberg-portfolio' ) . '</strong></p></div>';
		return;
	}

	echo '<h2>' . esc_html__( 'Sidor som fortfarande använder Visual Portfolio', 'lundberg-portfolio' ) . '</h2>';
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Titel', 'lundberg-portfolio' ) . '</th><th>' . esc_html__( 'Typ', 'lundberg-portfolio' ) . '</th><th>' . esc_html__( 'Status', 'lundberg-portfolio' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		printf(
			'<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td></tr>',
			esc_url( get_edit_post_link( $row->ID ) ),
			esc_html( $row->post_title ?: '#' . $row->ID ),
			esc_html( $row->post_type ),
			esc_html( $row->post_status )
		);
	}
	echo '</tbody></table></div>';
}

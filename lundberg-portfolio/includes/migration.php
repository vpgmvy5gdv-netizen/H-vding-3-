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

/**
 * Preview: while Visual Portfolio is still active, editors can open any page with
 * ?lp_preview=1 to see it as it will look once Visual Portfolio is deactivated.
 */
function lp_is_preview() {
	return lp_vp_is_active() && isset( $_GET['lp_preview'] ) && current_user_can( 'edit_pages' ); // phpcs:ignore WordPress.Security.NonceVerification
}

add_filter( 'render_block', function ( $html, $block ) {
	if ( ! empty( $block['blockName'] ) && 0 === strpos( $block['blockName'], 'visual-portfolio/' ) && lp_is_preview() ) {
		return lp_render_portfolio( apply_filters( 'lp_vp_fallback_args', array() ) );
	}
	return $html;
}, 10, 2 );

add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( 'visual_portfolio' === $tag && lp_is_preview() ) {
		return lp_render_portfolio( apply_filters( 'lp_vp_fallback_args', array() ) );
	}
	return $html;
}, 10, 2 );

add_action( 'wp_footer', function () {
	if ( lp_is_preview() ) {
		echo '<div style="position:fixed;left:12px;bottom:12px;z-index:99999;background:#16181a;color:#fff;padding:10px 14px;border-radius:6px;font:14px/1.3 system-ui,sans-serif">'
			. esc_html__( 'Förhandsvisning utan Visual Portfolio – besökare ser fortfarande den vanliga sidan.', 'lundberg-portfolio' )
			. '</div>';
	}
} );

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
	echo '<p>' . esc_html__( 'Båda pluginen kan vara aktiva samtidigt. Besökarna ser ingen skillnad förrän du byter block eller inaktiverar Visual Portfolio.', 'lundberg-portfolio' ) . '</p>';
	echo '<ol>';
	echo '<li>' . esc_html__( 'Dina projekt, kategorier och taggar används direkt – inget behöver flyttas.', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Ersätt Visual Portfolio-blocken nedan med blocket "Portfolio" (eller kortkoden [lundberg_portfolio]).', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Inaktivera Visual Portfolio. Sidor du inte hunnit uppdatera visar ett standardrutnät i stället för att bli tomma.', 'lundberg-portfolio' ) . '</li>';
	echo '<li>' . esc_html__( 'Lägg gärna in galleribilder i "Projektdetaljer" på varje projekt.', 'lundberg-portfolio' ) . '</li>';
	echo '</ol>';

	$slugs = lp_slugs();
	$type  = get_post_type_object( 'portfolio' );
	printf(
		'<p>%s <code>/%s/</code> · %s <code>/%s/</code></p>',
		esc_html__( 'Projektens adresser som behålls:', 'lundberg-portfolio' ),
		esc_html( $slugs['portfolio'] ),
		esc_html__( 'kategorier:', 'lundberg-portfolio' ),
		esc_html( $slugs['portfolio_category'] )
	);
	if ( lp_vp_is_active() && $type && ! empty( $type->rewrite['slug'] ) && $type->rewrite['slug'] !== $slugs['portfolio'] ) {
		echo '<p>' . esc_html__( 'Ladda om sidan en gång så sparas Visual Portfolios adresser.', 'lundberg-portfolio' ) . '</p>';
	}

	if ( ! $rows ) {
		echo '<p><strong>' . esc_html__( 'Inga sidor använder Visual Portfolio längre. ✓', 'lundberg-portfolio' ) . '</strong></p></div>';
		return;
	}

	echo '<h2>' . esc_html__( 'Sidor som fortfarande använder Visual Portfolio', 'lundberg-portfolio' ) . '</h2>';
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Titel', 'lundberg-portfolio' ) . '</th><th>' . esc_html__( 'Typ', 'lundberg-portfolio' ) . '</th><th>' . esc_html__( 'Status', 'lundberg-portfolio' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$preview = lp_vp_is_active()
			? sprintf( '<a href="%s" target="_blank">%s</a>', esc_url( add_query_arg( 'lp_preview', '1', get_permalink( $row->ID ) ) ), esc_html__( 'Förhandsvisa utan VP', 'lundberg-portfolio' ) )
			: '';
		printf(
			'<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_url( get_edit_post_link( $row->ID ) ),
			esc_html( $row->post_title ?: '#' . $row->ID ),
			esc_html( $row->post_type ),
			esc_html( $row->post_status ),
			$preview // Escaped above.
		);
	}
	echo '</tbody></table></div>';
}

<?php
/**
 * Plugin Name:       Lundberg Portfolio
 * Description:       Lättviktig portfolio med filter, grid/masonry/justified/karusell, projektgallerier och tillgänglig lightbox. Ersätter Visual Portfolio och använder samma innehållstyp, så befintliga projekt finns kvar.
 * Version:           1.2.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Lundberg Design
 * License:           GPL-2.0-or-later
 * Text Domain:       lundberg-portfolio
 */

defined( 'ABSPATH' ) || exit;

define( 'LP_VERSION', '1.2.0' );
define( 'LP_FILE', __FILE__ );
define( 'LP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LP_URL', plugin_dir_url( __FILE__ ) );

require_once LP_DIR . 'includes/post-types.php';
require_once LP_DIR . 'includes/meta.php';
require_once LP_DIR . 'includes/render.php';
require_once LP_DIR . 'includes/blocks.php';
require_once LP_DIR . 'includes/single.php';
require_once LP_DIR . 'includes/migration.php';

/**
 * Register assets (on init so the block editor can use them too). They are only enqueued when a portfolio is rendered.
 */
add_action( 'init', function () {
	wp_register_style( 'lundberg-portfolio', LP_URL . 'assets/portfolio.css', array(), LP_VERSION );
	wp_register_script( 'lundberg-portfolio', LP_URL . 'assets/portfolio.js', array(), LP_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'lundberg-portfolio', 'LP_I18N', array(
		'close'   => __( 'Stäng', 'lundberg-portfolio' ),
		'prev'    => __( 'Föregående', 'lundberg-portfolio' ),
		'next'    => __( 'Nästa', 'lundberg-portfolio' ),
		'project' => __( 'Visa projektet', 'lundberg-portfolio' ),
		'of'      => __( 'av', 'lundberg-portfolio' ),
	) );
} );

register_activation_hook( __FILE__, function () {
	lp_register_post_types();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

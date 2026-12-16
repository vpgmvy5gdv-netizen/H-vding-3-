<?php
/**
 * Project fields: client, year, role, link, grid size and image gallery.
 */

defined( 'ABSPATH' ) || exit;

function lp_meta_fields() {
	return array(
		'lp_client' => __( 'Kund', 'lundberg-portfolio' ),
		'lp_year'   => __( 'År', 'lundberg-portfolio' ),
		'lp_role'   => __( 'Uppdrag / tjänster', 'lundberg-portfolio' ),
		'lp_url'    => __( 'Länk till live-projekt', 'lundberg-portfolio' ),
	);
}

function lp_sizes() {
	return array(
		'normal' => __( 'Normal', 'lundberg-portfolio' ),
		'wide'   => __( 'Bred (2 kolumner)', 'lundberg-portfolio' ),
		'tall'   => __( 'Hög (2 rader)', 'lundberg-portfolio' ),
		'large'  => __( 'Stor (2 × 2)', 'lundberg-portfolio' ),
	);
}

add_action( 'init', function () {
	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( array_keys( lp_meta_fields() ) as $key ) {
		register_post_meta( 'portfolio', $key, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'lp_url' === $key ? 'esc_url_raw' : 'sanitize_text_field',
			'auth_callback'     => $auth,
		) );
	}
	register_post_meta( 'portfolio', 'lp_size', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'default'           => 'normal',
		'sanitize_callback' => function ( $v ) {
			return array_key_exists( $v, lp_sizes() ) ? $v : 'normal';
		},
		'auth_callback'     => $auth,
	) );
	register_post_meta( 'portfolio', 'lp_gallery', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'sanitize_callback' => 'lp_sanitize_id_list',
		'auth_callback'     => $auth,
	) );
}, 25 );

function lp_sanitize_id_list( $value ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
	return implode( ',', array_unique( $ids ) );
}

/**
 * @return int[] Attachment IDs in the project's gallery.
 */
function lp_get_gallery_ids( $post_id ) {
	$raw = (string) get_post_meta( $post_id, 'lp_gallery', true );
	return array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
}

add_action( 'add_meta_boxes_portfolio', function () {
	add_meta_box( 'lp_details', __( 'Projektdetaljer', 'lundberg-portfolio' ), 'lp_render_meta_box', 'portfolio', 'normal', 'high' );
} );

function lp_render_meta_box( $post ) {
	wp_nonce_field( 'lp_save_meta', 'lp_meta_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( lp_meta_fields() as $key => $label ) {
		printf(
			'<tr><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" class="regular-text" id="%1$s" name="%1$s" value="%4$s"></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			'lp_url' === $key ? 'url' : 'text',
			esc_attr( get_post_meta( $post->ID, $key, true ) )
		);
	}

	$size = get_post_meta( $post->ID, 'lp_size', true ) ?: 'normal';
	echo '<tr><th><label for="lp_size">' . esc_html__( 'Storlek i rutnätet', 'lundberg-portfolio' ) . '</label></th><td><select id="lp_size" name="lp_size">';
	foreach ( lp_sizes() as $value => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $size, $value, false ), esc_html( $label ) );
	}
	echo '</select><p class="description">' . esc_html__( 'Gäller layouten "grid". Ger ett bento-/magasinsliknande rutnät.', 'lundberg-portfolio' ) . '</p></td></tr>';

	$ids = lp_get_gallery_ids( $post->ID );
	echo '<tr><th>' . esc_html__( 'Projektgalleri', 'lundberg-portfolio' ) . '</th><td>';
	echo '<input type="hidden" id="lp_gallery" name="lp_gallery" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<ul class="lp-admin-gallery" id="lp-admin-gallery">';
	foreach ( $ids as $id ) {
		echo '<li data-id="' . esc_attr( $id ) . '">' . wp_get_attachment_image( $id, 'thumbnail' ) . '</li>';
	}
	echo '</ul>';
	echo '<button type="button" class="button" id="lp-gallery-edit">' . esc_html__( 'Välj / ändra bilder', 'lundberg-portfolio' ) . '</button> ';
	echo '<button type="button" class="button-link-delete" id="lp-gallery-clear">' . esc_html__( 'Töm', 'lundberg-portfolio' ) . '</button>';
	echo '<p class="description">' . esc_html__( 'Dra bilderna för att ändra ordning. Visas automatiskt under projekttexten och i lightboxen.', 'lundberg-portfolio' ) . '</p>';
	echo '</td></tr></tbody></table>';
}

add_action( 'save_post_portfolio', function ( $post_id ) {
	if ( ! isset( $_POST['lp_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['lp_meta_nonce'] ), 'lp_save_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_merge( array_keys( lp_meta_fields() ), array( 'lp_size', 'lp_gallery' ) ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			// Sanitized by the callbacks registered with register_post_meta().
			update_post_meta( $post_id, $key, wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		}
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'portfolio' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'lp-admin', LP_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), LP_VERSION, true );
	wp_add_inline_style( 'wp-admin', '.lp-admin-gallery{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}.lp-admin-gallery li{margin:0;cursor:move}.lp-admin-gallery img{width:72px;height:72px;object-fit:cover;border-radius:4px;display:block}' );
} );

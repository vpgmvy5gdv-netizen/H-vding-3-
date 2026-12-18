<?php
/**
 * Rendering: [lundberg_portfolio] and [lp_gallery] shortcodes, shared by the blocks.
 */

defined( 'ABSPATH' ) || exit;

function lp_default_args() {
	return array(
		'layout'         => 'grid',      // grid | masonry | justified | carousel
		'columns'        => 3,
		'columns_tablet' => 2,
		'columns_mobile' => 1,
		'gap'            => 16,          // px
		'ratio'          => '4/3',       // grid & carousel: "4/3", "1/1", "16/9", "3/4" or "auto"
		'row_height'     => 280,         // justified: target row height in px
		'count'          => -1,          // max number of projects
		'per_page'       => 0,           // > 0 shows a "Visa fler" button
		'category'       => '',          // category slugs, comma separated
		'tag'            => '',          // tag slugs, comma separated
		'include'        => '',          // project IDs, comma separated (keeps that order)
		'exclude'        => '',          // project IDs, comma separated
		'filter'         => 'yes',       // yes | no
		'filter_all'     => __( 'Alla', 'lundberg-portfolio' ),
		'orderby'        => 'menu_order',// menu_order | date | title | rand
		'order'          => 'ASC',
		'hover'          => 'overlay',   // overlay | below | zoom | none
		'link'           => 'page',      // page | lightbox | gallery | none
		'meta'           => 'category',  // any of: category, year, client (comma separated) or empty
		'image_size'     => 'large',
		'priority'       => 0,           // number of first images to load eagerly (use for above-the-fold grids)
		'class'          => '',
	);
}

function lp_parse_args( $atts ) {
	$a = shortcode_atts( lp_default_args(), (array) $atts );

	$a['layout']         = in_array( $a['layout'], array( 'grid', 'masonry', 'justified', 'carousel' ), true ) ? $a['layout'] : 'grid';
	$a['columns']        = max( 1, min( 8, (int) $a['columns'] ) );
	$a['columns_tablet'] = max( 1, min( $a['columns'], (int) $a['columns_tablet'] ) );
	$a['columns_mobile'] = max( 1, min( $a['columns_tablet'], (int) $a['columns_mobile'] ) );
	$a['gap']            = max( 0, min( 120, (int) $a['gap'] ) );
	$a['row_height']     = max( 80, min( 800, (int) $a['row_height'] ) );
	$a['count']          = (int) $a['count'] ?: -1;
	$a['per_page']       = max( 0, (int) $a['per_page'] );
	$a['priority']       = max( 0, (int) $a['priority'] );
	$a['filter']         = filter_var( $a['filter'], FILTER_VALIDATE_BOOLEAN ) || 'yes' === $a['filter'];
	$a['hover']          = in_array( $a['hover'], array( 'overlay', 'below', 'zoom', 'none' ), true ) ? $a['hover'] : 'overlay';
	$a['link']           = in_array( $a['link'], array( 'page', 'lightbox', 'gallery', 'none' ), true ) ? $a['link'] : 'page';
	$a['orderby']        = in_array( $a['orderby'], array( 'menu_order', 'date', 'title', 'rand' ), true ) ? $a['orderby'] : 'menu_order';
	$a['order']          = 'DESC' === strtoupper( $a['order'] ) ? 'DESC' : 'ASC';
	$a['meta']           = array_filter( array_map( 'trim', explode( ',', (string) $a['meta'] ) ) );

	if ( preg_match( '#^\s*(\d+(?:\.\d+)?)\s*[/:]\s*(\d+(?:\.\d+)?)\s*$#', (string) $a['ratio'], $m ) && (float) $m[2] > 0 ) {
		$a['ratio'] = round( (float) $m[1] / (float) $m[2], 4 );
	} else {
		$a['ratio'] = 'auto';
	}
	return $a;
}

function lp_id_list( $value ) {
	return array_values( array_filter( array_map( 'absint', explode( ',', (string) $value ) ) ) );
}

function lp_slug_list( $value ) {
	return array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $value ) ) ) );
}

/**
 * Shortcode / block entry point for the project grid.
 */
function lp_render_portfolio( $atts = array() ) {
	$a = lp_parse_args( $atts );

	$query = array(
		'post_type'           => 'portfolio',
		'post_status'         => 'publish',
		'posts_per_page'      => $a['count'],
		'orderby'             => 'menu_order' === $a['orderby'] ? array( 'menu_order' => $a['order'], 'date' => 'DESC' ) : $a['orderby'],
		'order'               => $a['order'],
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $ids = lp_id_list( $a['include'] ) ) {
		$query['post__in'] = $ids;
		$query['orderby']  = 'post__in';
	}
	if ( $ids = lp_id_list( $a['exclude'] ) ) {
		$query['post__not_in'] = $ids;
	}
	$tax = array();
	if ( $slugs = lp_slug_list( $a['category'] ) ) {
		$tax[] = array( 'taxonomy' => 'portfolio_category', 'field' => 'slug', 'terms' => $slugs );
	}
	if ( $slugs = lp_slug_list( $a['tag'] ) ) {
		$tax[] = array( 'taxonomy' => 'portfolio_tag', 'field' => 'slug', 'terms' => $slugs );
	}
	if ( $tax ) {
		$query['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	$posts = get_posts( apply_filters( 'lp_query_args', $query, $a ) );
	$items = array();

	foreach ( $posts as $post ) {
		$image_id = (int) get_post_thumbnail_id( $post );
		$gallery  = lp_get_gallery_ids( $post->ID );
		if ( ! $image_id && $gallery ) {
			$image_id = $gallery[0];
		}
		if ( ! $image_id ) {
			continue;
		}
		$terms = get_the_terms( $post, 'portfolio_category' );
		$terms = is_array( $terms ) ? $terms : array();

		$meta = array();
		foreach ( $a['meta'] as $field ) {
			if ( 'category' === $field && $terms ) {
				$meta[] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
			} elseif ( 'year' === $field && ( $v = get_post_meta( $post->ID, 'lp_year', true ) ) ) {
				$meta[] = $v;
			} elseif ( 'client' === $field && ( $v = get_post_meta( $post->ID, 'lp_client', true ) ) ) {
				$meta[] = $v;
			}
		}

		$items[] = array(
			'image'   => $image_id,
			'title'   => get_the_title( $post ),
			'url'     => get_permalink( $post ),
			'terms'   => $terms,
			'meta'    => implode( ' · ', $meta ),
			'size'    => get_post_meta( $post->ID, 'lp_size', true ) ?: 'normal',
			'gallery' => array_values( array_unique( array_merge( array( $image_id ), $gallery ) ) ),
		);
	}

	return lp_render_items( apply_filters( 'lp_items', $items, $a ), $a, 'portfolio' );
}

/**
 * [lp_gallery] – image gallery from a project (default: the current one) or explicit IDs.
 */
function lp_render_gallery( $atts = array() ) {
	$atts = (array) $atts;
	$ids  = isset( $atts['ids'] ) ? lp_id_list( $atts['ids'] ) : array();
	if ( ! $ids ) {
		$post_id = isset( $atts['project'] ) ? absint( $atts['project'] ) : get_the_ID();
		$ids     = $post_id ? lp_get_gallery_ids( $post_id ) : array();
	}
	if ( ! $ids ) {
		return '';
	}
	$atts = wp_parse_args( $atts, array(
		'layout' => 'masonry',
		'link'   => 'lightbox',
		'filter' => 'no',
		'hover'  => 'zoom',
		'ratio'  => 'auto',
		'meta'   => '',
	) );
	$a = lp_parse_args( $atts );
	$a['filter'] = false;
	if ( 'gallery' === $a['link'] ) {
		$a['link'] = 'lightbox';
	}

	$items = array();
	foreach ( $ids as $id ) {
		if ( ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$items[] = array(
			'image'   => $id,
			'title'   => wp_get_attachment_caption( $id ),
			'url'     => '',
			'terms'   => array(),
			'meta'    => '',
			'size'    => 'normal',
			'gallery' => array(),
		);
	}
	return lp_render_items( $items, $a, 'gallery' );
}

/**
 * Images picked directly in the block. Each image may have its own title, filter
 * categories (comma separated), link and grid size.
 */
function lp_render_images( $atts ) {
	$images = isset( $atts['images'] ) && is_array( $atts['images'] ) ? $atts['images'] : array();
	unset( $atts['images'], $atts['source'] );
	$a     = lp_parse_args( $atts );
	$items = array();

	foreach ( $images as $img ) {
		$id = isset( $img['id'] ) ? absint( $img['id'] ) : 0;
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$title = isset( $img['title'] ) ? sanitize_text_field( $img['title'] ) : '';
		if ( '' === $title ) {
			$title = (string) wp_get_attachment_caption( $id );
		}
		$terms = array();
		$names = isset( $img['category'] ) ? explode( ',', sanitize_text_field( $img['category'] ) ) : array();
		foreach ( $names as $name ) {
			$name = trim( $name );
			if ( '' !== $name ) {
				$terms[] = (object) array( 'slug' => sanitize_title( $name ), 'name' => $name );
			}
		}
		$size = isset( $img['size'] ) && array_key_exists( $img['size'], lp_sizes() ) ? $img['size'] : 'normal';

		$items[] = array(
			'image'   => $id,
			'title'   => $title,
			'url'     => isset( $img['url'] ) ? esc_url_raw( $img['url'] ) : '',
			'terms'   => $terms,
			'meta'    => in_array( 'category', $a['meta'], true ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '',
			'size'    => $size,
			'gallery' => array(),
		);
	}

	if ( $a['count'] > 0 ) {
		$items = array_slice( $items, 0, $a['count'] );
	}
	return lp_render_items( apply_filters( 'lp_image_items', $items, $a ), $a, 'images' );
}

add_action( 'init', function () {
	add_shortcode( 'lundberg_portfolio', 'lp_render_portfolio' );
	add_shortcode( 'lp_gallery', 'lp_render_gallery' );
} );

/**
 * Data the lightbox needs for one image.
 */
function lp_lightbox_data( $image_id, $caption = '' ) {
	$full = wp_get_attachment_image_src( $image_id, 'full' );
	if ( ! $full ) {
		return null;
	}
	return array(
		'src'     => $full[0],
		'w'       => (int) $full[1],
		'h'       => (int) $full[2],
		'srcset'  => (string) wp_get_attachment_image_srcset( $image_id, 'full' ),
		'caption' => $caption ?: (string) wp_get_attachment_caption( $image_id ),
		'alt'     => (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
	);
}

function lp_render_items( $items, $a, $context ) {
	static $instance = 0;
	if ( ! $items ) {
		return '';
	}
	$instance++;
	$uid = 'lp-' . $instance;

	wp_enqueue_style( 'lundberg-portfolio' );
	wp_enqueue_script( 'lundberg-portfolio' );

	// Responsive "sizes" so the browser downloads the right image width.
	if ( 'justified' === $a['layout'] ) {
		$sizes_base = '(max-width: 560px) 100vw, %dpx';
	} else {
		$sizes_base = sprintf(
			'(max-width: 560px) %dvw, (max-width: 900px) %dvw, %dvw',
			ceil( 100 / $a['columns_mobile'] ),
			ceil( 100 / $a['columns_tablet'] ),
			ceil( 100 / ( 'carousel' === $a['layout'] ? max( 1, $a['columns'] - 0.5 ) : $a['columns'] ) )
		);
	}

	$style = sprintf(
		'--lp-cols:%d;--lp-cols-md:%d;--lp-cols-sm:%d;--lp-gap:%dpx;--lp-row-h:%dpx;%s',
		$a['columns'],
		$a['columns_tablet'],
		$a['columns_mobile'],
		$a['gap'],
		$a['row_height'],
		'auto' !== $a['ratio'] ? '--lp-ratio:' . $a['ratio'] . ';' : ''
	);

	$classes = array(
		'lp-portfolio',
		'lp-layout-' . $a['layout'],
		'lp-hover-' . $a['hover'],
		'lp-context-' . $context,
		'auto' === $a['ratio'] ? 'lp-ratio-auto' : 'lp-ratio-fixed',
	);
	foreach ( array( 'cols' => 'columns', 'md' => 'columns_tablet', 'sm' => 'columns_mobile' ) as $prefix => $key ) {
		if ( 1 === $a[ $key ] ) {
			$classes[] = 'lp-' . $prefix . '-1';
		}
	}
	if ( $a['class'] ) {
		$classes = array_merge( $classes, array_map( 'sanitize_html_class', explode( ' ', $a['class'] ) ) );
	}

	ob_start();
	printf(
		'<div id="%1$s" class="%2$s" style="%3$s" data-lp-link="%4$s" data-lp-per-page="%5$d">',
		esc_attr( $uid ),
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( $style ),
		esc_attr( $a['link'] ),
		(int) $a['per_page']
	);

	// Filter buttons, built from the categories that actually appear.
	if ( $a['filter'] ) {
		$all_terms = array();
		foreach ( $items as $item ) {
			foreach ( $item['terms'] as $t ) {
				$all_terms[ $t->slug ] = $t;
			}
		}
		if ( count( $all_terms ) > 1 ) {
			uasort( $all_terms, function ( $x, $y ) {
				return strnatcasecmp( $x->name, $y->name );
			} );
			echo '<div class="lp-filter" role="group" aria-label="' . esc_attr__( 'Filtrera projekt', 'lundberg-portfolio' ) . '">';
			echo '<button type="button" class="lp-filter-btn" data-lp-filter="*" aria-pressed="true">' . esc_html( $a['filter_all'] ) . '</button>';
			foreach ( $all_terms as $t ) {
				printf(
					'<button type="button" class="lp-filter-btn" data-lp-filter="%s" aria-pressed="false">%s</button>',
					esc_attr( $t->slug ),
					esc_html( $t->name )
				);
			}
			echo '</div>';
		}
	}

	if ( 'carousel' === $a['layout'] ) {
		echo '<div class="lp-carousel-nav">';
		echo '<button type="button" class="lp-carousel-prev" aria-label="' . esc_attr__( 'Föregående', 'lundberg-portfolio' ) . '" aria-controls="' . esc_attr( $uid ) . '-list">&#8592;</button>';
		echo '<button type="button" class="lp-carousel-next" aria-label="' . esc_attr__( 'Nästa', 'lundberg-portfolio' ) . '" aria-controls="' . esc_attr( $uid ) . '-list">&#8594;</button>';
		echo '</div>';
	}

	printf( '<ul class="lp-items" id="%s-list" role="list">', esc_attr( $uid ) );

	foreach ( $items as $i => $item ) {
		$meta  = wp_get_attachment_metadata( $item['image'] );
		$w     = ! empty( $meta['width'] ) ? (int) $meta['width'] : 4;
		$h     = ! empty( $meta['height'] ) ? (int) $meta['height'] : 3;
		$ar    = round( $w / max( 1, $h ), 4 );
		$sizes = 'justified' === $a['layout'] ? sprintf( $sizes_base, ceil( $ar * $a['row_height'] * 1.25 ) ) : $sizes_base;
		$eager = $i < $a['priority'];

		$img_attr = array(
			'class'    => 'lp-img',
			'sizes'    => $sizes,
			'loading'  => $eager ? 'eager' : 'lazy',
			'decoding' => 'async',
		);
		if ( 0 === $i && $eager ) {
			$img_attr['fetchpriority'] = 'high';
		}
		if ( ! get_post_meta( $item['image'], '_wp_attachment_image_alt', true ) && $item['title'] ) {
			$img_attr['alt'] = wp_strip_all_tags( $item['title'] );
		}
		$img = wp_get_attachment_image( $item['image'], $a['image_size'], false, $img_attr );

		$slugs   = wp_list_pluck( $item['terms'], 'slug' );
		$hidden  = $a['per_page'] && $i >= $a['per_page'];
		$size    = 'grid' === $a['layout'] ? $item['size'] : 'normal';

		printf(
			'<li class="lp-item lp-size-%1$s" data-lp-terms="%2$s" style="--lp-ar:%3$s"%4$s>',
			esc_attr( $size ),
			esc_attr( implode( ' ', $slugs ) ),
			esc_attr( $ar ),
			$hidden ? ' hidden' : ''
		);

		// Link target & lightbox data.
		$attrs = '';
		$tag   = 'a';
		$href  = $item['url'];
		$own_image = 'images' === $context && ( 'gallery' === $a['link'] || ( 'page' === $a['link'] && ! $item['url'] ) );
		if ( 'lightbox' === $a['link'] || $own_image || ( 'gallery' === $a['link'] && count( $item['gallery'] ) < 2 ) ) {
			$data = lp_lightbox_data( $item['image'], $item['title'] );
			if ( $data ) {
				$data['href'] = $item['url'];
				$attrs        = ' data-lp-item="' . esc_attr( wp_json_encode( $data ) ) . '"';
				$href         = $data['src'];
			}
		} elseif ( 'gallery' === $a['link'] ) {
			$set = array();
			foreach ( $item['gallery'] as $gid ) {
				if ( $d = lp_lightbox_data( $gid ) ) {
					$d['caption'] = $d['caption'] ?: $item['title'];
					$set[]        = $d;
				}
			}
			$attrs = ' data-lp-gallery="' . esc_attr( wp_json_encode( array( 'href' => $item['url'], 'title' => $item['title'], 'images' => $set ) ) ) . '"';
		} elseif ( 'none' === $a['link'] || ! $href ) {
			$tag = 'div';
		}

		if ( 'a' === $tag ) {
			printf( '<a class="lp-link" href="%s"%s>', esc_url( $href ), $attrs ); // $attrs escaped above.
		} else {
			echo '<div class="lp-link">';
		}

		echo '<span class="lp-media">' . $img . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.

		if ( 'none' !== $a['hover'] && ( $item['title'] || $item['meta'] ) ) {
			echo '<span class="lp-caption">';
			if ( $item['title'] ) {
				echo '<span class="lp-title">' . esc_html( $item['title'] ) . '</span>';
			}
			if ( $item['meta'] ) {
				echo '<span class="lp-meta">' . esc_html( $item['meta'] ) . '</span>';
			}
			echo '</span>';
		}

		echo 'a' === $tag ? '</a>' : '</div>';
		echo '</li>';
	}

	echo '</ul>';

	if ( $a['per_page'] && count( $items ) > $a['per_page'] ) {
		echo '<div class="lp-more-wrap"><button type="button" class="lp-more">' . esc_html__( 'Visa fler', 'lundberg-portfolio' ) . '</button></div>';
		echo '<noscript><style>#' . esc_attr( $uid ) . ' .lp-item[hidden]{display:block!important}#' . esc_attr( $uid ) . ' .lp-more-wrap{display:none}</style></noscript>';
	}

	echo '<p class="lp-status screen-reader-text" aria-live="polite"></p>';
	echo '</div>';

	return ob_get_clean();
}

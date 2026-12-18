/* Block editor UI for lundberg/portfolio. Plain JS, no build step. */
( function ( wp ) {
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function opts( map ) {
		return Object.keys( map ).map( function ( k ) {
			return { value: k, label: map[ k ] };
		} );
	}

	// Keep per-image settings (title, category, link, size) when the selection changes.
	function mergeImages( selection, current ) {
		return ( selection || [] ).map( function ( m ) {
			var prev = ( current || [] ).filter( function ( o ) { return o.id === m.id; } )[ 0 ];
			return prev || { id: m.id, title: '', category: '', url: '', size: 'normal' };
		} );
	}

	function ImagePanel( props ) {
		var images = props.images;
		var media = useSelect( function ( select ) {
			return images.map( function ( im ) { return select( 'core' ).getMedia( im.id ); } );
		}, [ images.map( function ( im ) { return im.id; } ).join( ',' ) ] );

		function update( i, key, value ) {
			var next = images.slice();
			next[ i ] = Object.assign( {}, next[ i ] );
			next[ i ][ key ] = value;
			props.onChange( next );
		}
		function move( i, d ) {
			var j = i + d;
			if ( j < 0 || j >= images.length ) { return; }
			var next = images.slice();
			var t = next[ i ]; next[ i ] = next[ j ]; next[ j ] = t;
			props.onChange( next );
		}
		function remove( i ) {
			props.onChange( images.filter( function ( _, k ) { return k !== i; } ) );
		}

		return el( 'div', { className: 'lp-image-list' },
			el( 'p', { style: { marginTop: 0, color: '#757575' } },
				'Kategori används för filterknapparna. Länk är valfri – utan länk öppnas bilden i lightbox.' ),
			images.map( function ( im, i ) {
				var m = media[ i ];
				var src = m && m.media_details && m.media_details.sizes && m.media_details.sizes.thumbnail
					? m.media_details.sizes.thumbnail.source_url
					: ( m ? m.source_url : '' );
				return el( 'div', { key: im.id + '-' + i, style: { borderTop: '1px solid #e0e0e0', padding: '12px 0' } },
					el( 'div', { style: { display: 'flex', gap: '8px', alignItems: 'center', marginBottom: '8px' } },
						src ? el( 'img', { src: src, alt: '', style: { width: 48, height: 48, objectFit: 'cover', borderRadius: 3 } } ) : el( c.Spinner ),
						el( 'strong', { style: { flex: 1, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, 'Bild ' + ( i + 1 ) ),
						el( c.Button, { icon: 'arrow-up-alt2', label: 'Flytta upp', size: 'small', disabled: i === 0, onClick: function () { move( i, -1 ); } } ),
						el( c.Button, { icon: 'arrow-down-alt2', label: 'Flytta ner', size: 'small', disabled: i === images.length - 1, onClick: function () { move( i, 1 ); } } ),
						el( c.Button, { icon: 'no-alt', label: 'Ta bort', size: 'small', isDestructive: true, onClick: function () { remove( i ); } } )
					),
					el( c.TextControl, { label: 'Titel', value: im.title || '', placeholder: m && m.caption ? m.caption.raw : '', onChange: function ( v ) { update( i, 'title', v ); } } ),
					el( c.TextControl, { label: 'Kategori (t.ex. Webb, Print)', value: im.category || '', onChange: function ( v ) { update( i, 'category', v ); } } ),
					el( c.TextControl, { label: 'Länk (valfri)', type: 'url', value: im.url || '', onChange: function ( v ) { update( i, 'url', v ); } } ),
					props.layout === 'grid' && el( c.SelectControl, { label: 'Storlek i rutnätet', value: im.size || 'normal', onChange: function ( v ) { update( i, 'size', v ); }, options: opts( {
						normal: 'Normal', wide: 'Bred (2 kolumner)', tall: 'Hög (2 rader)', large: 'Stor (2 × 2)'
					} ) } )
				);
			} )
		);
	}

	wp.blocks.registerBlockType( 'lundberg/portfolio', {
		keywords: [ 'lundberg', 'galleri', 'bilder', 'projekt', 'portfolio' ],
		edit: function ( props ) {
			var a = props.attributes;
			var images = a.images || [];
			var isImages = a.source === 'images';
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			var blockProps = be.useBlockProps();

			var terms = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', 'portfolio_category', { per_page: 100 } );
			}, [] ) || [];

			function onSelectImages( selection ) {
				props.setAttributes( { source: 'images', images: mergeImages( selection, images ) } );
			}

			// 1. Not chosen yet: ask what to show.
			if ( ! a.source ) {
				return el( 'div', blockProps,
					el( c.Placeholder, { icon: 'portfolio', label: 'Portfolio', instructions: 'Vad ska visas?' },
						el( be.MediaUploadCheck, null,
							el( be.MediaUpload, {
								onSelect: onSelectImages, allowedTypes: [ 'image' ], multiple: true, gallery: true,
								render: function ( o ) { return el( c.Button, { variant: 'primary', onClick: o.open }, 'Välj bilder' ); }
							} )
						),
						el( c.Button, { variant: 'secondary', onClick: function () { props.setAttributes( { source: 'projects' } ); } }, 'Visa projekt' )
					)
				);
			}

			// 2. Images mode without images: drop zone / upload / media library.
			if ( isImages && ! images.length ) {
				return el( 'div', blockProps,
					el( be.MediaPlaceholder, {
						icon: 'format-gallery',
						labels: { title: 'Portfolio – bilder', instructions: 'Dra in bilder hit, ladda upp eller välj från mediabiblioteket.' },
						onSelect: onSelectImages,
						accept: 'image/*',
						allowedTypes: [ 'image' ],
						multiple: true
					} )
				);
			}

			var editButton = isImages && el( be.BlockControls, { group: 'other' },
				el( be.MediaUploadCheck, null,
					el( be.MediaUpload, {
						onSelect: onSelectImages, allowedTypes: [ 'image' ], multiple: true, gallery: true,
						value: images.map( function ( im ) { return im.id; } ),
						render: function ( o ) { return el( c.ToolbarButton, { onClick: o.open }, 'Lägg till / ändra bilder' ); }
					} )
				)
			);

			var selected = a.category ? a.category.split( ',' ) : [];
			var categoryControls = terms.map( function ( t ) {
				return el( c.CheckboxControl, {
					key: t.id,
					label: t.name,
					checked: selected.indexOf( t.slug ) !== -1,
					onChange: function ( on ) {
						var next = selected.filter( function ( s ) { return s !== t.slug; } );
						if ( on ) { next.push( t.slug ); }
						props.setAttributes( { category: next.join( ',' ) } );
					}
				} );
			} );

			return el( Fragment, null,
				editButton,
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: 'Innehåll' },
						el( c.SelectControl, { label: 'Visa', value: a.source, onChange: set( 'source' ), options: opts( {
							images: 'Bilder som jag väljer här', projects: 'Projekt (från Portfolio-menyn)'
						} ) } ),
						isImages && el( be.MediaUploadCheck, null,
							el( be.MediaUpload, {
								onSelect: onSelectImages, allowedTypes: [ 'image' ], multiple: true, gallery: true,
								value: images.map( function ( im ) { return im.id; } ),
								render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open, style: { marginBottom: 8 } }, 'Lägg till / ändra bilder (' + images.length + ')' ); }
							} )
						),
						! isImages && el( c.RangeControl, { label: 'Max antal projekt (-1 = alla)', value: a.count, min: -1, max: 100, onChange: set( 'count' ) } ),
						! isImages && el( c.SelectControl, { label: 'Sortering', value: a.orderby, onChange: set( 'orderby' ), options: opts( {
							menu_order: 'Egen ordning', date: 'Datum', title: 'Titel', rand: 'Slumpad'
						} ) } ),
						! isImages && el( c.SelectControl, { label: 'Riktning', value: a.order, onChange: set( 'order' ), options: opts( { ASC: 'Stigande', DESC: 'Fallande' } ) } ),
						! isImages && categoryControls.length ? el( 'fieldset', null, el( 'legend', null, 'Visa bara kategorier' ), categoryControls ) : null,
						el( c.RangeControl, { label: '"Visa fler" efter (0 = av)', value: a.per_page, min: 0, max: 48, onChange: set( 'per_page' ) } )
					),
					isImages && el( c.PanelBody, { title: 'Bilder (' + images.length + ')', initialOpen: false },
						el( ImagePanel, { images: images, layout: a.layout, onChange: set( 'images' ) } )
					),
					el( c.PanelBody, { title: 'Layout', initialOpen: false },
						el( c.SelectControl, { label: 'Layout', value: a.layout, onChange: set( 'layout' ), options: opts( {
							grid: 'Rutnät', masonry: 'Masonry', justified: 'Justified (rader)', carousel: 'Karusell'
						} ) } ),
						el( c.RangeControl, { label: 'Kolumner (dator)', value: a.columns, min: 1, max: 8, onChange: set( 'columns' ) } ),
						el( c.RangeControl, { label: 'Kolumner (surfplatta)', value: a.columns_tablet, min: 1, max: 6, onChange: set( 'columns_tablet' ) } ),
						el( c.RangeControl, { label: 'Kolumner (mobil)', value: a.columns_mobile, min: 1, max: 3, onChange: set( 'columns_mobile' ) } ),
						el( c.RangeControl, { label: 'Mellanrum (px)', value: a.gap, min: 0, max: 80, onChange: set( 'gap' ) } ),
						( a.layout === 'grid' || a.layout === 'carousel' ) && el( c.SelectControl, { label: 'Bildformat', value: a.ratio, onChange: set( 'ratio' ), options: opts( {
							'auto': 'Originalformat', '1/1': 'Kvadrat 1:1', '4/3': 'Liggande 4:3', '3/2': 'Liggande 3:2', '16/9': 'Bred 16:9', '3/4': 'Stående 3:4', '4/5': 'Stående 4:5'
						} ) } ),
						a.layout === 'justified' && el( c.RangeControl, { label: 'Radhöjd (px)', value: a.row_height, min: 120, max: 600, step: 10, onChange: set( 'row_height' ) } ),
						el( c.SelectControl, { label: 'Hover-stil', value: a.hover, onChange: set( 'hover' ), options: opts( {
							overlay: 'Text över bild', below: 'Text under bild', zoom: 'Zoom + text', none: 'Endast bild'
						} ) } )
					),
					el( c.PanelBody, { title: 'Klick & filter', initialOpen: false },
						el( c.ToggleControl, { label: 'Visa filterknappar', checked: a.filter, onChange: set( 'filter' ) } ),
						isImages
							? el( c.SelectControl, { label: 'Vid klick', value: a.link === 'none' ? 'none' : ( a.link === 'lightbox' ? 'lightbox' : 'page' ), onChange: set( 'link' ), options: opts( {
								page: 'Bildens länk om den finns, annars lightbox', lightbox: 'Alltid lightbox', none: 'Ingen länk'
							} ) } )
							: el( c.SelectControl, { label: 'Vid klick', value: a.link, onChange: set( 'link' ), options: opts( {
								page: 'Öppna projektsidan', lightbox: 'Lightbox (omslagsbilder)', gallery: 'Lightbox med projektets galleri', none: 'Ingen länk'
							} ) } ),
						el( c.TextControl, { label: isImages ? 'Metatext (category)' : 'Metatext (category, year, client)', value: a.meta, onChange: set( 'meta' ) } ),
						el( c.RangeControl, { label: 'Ladda först direkt (antal bilder ovanför vecket)', value: a.priority, min: 0, max: 12, onChange: set( 'priority' ) } )
					)
				),
				el( 'div', blockProps,
					el( c.Disabled, null, el( ServerSideRender, { block: 'lundberg/portfolio', attributes: a, httpMethod: 'POST' } ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );

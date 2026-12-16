/* Block editor UI for lundberg/portfolio. Plain JS, no build step. */
( function ( wp ) {
	var el = wp.element.createElement;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function opts( map ) {
		return Object.keys( map ).map( function ( k ) {
			return { value: k, label: map[ k ] };
		} );
	}

	wp.blocks.registerBlockType( 'lundberg/portfolio', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};

			var terms = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'taxonomy', 'portfolio_category', { per_page: 100 } );
			}, [] ) || [];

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

			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: 'Layout' },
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
					el( c.PanelBody, { title: 'Innehåll', initialOpen: false },
						el( c.RangeControl, { label: 'Max antal projekt (-1 = alla)', value: a.count, min: -1, max: 100, onChange: set( 'count' ) } ),
						el( c.RangeControl, { label: '"Visa fler" efter (0 = av)', value: a.per_page, min: 0, max: 48, onChange: set( 'per_page' ) } ),
						el( c.SelectControl, { label: 'Sortering', value: a.orderby, onChange: set( 'orderby' ), options: opts( {
							menu_order: 'Egen ordning', date: 'Datum', title: 'Titel', rand: 'Slumpad'
						} ) } ),
						el( c.SelectControl, { label: 'Riktning', value: a.order, onChange: set( 'order' ), options: opts( { ASC: 'Stigande', DESC: 'Fallande' } ) } ),
						categoryControls.length ? el( 'fieldset', null, el( 'legend', null, 'Visa bara kategorier' ), categoryControls ) : null
					),
					el( c.PanelBody, { title: 'Klick & filter', initialOpen: false },
						el( c.ToggleControl, { label: 'Visa filterknappar', checked: a.filter, onChange: set( 'filter' ) } ),
						el( c.SelectControl, { label: 'Vid klick', value: a.link, onChange: set( 'link' ), options: opts( {
							page: 'Öppna projektsidan', lightbox: 'Lightbox (omslagsbilder)', gallery: 'Lightbox med projektets galleri', none: 'Ingen länk'
						} ) } ),
						el( c.TextControl, { label: 'Metatext (category, year, client)', value: a.meta, onChange: set( 'meta' ) } ),
						el( c.RangeControl, { label: 'Ladda först direkt (antal bilder ovanför vecket)', value: a.priority, min: 0, max: 12, onChange: set( 'priority' ) } )
					)
				),
				el( c.Disabled, null, el( ServerSideRender, { block: 'lundberg/portfolio', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );

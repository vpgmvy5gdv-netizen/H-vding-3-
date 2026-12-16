/* Gallery picker in the project meta box. */
( function ( $ ) {
	var $input = $( '#lp_gallery' );
	var $list = $( '#lp-admin-gallery' );
	if ( ! $input.length ) {
		return;
	}

	function syncFromList() {
		$input.val( $list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get().join( ',' ) );
	}

	$list.sortable( { update: syncFromList } );

	var frame;
	$( '#lp-gallery-edit' ).on( 'click', function ( e ) {
		e.preventDefault();
		var ids = $input.val() ? $input.val().split( ',' ).map( Number ) : [];

		frame = wp.media( {
			title: 'Projektgalleri',
			button: { text: 'Använd bilderna' },
			library: { type: 'image' },
			multiple: 'add'
		} );

		frame.on( 'open', function () {
			var selection = frame.state().get( 'selection' );
			ids.forEach( function ( id ) {
				var att = wp.media.attachment( id );
				att.fetch();
				selection.add( att );
			} );
		} );

		frame.on( 'select', function () {
			$list.empty();
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				var src = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
				$( '<li>' ).attr( 'data-id', a.id ).data( 'id', a.id )
					.append( $( '<img>' ).attr( { src: src, alt: '' } ) )
					.appendTo( $list );
			} );
			syncFromList();
		} );

		frame.open();
	} );

	$( '#lp-gallery-clear' ).on( 'click', function ( e ) {
		e.preventDefault();
		$list.empty();
		$input.val( '' );
	} );
} )( jQuery );

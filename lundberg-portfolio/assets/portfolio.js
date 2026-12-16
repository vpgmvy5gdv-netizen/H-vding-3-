/* Lundberg Portfolio – filter, load more, carousel and lightbox. No dependencies. */
( function () {
	'use strict';

	var T = window.LP_I18N || { close: 'Stäng', prev: 'Föregående', next: 'Nästa', project: 'Visa projektet', of: 'av' };
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function withTransition( fn ) {
		if ( document.startViewTransition && ! reduceMotion ) {
			document.startViewTransition( fn );
		} else {
			fn();
		}
	}

	/* ---------- Grid: filter + load more ---------- */

	function initPortfolio( root ) {
		var items = Array.prototype.slice.call( root.querySelectorAll( '.lp-item' ) );
		var perPage = parseInt( root.getAttribute( 'data-lp-per-page' ), 10 ) || 0;
		var shown = perPage || items.length;
		var current = '*';
		var buttons = root.querySelectorAll( '.lp-filter-btn' );
		var more = root.querySelector( '.lp-more' );
		var status = root.querySelector( '.lp-status' );
		var param = 'kategori';

		// Give each item a view-transition name so filtering animates smoothly.
		items.forEach( function ( item, i ) {
			item.style.viewTransitionName = root.id + '-i' + i;
		} );

		function matches( item ) {
			return current === '*' || ( ' ' + item.getAttribute( 'data-lp-terms' ) + ' ' ).indexOf( ' ' + current + ' ' ) !== -1;
		}

		function update() {
			var visible = 0;
			var total = 0;
			items.forEach( function ( item ) {
				var ok = matches( item );
				if ( ok ) {
					total++;
				}
				var show = ok && visible < shown;
				if ( show ) {
					visible++;
				}
				item.hidden = ! show;
			} );
			if ( more ) {
				more.parentNode.hidden = visible >= total;
			}
			if ( status ) {
				status.textContent = visible + ' ' + T.of + ' ' + total;
			}
			if ( justified ) {
				justify();
			}
		}

		/* Justified rows: pack images into rows of equal height that fill the width exactly. */
		var justified = root.classList.contains( 'lp-layout-justified' );
		var list = root.querySelector( '.lp-items' );
		var lastWidth = 0;
		function justify() {
			var width = list.clientWidth;
			if ( ! width ) {
				return;
			}
			lastWidth = width;
			var css = getComputedStyle( root );
			var gap = parseFloat( css.getPropertyValue( '--lp-gap' ) ) || 0;
			var target = parseFloat( css.getPropertyValue( '--lp-row-h' ) ) || 280;
			if ( width < 560 ) {
				target *= 0.6;
			}
			var row = [];
			var sum = 0;
			function flush( isLast ) {
				var avail = width - gap * ( row.length - 1 ) - 0.5;
				var h = avail / sum;
				if ( isLast && h > target * 1.2 ) {
					h = target; // Don't blow up a short last row.
				}
				row.forEach( function ( it ) {
					it.style.flex = '0 0 auto';
					it.style.width = Math.floor( it._lpAr * h * 100 ) / 100 + 'px';
				} );
			}
			items.forEach( function ( it ) {
				if ( it.hidden ) {
					return;
				}
				it._lpAr = it._lpAr || parseFloat( it.style.getPropertyValue( '--lp-ar' ) ) || 1;
				row.push( it );
				sum += it._lpAr;
				if ( ( width - gap * ( row.length - 1 ) ) / sum <= target ) {
					flush( false );
					row = [];
					sum = 0;
				}
			} );
			if ( row.length ) {
				flush( true );
			}
		}
		if ( justified && window.ResizeObserver ) {
			new ResizeObserver( function () {
				if ( Math.abs( list.clientWidth - lastWidth ) > 1 ) {
					justify();
				}
			} ).observe( list );
		}

		function setFilter( slug, push ) {
			current = slug;
			shown = perPage || items.length;
			Array.prototype.forEach.call( buttons, function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-lp-filter' ) === slug ? 'true' : 'false' );
			} );
			withTransition( update );
			if ( push && window.history && window.URL ) {
				var url = new URL( window.location.href );
				if ( slug === '*' ) {
					url.searchParams.delete( param );
				} else {
					url.searchParams.set( param, slug );
				}
				window.history.replaceState( null, '', url );
			}
		}

		Array.prototype.forEach.call( buttons, function ( b ) {
			b.addEventListener( 'click', function () {
				setFilter( b.getAttribute( 'data-lp-filter' ), true );
			} );
		} );

		if ( more ) {
			more.addEventListener( 'click', function () {
				var firstNew = null;
				shown += perPage;
				update();
				// Move focus to the first newly revealed project (keyboard users).
				var count = 0;
				items.some( function ( item ) {
					if ( ! item.hidden ) {
						count++;
						if ( count === shown - perPage + 1 ) {
							firstNew = item;
							return true;
						}
					}
					return false;
				} );
				var link = firstNew && firstNew.querySelector( '.lp-link' );
				if ( link && link.focus ) {
					link.focus( { preventScroll: true } );
				}
			} );
		}

		// Shareable filter links: ?kategori=webb
		var initial = new URLSearchParams( window.location.search ).get( param );
		var known = initial && root.querySelector( '.lp-filter-btn[data-lp-filter="' + window.CSS.escape( initial ) + '"]' );
		if ( known ) {
			setFilter( initial, false );
		} else if ( perPage || buttons.length || justified ) {
			update();
		}

		if ( root.classList.contains( 'lp-layout-carousel' ) ) {
			initCarousel( root );
		}
	}

	function initCarousel( root ) {
		var track = root.querySelector( '.lp-items' );
		var prev = root.querySelector( '.lp-carousel-prev' );
		var next = root.querySelector( '.lp-carousel-next' );
		function step( dir ) {
			track.scrollBy( { left: dir * track.clientWidth * 0.9, behavior: reduceMotion ? 'auto' : 'smooth' } );
		}
		function sync() {
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
		}
		prev.addEventListener( 'click', function () { step( -1 ); } );
		next.addEventListener( 'click', function () { step( 1 ); } );
		track.addEventListener( 'scroll', sync, { passive: true } );
		window.addEventListener( 'resize', sync );
		sync();
	}

	/* ---------- Lightbox ---------- */

	var lb = null;
	var slides = [];
	var index = 0;
	var opener = null;

	function build() {
		lb = document.createElement( 'dialog' );
		lb.className = 'lp-lightbox';
		lb.setAttribute( 'aria-label', 'Bildvisning' );
		lb.innerHTML =
			'<div class="lp-lb-bar"><span class="lp-lb-counter" aria-live="polite"></span>' +
			'<button type="button" class="lp-lb-close" aria-label="' + T.close + '">&#10005;</button></div>' +
			'<div class="lp-lb-stage">' +
			'<button type="button" class="lp-lb-prev" aria-label="' + T.prev + '">&#8592;</button>' +
			'<img alt="">' +
			'<button type="button" class="lp-lb-next" aria-label="' + T.next + '">&#8594;</button></div>' +
			'<div class="lp-lb-caption"></div>';
		document.body.appendChild( lb );

		lb.querySelector( '.lp-lb-close' ).addEventListener( 'click', close );
		lb.querySelector( '.lp-lb-prev' ).addEventListener( 'click', function () { go( -1 ); } );
		lb.querySelector( '.lp-lb-next' ).addEventListener( 'click', function () { go( 1 ); } );
		lb.addEventListener( 'close', onClosed );
		lb.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' ) { go( -1 ); }
			if ( e.key === 'ArrowRight' ) { go( 1 ); }
		} );
		// Click on the dark background closes.
		lb.querySelector( '.lp-lb-stage' ).addEventListener( 'click', function ( e ) {
			if ( e.target === e.currentTarget ) { close(); }
		} );

		// Swipe
		var x0 = null;
		var stage = lb.querySelector( '.lp-lb-stage' );
		stage.addEventListener( 'pointerdown', function ( e ) { x0 = e.clientX; } );
		stage.addEventListener( 'pointerup', function ( e ) {
			if ( x0 === null ) { return; }
			var dx = e.clientX - x0;
			x0 = null;
			if ( Math.abs( dx ) > 50 ) { go( dx < 0 ? 1 : -1 ); }
		} );
	}

	function render() {
		var s = slides[ index ];
		var img = lb.querySelector( '.lp-lb-stage img' );
		img.classList.add( 'lp-loading' );
		img.onload = function () { img.classList.remove( 'lp-loading' ); };
		img.removeAttribute( 'srcset' );
		img.sizes = '100vw';
		if ( s.srcset ) { img.srcset = s.srcset; }
		img.src = s.src;
		img.alt = s.alt || s.caption || '';
		if ( s.w && s.h ) { img.width = s.w; img.height = s.h; }

		var cap = lb.querySelector( '.lp-lb-caption' );
		cap.textContent = s.caption || '';
		if ( s.href ) {
			var a = document.createElement( 'a' );
			a.href = s.href;
			a.textContent = T.project + ' →';
			cap.appendChild( a );
		}
		lb.querySelector( '.lp-lb-counter' ).textContent = ( index + 1 ) + ' ' + T.of + ' ' + slides.length;
		lb.classList.toggle( 'lp-single', slides.length < 2 );

		// Preload neighbours so next/prev is instant.
		[ 1, -1 ].forEach( function ( d ) {
			var n = slides[ ( index + d + slides.length ) % slides.length ];
			if ( n && n !== s ) {
				var p = new Image();
				p.sizes = '100vw';
				if ( n.srcset ) { p.srcset = n.srcset; }
				p.src = n.src;
			}
		} );
	}

	function go( d ) {
		if ( slides.length < 2 ) { return; }
		index = ( index + d + slides.length ) % slides.length;
		render();
	}

	function open( list, start, from ) {
		if ( ! list.length ) { return; }
		if ( ! lb ) { build(); }
		slides = list;
		index = start || 0;
		opener = from || null;
		render();
		lb.showModal();
		document.documentElement.style.overflow = 'hidden';
	}

	function close() {
		if ( lb && lb.open ) { lb.close(); }
	}

	function onClosed() {
		document.documentElement.style.overflow = '';
		if ( opener && opener.focus ) { opener.focus( { preventScroll: true } ); }
	}

	function parse( el, attr ) {
		try { return JSON.parse( el.getAttribute( attr ) ); } catch ( e ) { return null; }
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) { return; }
		var link = e.target.closest && e.target.closest( '.lp-portfolio .lp-link' );
		if ( ! link || ! window.HTMLDialogElement ) { return; }

		if ( link.hasAttribute( 'data-lp-gallery' ) ) {
			var g = parse( link, 'data-lp-gallery' );
			if ( ! g || ! g.images || ! g.images.length ) { return; }
			e.preventDefault();
			open( g.images.map( function ( im ) {
				im.href = g.href;
				return im;
			} ), 0, link );
			return;
		}

		if ( link.hasAttribute( 'data-lp-item' ) ) {
			e.preventDefault();
			// Cycle through the images currently visible in this portfolio (respects the active filter).
			var root = link.closest( '.lp-portfolio' );
			var links = Array.prototype.filter.call( root.querySelectorAll( '.lp-link[data-lp-item]' ), function ( l ) {
				return ! l.closest( '.lp-item' ).hidden;
			} );
			open( links.map( function ( l ) { return parse( l, 'data-lp-item' ) || {}; } ), links.indexOf( link ), link );
		}
	} );

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.lp-portfolio' ), function ( root ) {
			if ( ! root.hasAttribute( 'data-lp-ready' ) ) {
				root.setAttribute( 'data-lp-ready', '' );
				initPortfolio( root );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();

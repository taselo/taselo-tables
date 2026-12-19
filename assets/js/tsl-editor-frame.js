/**
 * Inside the preview of the panel: shows the table it is sent, and tells the panel how tall it is and
 * whether it fits the screen.
 *
 *   panel → frame  { html }    frame → panel  { ready } { size: { tall, over, squeezed, view, narrow, wide } } { undo } { redo }
 *
 * wide: where the table is seen on the page, [ left, width, top, height ], or [] when it takes all its width.
 * narrow: Table is wider than this screen, so it is seen as cards (tsl-tables.js: reshape).
 */
( function () {
	'use strict';

	const box = document.getElementById( 'tsl-frame' );
	if ( ! box || window.parent === window ) {
		return;
	}
	const origin = window.location.origin;
	const send = ( message ) => window.parent.postMessage( Object.assign( { taselo: 'tables-frame' }, message ), origin );

	function measure() {
		const tab = box.querySelector( '.tsl-tab' );
		const tall = Math.ceil( box.getBoundingClientRect().height );
		if ( ! tab ) {
			send( { size: { tall, over: 0, squeezed: 0, view: '', narrow: false, wide: [] } } );
			return;
		}
		const w = window.innerWidth;
		const view = tab.getAttribute( w > 1024 ? 'data-computer' : w > 600 ? 'data-tablet' : 'data-phone' );
		const inner = tab.querySelector( '.tsl-tab__box' );
		// How wide the table is, and where: the panel shows no empty page beside it.
		const all = window.innerWidth;
		const r = tab.getBoundingClientRect();
		// Whole pixels inside the table, never outside: no line of white page at its edges.
		const left = Math.ceil( Math.max( 0, r.left ) );
		const across = Math.floor( Math.min( all, r.right ) ) - left;
		// And from where to where down the page, so the page's own room above and below goes too.
		const top = Math.ceil( r.top + window.scrollY );
		const high = Math.floor( r.bottom + window.scrollY ) - top;
		const wide = r.width && across < all - 4 ? [ left, across, top, high ] : [];
		const table = tab.querySelector( 'table' );
		// What it would need with every cell on one line, against what the screen gives it.
		table.style.width = 'max-content';
		const most = table.offsetWidth;
		table.style.width = '';
		send( { size: { tall, over: Math.round( Math.max( table.offsetWidth, inner.scrollWidth ) - inner.clientWidth ), squeezed: most / Math.max( 1, inner.clientWidth ), view, narrow: tab.classList.contains( 'is-narrow' ), wide } } );
	}
	let timer = 0;
	const soon = () => {
		clearTimeout( timer );
		timer = setTimeout( measure, 60 );
	};
	new ResizeObserver( soon ).observe( box );
	window.addEventListener( 'resize', soon );
	window.addEventListener( 'message', ( e ) => {
		if ( e.origin !== origin || ! e.data || e.data.taselo !== 'tables-panel' ) {
			return;
		}
		if ( typeof e.data.html === 'string' ) {
			// What the visitor did in the preview (a word searched, a column ordered) is begun again.
			box.innerHTML = e.data.html;
			box.querySelectorAll( 'img' ).forEach( ( img ) => img.addEventListener( 'load', soon ) );
			soon();
		}
	} );
	// Links go nowhere here.
	document.addEventListener( 'click', ( e ) => e.target.closest( 'a' ) && e.preventDefault(), true );
	document.addEventListener( 'keydown', ( e ) => {
		if ( ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 'z' && ! e.target.closest( 'input, textarea' ) ) {
			e.preventDefault();
			send( e.shiftKey ? { redo: true } : { undo: true } );
		}
	} );
	send( { ready: true } );
} )();

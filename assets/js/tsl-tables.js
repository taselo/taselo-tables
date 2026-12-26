/**
 * <tsl-tables>: what visitors do with a table. Without this script the table is there, whole.
 *
 *   order by a column (a click on its heading; a list in the Cards layout), search, pages,
 *   the shade that says there is more on one side, pictures that open large, and Print.
 */
( function () {
	'use strict';

	if ( window.customElements.get( 'tsl-tables' ) ) {
		return;
	}
	const lang = document.documentElement.lang || undefined;
	const collator = new Intl.Collator( lang, { numeric: true, sensitivity: 'base' } );
	const DECIMAL = ( () => {
		try {
			return ( 1.1 ).toLocaleString( lang ).charAt( 1 );
		} catch ( e ) {
			return '.';
		}
	} )();
	const plain = ( s ) => s.normalize( 'NFD' ).replace( /\p{M}/gu, '' ).toLowerCase();
	/** What a cell says, without the second line another column puts under it (its own words are in that column). */
	const said = ( c ) => {
		const sub = c.querySelectorAll( '.tsl-tab__sub' );
		const all = c.textContent;
		return ( sub.length ? all.slice( 0, all.length - [ ...sub ].reduce( ( n, s ) => n + s.textContent.length, 0 ) ) : all ).trim();
	};
	const still = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	/** How many letters to change, add or take away to go from a to b; past most, it stops counting. */
	function apart( a, b, most ) {
		if ( Math.abs( a.length - b.length ) > most ) {
			return most + 1;
		}
		let last = null;
		let before = Array.from( { length: b.length + 1 }, ( x, i ) => i );
		for ( let i = 1; i <= a.length; i++ ) {
			const now = [ i ];
			let low = i;
			for ( let j = 1; j <= b.length; j++ ) {
				now[ j ] = Math.min( before[ j ] + 1, now[ j - 1 ] + 1, before[ j - 1 ] + ( a[ i - 1 ] === b[ j - 1 ] ? 0 : 1 ) );
				// Two letters written the wrong way round are one mistake: yoag, yoga.
				if ( last && j > 1 && a[ i - 1 ] === b[ j - 2 ] && a[ i - 2 ] === b[ j - 1 ] ) {
					now[ j ] = Math.min( now[ j ], last[ j - 2 ] + 1 );
				}
				low = Math.min( low, now[ j ] );
			}
			if ( low > most ) {
				return most + 1;
			}
			last = before;
			before = now;
		}
		return before[ b.length ];
	}

	/** One picture as large as the screen, for every table of the page. */
	let zoom = null;
	function enlarge( img, words ) {
		if ( ! zoom ) {
			zoom = document.createElement( 'dialog' );
			zoom.className = 'tsl-zoom';
			zoom.innerHTML = '<img alt=""><button type="button" class="tsl-zoom__close"></button>';
			zoom.addEventListener( 'click', ( e ) => e.target.tagName !== 'IMG' && zoom.close() );
			document.body.append( zoom );
		}
		const big = zoom.querySelector( 'img' );
		const close = zoom.querySelector( 'button' );
		close.setAttribute( 'aria-label', words.close || 'Close' );
		big.alt = img.alt;
		big.src = img.currentSrc || img.src;
		// The picture of the library as it was sent, not one of the smaller ones WordPress made.
		const whole = big.src.replace( /-\d+x\d+(\.\w+)(\?.*)?$/, '$1$2' );
		if ( whole !== big.src ) {
			const now = big.src;
			const probe = new Image();
			// Only if it is still the picture in sight: another may have been opened while this one was coming.
			probe.onload = () => zoom.open && big.src === now && ( big.src = whole );
			probe.src = whole;
		}
		zoom.showModal();
		close.focus();
		if ( ! still() ) {
			zoom.animate( { opacity: [ 0, 1 ] }, { duration: 200, easing: 'ease-out' } );
			big.animate( { transform: [ 'scale(0.94)', 'none' ] }, { duration: 260, easing: 'cubic-bezier(0.2, 0, 0, 1)' } );
		}
	}

	/** The file of the library as it was sent, not one of the smaller ones WordPress made; '' when the address is not one of those. */
	const wholeOf = ( url ) => {
		const whole = url.replace( /-\d+x\d+(\.\w+)(\?.*)?$/, '$1$2' );
		return whole !== url ? whole : '';
	};
	/** Whether a picture is there, known in a second at most. */
	const there = ( url ) => new Promise( ( done ) => {
		const probe = new Image();
		const end = ( ok ) => done( ok && probe.naturalWidth > 0 );
		probe.onload = () => end( true );
		probe.onerror = () => end( false );
		setTimeout( () => end( false ), 1000 );
		probe.src = url;
	} );
	/**
	 * With a lightbox lent by another plugin (data-lightbox on the table: its file, its styles, its options, as
	 * Taselo Gallery does), the pictures of the table open in it, all together. False when it cannot: the caller
	 * shows the picture large as always.
	 */
	let lent = null;
	function lightbox( box ) {
		if ( window.TaseloLightbox ) {
			return Promise.resolve();
		}
		if ( window.taseloLightboxLoad ) {
			return window.taseloLightboxLoad(); // a gallery on the page: one loader, one copy
		}
		lent = lent || new Promise( ( done, fail ) => {
			if ( box.css && ! document.querySelector( 'link[href*="tsl-base.css"]' ) ) {
				document.head.append( Object.assign( document.createElement( 'link' ), { rel: 'stylesheet', href: box.css } ) );
			}
			document.head.append( Object.assign( document.createElement( 'script' ), { src: box.js, onload: done, onerror: fail } ) );
		} );
		return lent;
	}
	async function together( img, pics, box ) {
		const group = pics.filter( ( p ) => p.isConnected && ! p.closest( '[hidden]' ) );
		const index = Math.max( 0, group.indexOf( img ) );
		const items = await Promise.all( group.map( async ( p ) => {
			const now = p.currentSrc || p.src;
			// The photo of a gallery says where its whole file is; another, by its address.
			const whole = p.dataset.full || wholeOf( now );
			const big = whole && ( p.dataset.full || ( await there( whole ) ) ) ? whole : now;
			const w = p.naturalWidth || Number( p.getAttribute( 'width' ) );
			const h = p.naturalHeight || Number( p.getAttribute( 'height' ) );
			const ratio = w && h ? w / h : 4 / 3;
			return { type: 'image', src: big, ratio, alt: p.alt || '', caption: p.alt || '', thumb: now, tile: p };
		} ) );
		await lightbox( box );
		window.TaseloLightbox.open( items, index, img, Object.assign( { share: false }, box.options || {}, { from: img } ) );
	}

	/** The names of the months, long and short, in the language of the page and in English; and the words that go with a date. */
	let names = null;
	function calendar() {
		if ( names ) {
			return names;
		}
		const months = new Map( [ [ 'sept', 8 ] ] );
		const others = new Set( 'st nd rd th of the de del di du al to until till bis au a tues thur thurs'.split( ' ' ) );
		[ 'en', lang ].forEach( ( one ) => {
			const put = ( how, day, keep ) => {
				try {
					// The word itself, whatever is around it: "3 marca", "Mo.".
					( plain( new Intl.DateTimeFormat( one, Object.assign( { timeZone: 'UTC' }, how ) ).format( day ) ).match( /\p{L}+/gu ) || [] ).forEach( ( w ) => w.length > 1 && keep( w ) );
				} catch ( e ) {}
			};
			for ( let m = 0; m < 12; m++ ) {
				[ { month: 'long' }, { month: 'short' }, { month: 'long', day: 'numeric' }, { month: 'short', day: 'numeric' } ].forEach( ( how ) => put( how, new Date( Date.UTC( 2027, m, 3 ) ), ( w ) => others.has( w ) || months.set( w, m ) ) );
			}
			for ( let d = 1; d < 8; d++ ) {
				[ { weekday: 'long' }, { weekday: 'short' } ].forEach( ( how ) => put( how, new Date( Date.UTC( 2027, 1, d ) ), ( w ) => others.add( w ) ) );
			}
		} );
		names = { months, others };
		return names;
	}
	/** An hour in minutes: 10:30, 1 pm, 1:00 PM – 3:00 PM (the first of the two); null when it is not one. */
	function clock( text ) {
		const found = /^(\d{1,2})(?:[:.](\d{2}))?(?::\d{2})?\s*(?:([ap])\.?\s?m\b\.?)?/i.exec( text );
		if ( ! found || found[ 2 ] > 59 ) {
			return null;
		}
		let half = ( found[ 3 ] || '' ).toLowerCase();
		const till = /^\s*(?:[-–—]|to|until|till)\s*(\d{1,2})(?:[:.]\d{2})?\s*([ap])\.?\s?m\b/i.exec( text.slice( found[ 0 ].length ) );
		if ( ! half && till ) { // 1:00 – 3:00 PM: both after noon; 11 – 2 pm: only the second
			half = till[ 2 ].toLowerCase() === 'p' && found[ 1 ] % 12 <= till[ 1 ] % 12 ? 'p' : 'a';
		}
		if ( ! half && ! /^\d{1,2}:\d{2}(?::\d{2})?(?=\s|$|[-–—])/.test( text ) ) {
			return null;
		}
		return ( half ? ( found[ 1 ] % 12 ) + ( half === 'p' ? 12 : 0 ) : Number( found[ 1 ] ) ) * 60 + Number( found[ 2 ] || 0 );
	}
	/** A date with its month in letters: 20 March 2027, Sat 20 Mar, March 20, 14–16 March, March 2027; null when it is not one. */
	function written( text ) {
		if ( text.length > 60 || ! /\p{L}{3}/u.test( text ) ) {
			return null;
		}
		const { months, others } = calendar();
		let hour = 0;
		const rest = plain( text ).replace( /(?<!\d)\d{1,2}(?::\d{2}(?::\d{2})?\s*(?:[ap]\.?m\.?)?|\s*[ap]\.?m\.?)(?!\p{L})/gu, ( m ) => {
			hour = hour || clock( m ) || 0;
			return ' ';
		} );
		let month = -1;
		let year = 0;
		let twice = false;
		const before = [];
		const after = [];
		for ( const w of rest.match( /\p{L}+|\d+/gu ) || [] ) {
			if ( /^\d/.test( w ) ) {
				if ( w.length === 4 ) {
					year = year || Number( w );
				} else if ( w.length > 2 ) {
					return null;
				} else {
					( month < 0 ? before : after ).push( Number( w ) );
				}
			} else if ( months.has( w ) ) {
				twice = month > -1;
				month = month < 0 ? months.get( w ) : month;
			} else if ( ! others.has( w ) ) {
				return null;
			}
		}
		if ( month < 0 ) {
			return null;
		}
		if ( ! year && before.length && after.length === 1 && ! twice ) {
			year = 2000 + after[ 0 ]; // 20 Mar 27
		}
		return Date.UTC( year || 2000, month, before[ 0 ] || after[ 0 ] || 1 ) + hour * 60000;
	}

	/** A number, a price, a measure, an hour or a date, as a number; null when it is words. */
	function amount( text, point = DECIMAL ) {
		const date = /^(\d{1,4})[\/.-](\d{1,2})[\/.-](\d{1,4})(?:(?:\s*,\s*|\s+|T)(\d.*)|\s*[-–—]\s*\d.*)?$/.exec( text );
		const hour = date && date[ 4 ] ? clock( date[ 4 ] ) : 0;
		if ( date && hour !== null ) {
			const [ a, b, c ] = date.slice( 1, 4 ).map( Number );
			const us = /^en-US/i.test( lang || '' ) && text.includes( '/' );
			return ( a > 31 ? Date.UTC( a, b - 1, c ) : Date.UTC( c < 100 ? 2000 + c : c, ( us ? a : b ) - 1, us ? b : a ) ) + hour * 60000;
		}
		const time = clock( text );
		if ( time !== null ) {
			return time;
		}
		const day = written( text );
		if ( day !== null ) {
			return day;
		}
		const found = /^[^\d\p{L}]*(?:\p{Lu}{1,3}\s?)?([-−]?\d[\d.,'   ]*)/u.exec( text );
		if ( ! found ) {
			return null;
		}
		let n = found[ 1 ].replace( /['   ]/g, ' ' ).replace( /\s(?=\d{3}(?!\d))/g, '' ).split( ' ' )[ 0 ].replace( '−', '-' ).replace( /[.,]+$/, '' );
		if ( /^[^\d]*[-−]\s*\D?\d/.test( text ) && n.charAt( 0 ) !== '-' ) {
			n = '-' + n;
		}
		const dot = n.lastIndexOf( '.' );
		const comma = n.lastIndexOf( ',' );
		if ( dot > -1 && comma > -1 ) {
			n = dot > comma ? n.replace( /,/g, '' ) : n.replace( /\./g, '' ).replace( ',', '.' );
		} else if ( dot > -1 || comma > -1 ) {
			const mark = dot > -1 ? '.' : ',';
			const threes = new RegExp( '^-?\\d{1,3}(\\' + mark + '\\d{3})+$' ).test( n );
			const many = n.split( mark ).length > 2;
			n = many || ( threes && mark !== point ) ? n.split( mark ).join( '' ) : n.replace( mark, '.' );
		}
		const v = parseFloat( n );
		return isNaN( v ) ? null : v;
	}

	/** What a filter menu has chosen: one value, or several when the menu allows more than one. */
	const picked = ( x ) => [ ...x.selectedOptions ].map( ( o ) => o.value ).filter( ( v ) => v !== '' );

	class Tables extends HTMLElement {
		connectedCallback() {
			const tab = this.querySelector( '.tsl-tab' );
			if ( ! tab ) {
				return;
			}
			if ( this.tab === tab ) { // moved to another place of the page (a slider, a popup): all of it is there already
				this.watch();
				return;
			}
			this.tab = tab;
			this.words = JSON.parse( tab.dataset.words || '{}' );
			this.box = tab.querySelector( '.tsl-tab__box' );
			this.wrap = tab.querySelector( '.tsl-tab__wrap' );
			this.table = tab.querySelector( 'table' );
			this.body = this.table.tBodies[ 0 ];
			this.rows = [ ...this.body.rows ].map( ( tr, i ) => ( { tr, i, cells: [ ...tr.cells ].map( said ) } ) );
			this.joined = [ ...this.body.querySelectorAll( '[rowspan]' ) ].map( ( cell ) => ( { cell, h: cell.rowSpan } ) );
			this.col = -1;
			this.way = 1;
			this.page = 0;
			this.per = Number( tab.dataset.per ) || 0;
			this.tools();
			this.groupTabs();
			this.fold();
			this.pictures();
			this.galleries();
			this.cutouts();
			this.next();
			this.columns();
			this.printer();
			// Rows put in again (by an add-on that brings them from the site): their buttons and pictures too.
			tab.addEventListener( 'tsl-rows', () => {
				this.fold();
				this.pictures();
				this.galleries();
				this.cutouts();
				this.next();
			} );
			this.box.addEventListener( 'scroll', () => this.shade(), { passive: true } );
			this.watch();
			if ( this.per || this.tabs ) {
				this.quiet = true; // the first drawing is not news to say
				this.draw();
				this.quiet = false;
			}
		}

		/** What the table follows while it is in the page: the colour behind it and the room it has. */
		watch() {
			this.unwatch();
			this.ground();
			// A page with a switch for light and dark: most mark it on <html> or <body>.
			this.mood = new MutationObserver( () => this.ground() );
			[ document.documentElement, document.body ].forEach( ( el ) => this.mood.observe( el, { attributes: true, attributeFilter: [ 'class', 'data-theme', 'data-scheme' ] } ) );
			this.reshape();
			// In the next frame: a table that turns into cards changes its size, which this observer would see again at once.
			this.eye = new ResizeObserver( () => {
				cancelAnimationFrame( this.frame );
				this.frame = requestAnimationFrame( () => {
					this.reshape();
					this.shade();
					this.dots();
				} );
			} );
			this.eye.observe( this.box );
			this.eye.observe( this.table );
		}
		unwatch() {
			cancelAnimationFrame( this.frame );
			this.eye && this.eye.disconnect();
			this.mood && this.mood.disconnect();
		}

		/**
		 * Groups as tabs: a button for each title between the rows, above the table; the rows of one group show at
		 * a time (rows before the first title, in none, show with every group). A search looks in every group.
		 */
		groupTabs() {
			const { tab } = this;
			// A table whose rows come a page at a time from the site (an add-on) has not got its groups here.
			if ( ! tab.hasAttribute( 'data-tabs' ) || tab.hasAttribute( 'data-big' ) ) {
				return;
			}
			let g = -1;
			const names = [];
			this.rows.forEach( ( r ) => {
				if ( r.tr.classList.contains( 'is-band' ) ) {
					names.push( r.tr.textContent.replace( /\s+/g, ' ' ).trim() );
					r.band = true;
					g++;
				}
				r.g = g;
			} );
			if ( names.length < 2 ) {
				return;
			}
			const id = tab.id || 'tsl-tab-' + Math.random().toString( 36 ).slice( 2, 8 );
			const bar = document.createElement( 'div' );
			bar.className = 'tsl-tab__tabs';
			bar.setAttribute( 'role', 'tablist' );
			bar.setAttribute( 'aria-label', this.words.tabs || '' );
			this.box.id = this.box.id || id + '-rows';
			this.box.setAttribute( 'role', 'tabpanel' );
			this.box.removeAttribute( 'aria-label' );
			this.caption = ( this.box.getAttribute( 'aria-labelledby' ) || '' ).trim(); // the table's name stays, after its group
			this.tabs = names.map( ( name, i ) => {
				const b = document.createElement( 'button' );
				b.type = 'button';
				b.id = id + '-tab-' + i;
				b.className = 'tsl-tab__tabbtn';
				b.setAttribute( 'role', 'tab' );
				b.setAttribute( 'aria-controls', this.box.id );
				b.textContent = name;
				b.addEventListener( 'click', () => this.showGroup( i ) );
				b.addEventListener( 'keydown', ( e ) => {
					const rtl = getComputedStyle( bar ).direction === 'rtl';
					const step = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1, Home: -Infinity, End: Infinity }[ e.key ];
					if ( step === undefined ) {
						return;
					}
					e.preventDefault();
					const to = Math.abs( step ) === Infinity ? ( step < 0 ? 0 : names.length - 1 ) : ( i + step + names.length ) % names.length;
					this.tabs[ to ].focus();
					this.showGroup( to );
				} );
				bar.append( b );
				return b;
			} );
			this.group = 0;
			tab.classList.add( 'is-tabbed' );
			this.wrap.before( bar );
			this.markTabs();
		}

		showGroup( i ) {
			if ( this.group === i && ! this.query ) {
				return;
			}
			this.group = i;
			this.page = 0;
			// A search looks in every group: choosing a group ends it.
			if ( this.query && this.search ) {
				this.search.value = '';
				this.query = '';
				this.terms = null;
			}
			this.draw();
		}

		/** The tab chosen; none while a search looks in every group. */
		markTabs() {
			( this.tabs || [] ).forEach( ( b, i ) => {
				const on = i === this.group && ! this.query;
				b.setAttribute( 'aria-selected', String( on ) );
				b.tabIndex = i === this.group ? 0 : -1;
			} );
			if ( this.tabs ) {
				this.box.setAttribute( 'aria-labelledby', ( this.tabs[ this.group ].id + ' ' + ( this.caption || '' ) ).trim() );
				// The widest the table has been: a group that needs more room keeps it for the others. Not the cards:
				// they take the whole place, which the table would then keep.
				const w = Math.ceil( this.tab.offsetWidth );
				if ( ! this.tab.classList.contains( 'is-narrow' ) && w > ( this.widest || 0 ) ) {
					this.widest = w;
					this.tab.style.minWidth = 'min(' + w + 'px, 100%)';
				}
			}
		}

		disconnectedCallback() {
			this.unwatch();
		}

		/** The colour of the page behind the table, for what stays while the rest goes past: not every theme declares it. */
		ground() {
			if ( this.tab.matches( '[data-scheme], [data-ground]' ) ) {
				return;
			}
			this.tab.style.removeProperty( '--tab-solid' );
			for ( let el = this; el; el = el.parentElement ) {
				const { backgroundColor, backgroundImage } = getComputedStyle( el );
				const plain = /^rgb\(/.test( backgroundColor );
				if ( backgroundImage.includes( 'url(' ) || ( ! plain && backgroundImage !== 'none' ) ) {
					return; // a picture or a shade: no single colour to take
				}
				if ( plain ) {
					this.tab.style.setProperty( '--tab-solid', backgroundColor );
					return;
				}
			}
		}

		say( text ) {
			if ( this.quiet ) {
				return;
			}
			this.status = this.status || this.tab.querySelector( '.tsl-tab__hidden[role="status"]' );
			if ( this.status ) {
				this.status.textContent = text;
			}
		}

		/** One menu to filter by, with a few choices: they are words in a row, all in sight, instead of a menu. */
		asWords() {
			const menu = this.filters[ 0 ];
			// Nor when an add-on turns that menu into something of its own (data-picks: its columns).
			if ( this.filters.length !== 1 || menu.multiple || menu.options.length > 8 || this.tab.hasAttribute( 'data-picks' ) ) {
				return;
			}
			const row = document.createElement( 'div' );
			row.className = 'tsl-tab__picks';
			row.setAttribute( 'role', 'group' );
			row.setAttribute( 'aria-label', menu.getAttribute( 'aria-label' ) || '' );
			const all = [ ...menu.options ].map( ( o, i ) => {
				const b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'tsl-tab__pick';
				b.textContent = i ? o.textContent : this.words.all || o.textContent;
				b.addEventListener( 'click', () => {
					menu.value = o.value;
					menu.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				} );
				row.append( b );
				return [ b, o ];
			} );
			this.marks = () => all.forEach( ( [ b, o ] ) => b.setAttribute( 'aria-pressed', String( menu.value === o.value ) ) );
			menu.addEventListener( 'change', this.marks );
			menu.parentElement.classList.add( 'is-words' );
			menu.hidden = true;
			menu.after( row );
			this.marks();
		}

		tools() {
			const { tab } = this;
			const heads = [ ...this.table.querySelectorAll( 'thead th' ) ];
			const bar = tab.querySelector( '.tsl-tab__tools' );
			const search = tab.querySelector( '.tsl-tab__search input' );
			this.heads = heads;
			this.filters = [ ...tab.querySelectorAll( '.tsl-tab__filter select' ) ];
			this.filters.forEach( ( x ) => x.addEventListener( 'change', () => {
				x.classList.toggle( 'is-on', picked( x ).length > 0 );
				this.page = 0;
				this.draw();
			} ) );
			this.search = search;
			this.asWords();
			tab.querySelector( '.tsl-tab__none button' ).addEventListener( 'click', () => {
				this.filters.forEach( ( x ) => {
					x.value = '';
					x.classList.remove( 'is-on' );
				} );
				this.marks && this.marks();
				if ( search ) {
					search.value = '';
				}
				this.query = '';
				this.terms = null;
				this.page = 0;
				// An add-on puts back its own choices too.
				this.keep = [];
				tab.dispatchEvent( new CustomEvent( 'tsl-cleared' ) );
				( tab.querySelector( '.tsl-tab__pick' ) || this.filters[ 0 ] || search ).focus();
				this.draw();
			} );
			if ( search ) {
				search.addEventListener( 'input', () => {
					this.query = plain( search.value.trim() );
					this.terms = this.query.split( /\s+/ ).filter( Boolean );
					this.page = 0;
					this.draw();
				} );
			}
			this.sorts = [];
			if ( tab.hasAttribute( 'data-sort' ) && heads.length ) {
				heads.forEach( ( th, c ) => {
					if ( ! th.textContent.trim() || th.querySelector( 'a' ) ) {
						return;
					}
					const b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tsl-tab__sort';
					b.append( ...[ ...th.childNodes ].filter( ( n ) => ! ( n.classList && n.classList.contains( 'tsl-tab__badge' ) ) ) );
					b.addEventListener( 'click', () => this.sort( c, this.col !== c ? 1 : -this.way ) );
					th.append( b );
					this.sorts.push( b );
				} );
				this.select = tab.querySelector( '.tsl-tab__order select' );
				if ( this.select ) {
					this.select.addEventListener( 'change', () => {
						const [ c, d ] = this.select.value.split( ',' ).map( Number );
						this.sort( this.select.value === '' ? -1 : c, d || 1 );
					} );
				}
			}
			if ( bar && ( search || this.select || this.filters.length ) ) {
				bar.hidden = false;
			}
			const pages = tab.querySelector( '.tsl-tab__pages' );
			if ( pages ) {
				this.pages = pages;
				const [ back, next ] = pages.querySelectorAll( 'button' );
				const go = ( by ) => {
					this.page += by;
					this.draw();
					// The start of the table is seen again, if it went above the screen.
					if ( this.getBoundingClientRect().top < 0 ) {
						this.scrollIntoView( { block: 'start', behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
					}
				};
				// Off, a button keeps the focus (aria-disabled, not disabled): after the last Next, the keyboard is still there.
				const off = ( b ) => b.getAttribute( 'aria-disabled' ) === 'true';
				back.addEventListener( 'click', () => off( back ) || go( -1 ) );
				next.addEventListener( 'click', () => off( next ) || go( 1 ) );
			}
		}

		/** A click on a picture of a cell shows it large; not one that is a link. */
		pictures() {
			if ( ! this.tab.hasAttribute( 'data-zoom' ) || typeof HTMLDialogElement !== 'function' ) {
				return;
			}
			// Only the pictures not done yet: this runs again when rows are put in again.
			const pics = [ ...this.table.querySelectorAll( 'img.tsl-tab__img:not(.is-zoom)' ) ].filter( ( img ) => ! img.closest( 'a, button' ) );
			let box = null;
			try {
				box = JSON.parse( this.tab.dataset.lightbox || 'null' );
			} catch ( e ) {
				box = null;
			}
			const show = ( img ) => {
				if ( ! box || ! box.js ) {
					enlarge( img, this.words );
					return;
				}
				// The photos of a gallery in a cell go together; the other pictures of the table, together.
				const gallery = img.closest( '.tsl-tab__gallery' );
				const all = gallery ? [ ...gallery.querySelectorAll( 'img.tsl-tab__img' ) ] : [ ...this.table.querySelectorAll( 'img.tsl-tab__img.is-zoom' ) ].filter( ( p ) => ! p.closest( '.tsl-tab__gallery' ) );
				img.style.cursor = 'progress';
				together( img, all, box ).catch( () => enlarge( img, this.words ) ).then( () => ( img.style.cursor = '' ) );
			};
			pics.forEach( ( img ) => {
				img.tabIndex = 0;
				img.setAttribute( 'role', 'button' );
				img.setAttribute( 'aria-label', ( this.words.large || '' ) + ( img.alt ? ': ' + img.alt : '' ) );
				img.classList.add( 'is-zoom' );
				img.addEventListener( 'click', ( e ) => {
					e.stopPropagation(); // in Fold the row does not open as well
					show( img );
				} );
				img.addEventListener( 'keydown', ( e ) => {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						e.stopPropagation();
						show( img );
					}
				} );
			} );
		}

		/**
		 * A gallery in a cell: the first photo and how many more. Where the photos slide (Cards with the picture above),
		 * two arrows and which one is in sight.
		 */
		galleries() {
			this.table.querySelectorAll( '.tsl-tab__gallery:not(.is-ready)' ).forEach( ( g ) => {
				g.classList.add( 'is-ready' );
				const strip = g.querySelector( '.tsl-tab__strip' );
				const count = g.querySelector( '.tsl-tab__count' );
				const n = Number( g.dataset.n ) || 0;
				if ( ! strip || ! count || n < 2 ) {
					return;
				}
				const at = () => Math.round( Math.abs( strip.scrollLeft ) / ( strip.clientWidth || 1 ) );
				const say = () => {
					const i = at();
					count.textContent = strip.scrollWidth > strip.clientWidth + 1 ? ( i + 1 ) + ' / ' + n : '+' + ( n - 1 );
					back.disabled = i <= 0;
					next.disabled = i >= n - 1;
				};
				const rtl = getComputedStyle( strip ).direction === 'rtl';
				const go = ( by ) => strip.scrollBy( { left: ( rtl ? -by : by ) * strip.clientWidth, behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
				const arrow = ( cls, label, d, by ) => {
					const b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tsl-tab__slide ' + cls;
					b.setAttribute( 'aria-label', label );
					b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '"/></svg>';
					b.addEventListener( 'click', ( e ) => {
						e.stopPropagation();
						go( by );
					} );
					return b;
				};
				const back = arrow( 'is-back', this.words.back || 'Previous photo', 'M15 5l-7 7 7 7', -1 );
				const next = arrow( 'is-next', this.words.next || 'Next photo', 'M9 5l7 7-7 7', 1 );
				g.append( back, next );
				let wait = 0;
				strip.addEventListener( 'scroll', () => {
					cancelAnimationFrame( wait );
					wait = requestAnimationFrame( say );
				}, { passive: true } );
				new ResizeObserver( say ).observe( strip );
			} );
		}

		/** Print: this table alone, every row of it, open. */
		printer() {
			const box = this.tab.querySelector( '.tsl-tab__print' );
			if ( ! box || typeof window.print !== 'function' ) {
				return;
			}
			box.hidden = false;
			const root = document.documentElement;
			const keep = [];
			const after = () => {
				window.removeEventListener( 'afterprint', after );
				if ( ! root.classList.contains( 'tsl-printing' ) ) {
					return;
				}
				root.classList.remove( 'tsl-printing' );
				this.tab.classList.remove( 'is-printing' );
				keep.splice( 0 ).forEach( ( el ) => el.classList.remove( 'tsl-keep' ) );
				this.table.querySelectorAll( 'tr.is-folding' ).forEach( ( tr ) => tr.classList.toggle( 'is-open', tr.querySelector( '.tsl-tab__more' ).getAttribute( 'aria-expanded' ) === 'true' ) );
				this.draw();
			};
			box.querySelector( 'button' ).addEventListener( 'click', () => {
				root.classList.add( 'tsl-printing' );
				this.tab.classList.add( 'is-printing' );
				for ( let el = this.tab.parentElement; el && el !== document.body; el = el.parentElement ) {
					el.classList.add( 'tsl-keep' );
					keep.push( el );
				}
				const shut = this.rows.filter( ( r ) => r.tr.hidden );
				this.aside( shut.length, () => shut.forEach( ( r ) => ( r.tr.hidden = false ) ) );
				this.table.querySelectorAll( 'tr.is-folding' ).forEach( ( tr ) => tr.classList.add( 'is-open' ) );
				window.addEventListener( 'afterprint', after );
				window.print();
				// Where afterprint never comes, the page is put back when it is used again.
				document.addEventListener( 'pointerdown', after, { once: true } );
			} );
		}

		/** Timeline: the first date still to come stands out, unless a row was made to stand out by hand. */
		next() {
			const rows = [ ...this.body.querySelectorAll( 'tr[data-day]' ) ];
			if ( ! rows.length || this.body.querySelector( '.is-featured' ) ) {
				return;
			}
			const now = new Date();
			const today = [ now.getFullYear(), String( now.getMonth() + 1 ).padStart( 2, '0' ), String( now.getDate() ).padStart( 2, '0' ) ].join( '-' );
			const next = rows.filter( ( tr ) => tr.dataset.day >= today ).sort( ( a, b ) => ( a.dataset.day < b.dataset.day ? -1 : a.dataset.day > b.dataset.day ? 1 : 0 ) )[ 0 ];
			rows.forEach( ( tr ) => tr.classList.toggle( 'is-next', tr === next ) );
		}

		/**
		 * Cards, the picture above: a product on white (or on nothing) is shown whole, on the colour of its card; a photo
		 * fills its place. Its corners say which one it is. A picture of another site cannot be read: it is a photo.
		 */
		cutouts() {
			const { computer, tablet, phone } = this.tab.dataset;
			if ( ! this.tab.hasAttribute( 'data-tiles' ) && ! [ computer, tablet, phone ].includes( 'list' ) ) {
				return;
			}
			this.body.querySelectorAll( 'td.is-photo .tsl-tab__img:only-of-type' ).forEach( ( img ) => {
				if ( img.looked || img.closest( '.tsl-tab__gallery' ) ) {
					return;
				}
				img.looked = true;
				const look = () => {
					try {
						const side = 24;
						const canvas = Object.assign( document.createElement( 'canvas' ), { width: side, height: side } );
						const ctx = canvas.getContext( '2d', { willReadFrequently: true } );
						ctx.drawImage( img, 0, 0, side, side );
						const at = ctx.getImageData( 0, 0, side, side ).data;
						const last = side - 1;
						const bare = [ [ 0, 0 ], [ last, 0 ], [ 0, last ], [ last, last ] ].every( ( [ x, y ] ) => {
							const i = ( y * side + x ) * 4;
							return at[ i + 3 ] < 20 || Math.min( at[ i ], at[ i + 1 ], at[ i + 2 ] ) > 243;
						} );
						img.closest( 'td' ).classList.toggle( 'is-cut', bare );
					} catch ( e ) {} // read from another site: not allowed
				};
				img.complete && img.naturalWidth ? look() : img.addEventListener( 'load', look, { once: true } );
			} );
		}

		/** A search that finds nothing: the words of the table nearest to those written, if with them something is found. */
		nearest() {
			if ( ! this.terms || ! this.terms.length ) {
				return '';
			}
			const text = ( r ) => r.plain ??= plain( r.cells.join( ' ' ) );
			if ( ! this.vocabulary ) {
				const all = new Map();
				this.rows.forEach( ( r ) => text( r ).split( /[^\p{L}\p{N}]+/u ).forEach( ( w ) => w.length > 2 && all.set( w, ( all.get( w ) || 0 ) + 1 ) ) );
				this.vocabulary = [ ...all ];
			}
			let changed = false;
			const better = this.terms.map( ( term ) => {
				if ( term.length < 3 || this.rows.some( ( r ) => text( r ).includes( term ) ) ) {
					return term;
				}
				const most = term.length > 5 ? 2 : 1;
				let best = null;
				let far = most + 1;
				let many = 0;
				this.vocabulary.forEach( ( [ w, n ] ) => {
					// The whole word, or its start: "capucc" is near "cappuccino".
					const d = Math.min( apart( term, w, most ), w.length > term.length ? apart( term, w.slice( 0, term.length ), most ) : most + 1 );
					if ( d <= most && ( d < far || ( d === far && n > many ) ) ) {
						best = w;
						far = d;
						many = n;
					}
				} );
				if ( best ) {
					changed = true;
					return best;
				}
				return term;
			} );
			const finds = changed && this.rows.some( ( r ) => better.every( ( t ) => text( r ).includes( t ) ) );
			return finds ? better.join( ' ' ) : '';
		}

		/** In the Fold layout a row opens: its button, or a touch anywhere on it. */
		fold() {
			const { table } = this;
			// Only the rows not done yet: this runs again when rows are put in again. Totals have nothing to open.
			[ ...table.querySelectorAll( 'tbody tr:not(.is-folding, .is-sum)' ) ].forEach( ( tr ) => {
				if ( ! tr.querySelector( '.is-fold:not(.is-empty)' ) ) {
					return;
				}
				const cells = [ ...tr.cells ].filter( ( c ) => ! c.classList.contains( 'is-fold' ) && ! c.classList.contains( 'is-gone' ) );
				// In a cell after the name, never in it: in the name, a screen reader would read the name twice in every cell.
				const seen = cells.filter( ( c ) => ! /\bno-/.test( c.className ) );
				const place = [ ...seen ].reverse().find( ( c ) => c.tagName === 'TD' ) || seen[ 0 ] || cells[ 0 ];
				const name = tr.querySelector( 'th' ) || place;
				const b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'tsl-tab__more';
				b.setAttribute( 'aria-expanded', 'false' );
				// The name alone: not its second line, which the open row reads anyway.
				const bare = name.cloneNode( true );
				bare.querySelectorAll( '.tsl-tab__sub, .tsl-tab__hidden' ).forEach( ( x ) => x.remove() );
				const said = bare.textContent.replace( /\s+/g, ' ' ).trim();
				b.setAttribute( 'aria-label', ( this.words.more || '' ) + ( said ? ': ' + said : '' ) );
				place.append( b );
				tr.classList.add( 'is-folding' );
			} );
			if ( this.folds ) {
				return;
			}
			this.folds = true;
			table.addEventListener( 'click', ( e ) => {
				const tr = e.target.closest( 'tr.is-folding' );
				const b = tr && tr.querySelector( '.tsl-tab__more' );
				if ( ! b || ! b.offsetParent || ( e.target !== b && ( e.target.closest( 'a, button' ) || ! window.getSelection().isCollapsed ) ) ) {
					return;
				}
				this.open( tr, b, b.getAttribute( 'aria-expanded' ) !== 'true' );
			} );
		}

		/** In the Flip layout a click on a column puts it in the main colour, to read it from the top down; again, as before. */
		columns() {
			const { computer, tablet, phone } = this.tab.dataset;
			if ( ! [ computer, tablet, phone ].includes( 'flip' ) ) {
				return;
			}
			this.table.addEventListener( 'click', ( e ) => {
				const tr = e.target.closest( 'tbody tr:not(.is-band)' );
				if ( ! tr || getComputedStyle( this.table ).gridAutoFlow !== 'column' || e.target.closest( 'a, button, img' ) || ! window.getSelection().isCollapsed ) {
					return;
				}
				const on = ! tr.classList.contains( 'is-chosen' );
				this.table.querySelectorAll( '.is-chosen' ).forEach( ( x ) => x.classList.remove( 'is-chosen' ) );
				tr.classList.toggle( 'is-chosen', on );
			} );
		}

		open( tr, button, on ) {
			const from = tr.getBoundingClientRect().height;
			button.setAttribute( 'aria-expanded', String( on ) );
			if ( tr.moving ) {
				tr.moving.cancel();
			}
			tr.classList.toggle( 'is-open', on );
			if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				return;
			}
			const to = tr.getBoundingClientRect().height;
			tr.classList.add( 'is-open' ); // what closes is seen until it has closed
			const move = tr.animate( [ { height: from + 'px', overflow: 'hidden' }, { height: to + 'px', overflow: 'hidden' } ], { duration: 340, easing: 'cubic-bezier(0.2, 0, 0, 1)' } );
			tr.moving = move;
			setTimeout( () => tr.moving === move && move.finish(), 480 ); // a page that is not drawn does not move
			move.onfinish = () => {
				tr.moving = null;
				tr.classList.toggle( 'is-open', on );
			};
		}

		sort( c, dir ) {
			this.col = c;
			this.way = dir;
			this.page = 0;
			this.heads.forEach( ( th, i ) => ( i === c ? th.setAttribute( 'aria-sort', dir > 0 ? 'ascending' : 'descending' ) : th.removeAttribute( 'aria-sort' ) ) );
			if ( this.select ) {
				this.select.value = c < 0 ? '' : c + ',' + dir;
			}
			const list = [ ...this.rows ];
			if ( c < 0 ) {
				list.sort( ( a, b ) => a.i - b.i );
			} else {
				const free = [ 'free', plain( this.words.free || '' ) ];
				const numbers = list.map( ( r ) => amount( r.cells[ c ] || '' ) );
				const full = list.filter( ( r ) => r.cells[ c ] ).length;
				// Numbers, if nearly all of them are: "Free" among the prices does not change the column.
				const isNumber = full > 0 && numbers.filter( ( n ) => n !== null ).length / full >= 0.6;
				const by = new Map( list.map( ( r, i ) => [ r, isNumber ? numbers[ i ] ?? ( r.cells[ c ] && free.includes( plain( r.cells[ c ] ) ) ? 0 : null ) : r.cells[ c ] || null ] ) ); // "Free" is the lowest price
				list.sort( ( a, b ) => {
					const x = by.get( a );
					const y = by.get( b );
					if ( x === null || y === null ) {
						return x === y ? a.i - b.i : x === null ? 1 : -1; // what is not there goes last, both ways
					}
					return dir * ( isNumber ? x - y : collator.compare( x, y ) ) || a.i - b.i;
				} );
			}
			const at = this.spots();
			this.rows = list;
			this.aside( list.length, () => this.body.append( ...list.map( ( r ) => r.tr ) ) );
			this.draw( at );
		}

		/**
		 * Many rows changed at once: with the body out of the page while it is done. Safari works a table out again
		 * at every row otherwise, and a few hundred rows stop the page for seconds. Not when a cell has something that
		 * would start again on its way back (a video, a map), nor for a few rows.
		 */
		aside( many, change ) {
			const { body } = this;
			if ( many < 40 || ! body.parentNode || body.querySelector( 'iframe, object, embed, video, audio' ) ) {
				change();
				return;
			}
			const after = body.nextSibling;
			const place = body.parentNode;
			const had = body.contains( document.activeElement ) ? document.activeElement : null;
			body.remove();
			change();
			place.insertBefore( body, after );
			had && had.focus( { preventScroll: true } );
		}

		/** Where the rows in sight are now, so that they slide to where they go (glide). Nothing when motion is not wanted. */
		spots() {
			if ( still() ) {
				return null;
			}
			const at = new Map();
			for ( const r of this.rows ) {
				if ( ! r.tr.hidden && at.size < 120 ) {
					at.set( r.tr, r.tr.getBoundingClientRect() );
				}
			}
			return at;
		}

		/** The rows that were in sight slide from where they were to their new place, instead of jumping. */
		glide( at ) {
			( at || new Map() ).forEach( ( was, tr ) => {
				if ( tr.hidden ) {
					return;
				}
				// A slide still going (typing fast in the search) stops first: its row is measured where it truly is,
				// and the new slide starts from where the eye saw it (was), so nothing jumps.
				if ( tr.glider ) {
					tr.glider.cancel();
					tr.glider = null;
				}
				const now = tr.getBoundingClientRect();
				const x = was.left - now.left;
				const y = was.top - now.top;
				if ( Math.abs( x ) > 1 || Math.abs( y ) > 1 ) {
					tr.glider = tr.animate( { transform: [ `translate(${ x }px, ${ y }px)`, 'none' ] }, { duration: 340, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' } );
					tr.glider.onfinish = () => ( tr.glider = null );
				}
			} );
		}

		/** The menus where something is chosen. */
		chosen() {
			return this.filters.filter( ( x ) => picked( x ).length > 0 );
		}

		/** When the rows change place, or some are hidden, cells joined down the rows are told apart, and the titles between the rows go. */
		loosen() {
			const on = !! this.query || this.col > -1 || this.per > 0 || this.chosen().length > 0 || ( this.keep || [] ).length > 0;
			if ( this.joined.length && on !== this.tab.classList.contains( 'is-loose' ) ) {
				this.tab.classList.toggle( 'is-loose', on );
				this.joined.forEach( ( x ) => ( x.cell.rowSpan = on ? 1 : x.h ) );
			}
		}

		draw( at = this.spots() ) {
			this.loosen();
			const chosen = this.chosen();
			const apart = !! this.query || this.col > -1 || chosen.length > 0 || ( this.keep || [] ).length > 0;
			let list = apart ? this.rows.filter( ( r ) => ! r.tr.matches( '.is-band, .is-sum' ) ) : this.rows;
			// Groups as tabs: the rows of the group chosen, without its title (the tab says it).
			if ( this.tabs && ! this.query ) {
				list = list.filter( ( r ) => ! r.band && ( r.g === this.group || r.g < 0 ) );
			}
			const text = ( r ) => r.plain ??= plain( r.cells.join( ' ' ) );
			// A row an add-on takes away for today (class tsl-gone) is not found, so pages count only what shows.
			const found = list.filter( ( r ) => ! r.tr.classList.contains( 'tsl-gone' ) && ( ! this.terms || this.terms.every( ( t ) => text( r ).includes( t ) ) )
				// A menu with more than one choice (an add-on can make it so): any of them.
				&& chosen.every( ( x ) => {
					const has = ( r.tr.getAttribute( 'data-f' + x.dataset.col ) || '' ).split( ' ' );
					return picked( x ).some( ( v ) => has.includes( v ) );
				} )
				// The rules of an add-on (this.keep: functions of a row), all of them.
				&& ( this.keep || [] ).every( ( keep ) => keep( r.tr ) ) );
			const pages = this.per ? Math.max( 1, Math.ceil( found.length / this.per ) ) : 1;
			this.page = Math.max( 0, Math.min( this.page, pages - 1 ) );
			const from = this.per ? this.page * this.per : 0;
			const shown = new Set( this.per ? found.slice( from, from + this.per ) : found );
			let n = 0;
			const calm = still();
			// First what changes, then all of it together.
			const turns = [];
			const comes = [];
			this.rows.forEach( ( r ) => {
				const on = shown.has( r );
				const odd = on && n++ % 2 === 1;
				if ( on === r.tr.hidden || ( on && odd !== r.tr.classList.contains( 'is-odd' ) ) ) {
					turns.push( [ r.tr, on, odd ] );
				}
				if ( on && r.tr.hidden && ! calm && n < 80 ) {
					comes.push( r.tr );
				}
			} );
			this.aside( turns.length, () => turns.forEach( ( [ tr, on, odd ] ) => {
				if ( tr.hidden === on ) {
					tr.hidden = ! on;
				}
				on && tr.classList.toggle( 'is-odd', odd );
			} ) );
			comes.forEach( ( tr ) => tr.animate( { opacity: [ 0, 1 ] }, { duration: 260, easing: 'ease-out' } ) );
			// Other rows may need another width: table or cards is decided again before they slide to their place.
			this.reshape();
			this.glide( at );
			this.markTabs();
			const fill = ( text, ...v ) => ( text || '' ).replace( /%(\d)\$d|%d/g, ( m, i ) => v[ i ? i - 1 : 0 ] );
			if ( this.pages ) {
				this.pages.hidden = pages < 2;
				const [ back, next ] = this.pages.querySelectorAll( 'button' );
				back.disabled = false;
				next.disabled = false;
				back.setAttribute( 'aria-disabled', String( ! this.page ) );
				next.setAttribute( 'aria-disabled', String( this.page >= pages - 1 ) );
				this.pages.firstElementChild.textContent = fill( this.words.range, from + 1, Math.min( from + this.per, found.length ), found.length );
			}
			const none = this.tab.querySelector( '.tsl-tab__none' );
			none.hidden = found.length > 0;
			const near = found.length ? '' : this.nearest();
			let maybe = none.querySelector( '.tsl-tab__maybe' );
			if ( near && ! maybe ) {
				maybe = document.createElement( 'button' );
				maybe.type = 'button';
				maybe.className = 'tsl-tab__maybe';
				maybe.addEventListener( 'click', () => {
					this.search.value = maybe.dataset.q;
					this.search.dispatchEvent( new Event( 'input' ) );
					this.search.focus();
				} );
				none.insertBefore( maybe, none.lastElementChild );
			}
			if ( maybe ) {
				maybe.hidden = ! near;
				maybe.dataset.q = near;
				maybe.textContent = ( this.words.maybe || '%s' ).replace( '%s', '“' + near + '”' );
			}
			// Another page is said by the rows it has; a search or a filter, by how many it found.
			const turned = this.pages && pages > 1 && this.said !== undefined && this.said !== this.page;
			this.said = this.page;
			if ( turned ) {
				this.say( this.pages.firstElementChild.textContent );
			} else if ( this.query !== undefined || this.filters.length ) {
				this.say( found.length ? fill( this.words.found, found.length ) : none.firstElementChild.textContent + ( near ? ' ' + maybe.textContent : '' ) );
			}
			this.shade();
			setTimeout( () => this.shade(), 450 ); // again once rows that slide have their place
		}

		/**
		 * Table, wider than its place on this screen, is seen as cards there (Layouts: 'narrow'); as a table again as
		 * soon as it fits. Measured anew each time, always as a table: the cards go for a moment (nothing is drawn in
		 * between), so the answer does not depend on what is seen now, and a search or a tab that makes the rows narrower
		 * brings the table back. Only the table counts, not what sticks out of its box: a row still sliding into its new
		 * place (search, order) goes past the edge for a moment, and that is not a table too wide.
		 */
		reshape() {
			const { tab, box, table } = this;
			const screen = matchMedia( '(max-width:600px)' ).matches ? 'phone' : matchMedia( '(max-width:1024px)' ).matches ? 'tablet' : 'computer';
			const can = ( tab.dataset.narrow || '' ).split( ' ' ).includes( tab.getAttribute( 'data-' + screen ) );
			tab.classList.remove( 'is-narrow' );
			if ( can && table.offsetWidth - box.clientWidth > 2 ) {
				tab.classList.add( 'is-narrow' );
			}
		}

		/** Cards, List and Timeline put a dot between the short words of a row: the one left at the end of a line is not shown. */
		dots() {
			const dotted = ( c ) => getComputedStyle( c, '::after' ).content.includes( '·' );
			if ( ! [ ...this.table.querySelectorAll( 'tbody tr:not([hidden])' ) ].slice( 0, 5 ).some( ( row ) => [ ...row.cells ].some( dotted ) ) ) {
				return; // a layout without dots
			}
			[ ...this.table.tBodies ].forEach( ( body ) => [ ...body.rows ].forEach( ( row ) => {
				const seen = [ ...row.cells ].filter( ( c ) => c.offsetParent && ! c.matches( '.is-name, .is-top, .is-photo, .is-when, .is-lead, th' ) );
				const ends = seen.map( ( c, i ) => !! seen[ i + 1 ] && seen[ i + 1 ].offsetTop >= c.offsetTop + c.offsetHeight );
				seen.forEach( ( c, i ) => c.classList.toggle( 'is-line-end', ends[ i ] ) );
			} ) );
		}

		shade() {
			const { box, wrap } = this;
			const over = box.scrollWidth - box.clientWidth;
			const at = Math.abs( box.scrollLeft );
			const rtl = getComputedStyle( box ).direction === 'rtl';
			// A shade on each side where there is more: at the end before it is seen, at the start once it has gone past.
			wrap.classList.toggle( rtl ? 'more-left' : 'more-right', over > 1 && at < over - 1 );
			wrap.classList.toggle( rtl ? 'more-right' : 'more-left', over > 1 && at > 1 );
			// Layouts with no headings in sight (Cards, List…): their order buttons are out of the way of the keyboard too;
			// the menu "Order by" does it there.
			const head = this.table.tHead;
			const away = !! head && getComputedStyle( head ).clipPath !== 'none';
			( this.sorts || [] ).forEach( ( b ) => ( b.tabIndex = away ? -1 : 0 ) );
			box.classList.toggle( 'is-fit', over <= 1 && this.table.offsetWidth <= box.clientWidth + 1 );
			over > 1 ? box.setAttribute( 'tabindex', '0' ) : box.removeAttribute( 'tabindex' );
		}
	}
	Tables.amount = amount; // the panel puts the rows in order with the same eyes
	window.customElements.define( 'tsl-tables', Tables );
} )();

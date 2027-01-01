/**
 * The panel of taselo.tables: a spreadsheet to write in, a real preview, few and clear choices.
 *
 * - Every change is saved by itself as a draft, and can be undone (Ctrl/Cmd + Z).
 * - The preview is the table rendered by the site, at the real width of a computer, tablet or phone.
 * - The options come from the product (Plugin.php: all_options), declared once for block and panel.
 *
 * Its common parts are the panel every Taselo plugin shares (shared/js/tsl-panel.js, shared/css/tsl-panel.css). No build step.
 */
( function () {
	'use strict';

	const D = window.taseloEditor;
	const root = document.querySelector( '[data-tsl-editor]' );
	if ( ! D || ! root ) {
		return;
	}
	// The panel every Taselo plugin shares (shared/js/tsl-panel.js): helpers, messages, windows, menus, the frame.
	const P = window.TaseloPanel( { D, root, key: 'taseloTables', watch: ( fn ) => watchers.push( fn ) } );
	const { pick, api, t, speak, clone, plain, h, icon, btn, iconBtn, store, toasts, toast, fail, ask, askSettings, askText, closeActions, menuToggle, finder, wideBtn, backBtn, drawExpanded, height, railBtn, showRail, fold } = P;
	/** "1 row, 3 columns": one and more than one, as each language says them. */
	const counted = ( rows, cols ) => t( rows === 1 ? '1 row' : '%d rows', rows ) + ', ' + t( cols === 1 ? '1 column' : '%d columns', cols );
	let uid = 0;

	const params = new URLSearchParams( location.search );
	const addressOf = ( id ) => location.pathname + '?page=taselo-tables' + ( id ? '&collection=' + encodeURIComponent( id ) : '' );

	/* What a new table can start from ------------------------------------------------- */
	const SAMPLES = [
		{ name: t( 'Price list' ), cols: [ '', '', 'end', 'end', '' ], rows: [ [ t( 'Service' ), t( 'Time' ), t( 'Price' ), t( 'With colour' ), t( 'Notes' ) ], [ t( 'Cut and blow-dry' ), '45 min', '£38', '£72', t( 'Long hair from £44' ) ], [ t( 'Children’s cut' ), '30 min', '£18', '', t( 'Under 12' ) ], [ t( 'Colour, roots' ), '75 min', '£52', '', t( 'Patch test 48 hours before' ) ], [ t( 'Highlights, full head' ), '120 min', '£96', '', t( 'Toner included' ) ], [ t( 'Beard trim' ), '15 min', '£12', '', '' ] ] },
		{ name: t( 'Pricing plans' ), data: { layout: 'pricing', per_screen: false }, cols: [ '', '', { star: true, badge: t( 'Best value' ) }, '' ], rows: [ [ '', t( 'One class' ), t( 'Ten classes' ), t( 'Every month' ) ], [ t( 'Price' ), '£12', '£95', '£59' ], [ t( 'Classes' ), '1', '10', t( 'No limit' ) ], [ t( 'Valid' ), t( '1 day' ), t( '3 months' ), t( '1 month' ) ], [ t( 'Yoga mat' ), '✗', '✓', '✓' ], [ t( 'Guest pass' ), '✗', '✗', '✓' ], [ '', '[[' + t( 'Book a class' ) + '](#)]', '[[' + t( 'Buy ten' ) + '](#)]', '[[' + t( 'Join' ) + '](#)]' ] ] },
		{ name: t( 'Size chart' ), cols: [ '', '', '', 'end', 'end' ], rows: [ [ t( 'UK size' ), t( 'US size' ), t( 'EU size' ), t( 'Inside diameter' ), t( 'Inside circumference' ) ], [ 'J', '5', '49', '15.7 mm', '49.3 mm' ], [ 'L', '6', '51.5', '16.5 mm', '51.9 mm' ], [ 'N', '7', '54', '17.3 mm', '54.4 mm' ], [ 'P', '8', '56.5', '18.2 mm', '57.0 mm' ], [ 'R', '9', '59', '19.0 mm', '59.5 mm' ] ] },
		{ name: t( 'Opening hours' ), cols: [], rows: [ [ t( 'Day' ), t( 'Morning' ), t( 'Afternoon' ) ], [ t( 'Monday' ), t( 'Closed' ), t( 'Closed' ) ], [ t( 'Tuesday' ), '9:00–12:30', '14:00–18:00' ], [ t( 'Wednesday' ), '9:00–12:30', '14:00–18:00' ], [ t( 'Thursday' ), '9:00–12:30', '14:00–20:00' ], [ t( 'Friday' ), '9:00–12:30', '14:00–20:00' ], [ t( 'Saturday' ), '10:00–16:00', '' ] ] },
		{ name: t( 'Timetable' ), data: { tabs: true }, cols: [ { group: true }, '', '', '', '' ], rows: [ [ t( 'Day' ), t( 'Class' ), t( 'Time' ), t( 'Teacher' ), t( 'Room' ) ], [ t( 'Monday' ), t( 'Morning yoga' ), '7:30–8:30', 'Anna', t( 'Studio %s', '1' ) ], [ t( 'Monday' ), t( 'Pilates' ), '12:30–13:15', 'Marco', t( 'Studio %s', '2' ) ], [ t( 'Monday' ), t( 'Strength training' ), '18:30–19:30', 'Leo', t( 'Studio %s', '2' ) ], [ t( 'Wednesday' ), t( 'Stretching' ), '9:00–9:45', 'Anna', t( 'Studio %s', '1' ) ], [ t( 'Wednesday' ), t( 'Pilates' ), '18:00–19:00', 'Marco', t( 'Studio %s', '1' ) ], [ t( 'Wednesday' ), t( 'Evening yoga' ), '19:15–20:30', 'Anna', t( 'Studio %s', '1' ) ], [ t( 'Friday' ), t( 'Morning yoga' ), '7:30–8:30', 'Anna', t( 'Studio %s', '1' ) ], [ t( 'Friday' ), t( 'Strength training' ), '12:30–13:30', 'Leo', t( 'Studio %s', '2' ) ], [ t( 'Friday' ), t( 'Pilates' ), '18:00–19:00', 'Marco', t( 'Studio %s', '2' ) ] ] },
		{ name: t( 'Events' ), cols: [ '', '', '', 'end' ], rows: [ [ t( 'Date' ), t( 'Event' ), t( 'Details' ), t( 'Price' ) ], [ t( '6 March 2027' ), t( 'Spring colour workshop' ), t( 'Two hours, every product included' ), '£25' ], [ t( '20 March 2027' ), t( 'Bridal hair open day' ), t( 'Try a style with our team' ), t( 'Free' ) ], [ t( '3 April 2027' ), t( 'Children’s haircut morning' ), t( 'Each child takes home a small certificate' ), '£12' ], [ t( '1 May 2027' ), t( 'Our tenth birthday' ), t( 'Cake, music and 10% off all day' ), t( 'Free' ) ] ] },
		{ name: t( 'Product details' ), cols: [ '', '', '', '', 'end' ], rows: [ [ t( 'Model' ), t( 'Material' ), t( 'Lens width' ), t( 'Weight' ), t( 'Price' ) ], [ 'Aria', t( 'Acetate' ), '50 mm', '24 g', '£145' ], [ 'Brera', t( 'Titanium' ), '52 mm', '14 g', '£210' ], [ 'Como', t( 'Steel' ), '49 mm', '19 g', '£165' ], [ 'Duomo', t( 'Acetate' ), '54 mm', '27 g', '£155' ] ] },
	];
	const colsOf = ( sample ) => sample.rows[ 0 ].map( ( x, i ) => Object.assign( { align: '', width: 0 }, typeof sample.cols[ i ] === 'object' ? sample.cols[ i ] : { align: sample.cols[ i ] || '' } ) );
	const EMPTY = () => ( { rows: Array.from( { length: 4 }, () => [ '', '', '' ] ), cols: [ 0, 1, 2 ].map( () => ( { align: '', width: 0 } ) ) } );

	const PICTURES = /!\[([^[\]]*)\]\(([^)\s]+)\)/g;
	/** A picture of a cell, small; its words if it cannot be seen. */
	const pictureOf = ( m ) => h( 'img', { src: thumbOf( m[ 2 ] ), alt: '', loading: 'lazy', draggable: 'false', onerror: ( e ) => e.target.replaceWith( m[ 1 ] || m[ 2 ].split( '/' ).pop() ) } );
	/** What a picture shows small: its address, or for a gallery of another plugin (gallery:id) the cover its Insert gives. */
	function thumbOf( src ) {
		if ( ! /^[a-z]+:(?!\/\/)/.test( src ) ) {
			return src;
		}
		for ( const x of D.inserts || [] ) {
			for ( const o of x.choices || [] ) {
				if ( o.thumb && String( o.text ).endsWith( '(' + src + ')' ) ) {
					return o.thumb;
				}
			}
		}
		return src;
	}
	/** A table drawn small, from its first cells. */
	const peekOf = ( rows ) => h( 'span', { class: 'tsl-t-peek', 'aria-hidden': 'true', style: '--n:' + Math.max( 1, ( rows[ 0 ] || [] ).length ) }, rows.flatMap( ( row, r ) => row.map( ( cell ) => h( 'span', { class: r ? '' : 'is-head', text: cell } ) ) ) );

	/* Spreadsheet files ---------------------------------------------------------------- */
	/** Rows of cells from text with a mark between cells; a cell in quotes may have anything in it. */
	function readCells( text, mark ) {
		const rows = [ [] ];
		let cell = '';
		let quoted = false;
		const s = text.replace( /^﻿/, '' ).replace( /\r\n?/g, '\n' );
		for ( let i = 0; i < s.length; i++ ) {
			const ch = s[ i ];
			if ( quoted ) {
				if ( ch !== '"' ) {
					cell += ch;
				} else if ( s[ i + 1 ] === '"' ) {
					cell += '"';
					i++;
				} else {
					quoted = false;
				}
			} else if ( ch === '"' && cell === '' ) {
				// Copied cells: a quote that opens one must close it, before a mark or the end of the row.
				quoted = new RegExp( '^"(?:[^"]|"")*"(?:' + ( mark === '\t' ? '\\t' : mark ) + '|\\n|$)' ).test( s.slice( i ) );
				cell = quoted ? '' : ch;
			} else if ( ch === mark ) {
				rows[ rows.length - 1 ].push( cell );
				cell = '';
			} else if ( ch === '\n' ) {
				rows[ rows.length - 1 ].push( cell );
				cell = '';
				rows.push( [] );
			} else {
				cell += ch;
			}
		}
		rows[ rows.length - 1 ].push( cell );
		while ( rows.length > 1 && rows[ rows.length - 1 ].every( ( x ) => x === '' ) ) {
			rows.pop();
		}
		const wide = Math.max( ...rows.map( ( r ) => r.length ) );
		return rows.map( ( r ) => r.concat( Array( wide - r.length ).fill( '' ) ) );
	}
	async function readFile( file ) {
		const bytes = await file.arrayBuffer();
		const [ one, two ] = new Uint8Array( bytes );
		let text;
		if ( ( one === 0xFF && two === 0xFE ) || ( one === 0xFE && two === 0xFF ) ) {
			text = new TextDecoder( one === 0xFF ? 'utf-16le' : 'utf-16be' ).decode( bytes ); // "Unicode text" of Excel
		} else {
			try {
				text = new TextDecoder( 'utf-8', { fatal: true } ).decode( bytes );
			} catch ( e ) {
				text = new TextDecoder( 'windows-1252' ).decode( bytes ); // what Excel writes on Windows
			}
		}
		return readCells( text, markOf( text ) );
	}
	/** The mark between the cells: the one that is as many times in each row; otherwise, the one there is most of. */
	function markOf( text ) {
		const part = text.slice( 0, 20000 );
		const lines = part.replace( /"[^"]*"/g, '' ).split( /\r\n?|\n/ );
		if ( part.length < text.length && lines.length > 1 ) {
			lines.pop(); // cut in the middle
		}
		const full = lines.filter( ( x ) => x.trim() ).slice( 0, 12 );
		const marks = [ ';', '\t', ',' ].map( ( m ) => {
			const many = full.map( ( x ) => x.split( m ).length - 1 );
			return { m, same: many[ 0 ] > 0 && many.every( ( n ) => n === many[ 0 ] ), many: many.reduce( ( a, b ) => a + b, 0 ) };
		} );
		return marks.sort( ( a, b ) => b.same - a.same || b.many - a.many )[ 0 ].m;
	}
	/** The reader of Excel files: loaded the first time it is needed. */
	let reader = null;
	const loadReader = () => ( reader = reader || new Promise( ( yes, no ) => {
		document.head.append( h( 'script', { src: D.xlsx, onload: yes, onerror: () => {
			reader = null;
			no( new Error( 'not loaded' ) );
		} } ) );
	} ) );
	/** An Excel file: its sheet, or the one that is chosen. */
	async function readExcel( file, done ) {
		await loadReader();
		const book = await window.taseloXlsx( file );
		const name = file.name.replace( /\.\w+$/, '' );
		const take = async ( i, alone ) => {
			const got = await book.read( i );
			if ( ! got.rows.length ) {
				toast( t( 'There is nothing in this sheet.' ) );
				return;
			}
			done( { rows: got.rows, spans: got.spans, cut: got.cut }, alone ? name : book.sheets[ i ] );
		};
		if ( book.sheets.length < 2 ) {
			await take( 0, true );
			return;
		}
		const which = h( 'select', { class: 'tsl-s-input', 'aria-label': t( 'Sheet' ) }, book.sheets.map( ( x, i ) => h( 'option', { value: i, text: x } ) ) );
		ask( t( 'Which sheet?' ), which, () => take( Number( which.value ) ).catch( () => toast( t( 'This file could not be read.' ) ) ), t( 'Open' ) );
		which.focus();
	}
	/** A file of cells, Excel or CSV: done( { rows, spans }, its name ). */
	function pickFile( done ) {
		const input = h( 'input', { type: 'file', accept: '.xlsx,.xlsm,.csv,.tsv,.txt,text/csv', hidden: true, onchange: () => {
			const file = input.files[ 0 ];
			input.remove();
			if ( file ) {
				readAny( file, done );
			}
		} } );
		root.append( input );
		input.click();
	}
	async function readAny( file, done ) {
		try {
			if ( /\.(xls|xlsb|ods|numbers)$/i.test( file.name ) ) {
				toast( t( 'This kind of file cannot be read. Save it as .xlsx or .csv, then open that.' ) );
			} else if ( /\.xls[xm]$/i.test( file.name ) ) {
				await readExcel( file, done );
			} else {
				const rows = await readFile( file );
				if ( rows.length && rows[ 0 ].length ) {
					done( { rows }, file.name.replace( /\.\w+$/, '' ) );
				} else {
					toast( t( 'The file is empty.' ) );
				}
			}
		} catch ( e ) {
			toast( t( 'This file could not be read.' ) );
		}
	}
	/** A file of cells at an address, read once by the site: Google Sheets, Dropbox, OneDrive, a .csv or .xlsx. */
	function pickLink( done ) {
		const input = h( 'input', { type: 'url', id: 'tsl-link-address', class: 'tsl-s-input', placeholder: 'https://docs.google.com/spreadsheets/d/…', autocomplete: 'off' } );
		let file = null;
		const box = ask( t( 'From a link' ), [
			h( 'label', { class: 'tsl-s-label', for: 'tsl-link-address', text: t( 'Address of the sheet or file' ) } ),
			input,
			h( 'p', { class: 'tsl-s-help', text: t( 'A Google Sheet shared with Anyone with the link, a Dropbox or OneDrive file, or an Excel or CSV file.' ) } ),
			h( 'p', { class: 'tsl-s-help', text: t( 'The table is a copy: it does not change when the sheet does.' ) } ),
		], async () => {
			const r = await api( { path: D.path + '/fetch', method: 'POST', data: { url: input.value.trim() } } );
			const bytes = Uint8Array.from( atob( r.bytes ), ( c ) => c.charCodeAt( 0 ) );
			file = new File( [ bytes ], r.name + '.' + r.kind, { type: 'xlsx' === r.kind ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv' } );
		}, t( 'Open' ), true );
		box.addEventListener( 'close', () => file && readAny( file, done ) );
		input.focus();
	}

	/* The page of the tables ----------------------------------------------------------- */
	function startHome() {
		let tables = D.tables;
		let trashed = D.trash;
		let folders = D.folders;
		let looking = '';
		const PLACE = 'taseloTablesFolder-' + D.user;
		let folder = store.get( PLACE ) || ''; // the one that is open
		const goTo = ( id ) => {
			folder = id;
			store.set( PLACE, id || null );
		};
		const bar = h( 'div', { class: 'tsl-s-bar tsl-s-bar--home' }, backBtn, h( 'div', { class: 'tsl-s-title' }, h( 'nav', { class: 'tsl-s-crumbs', 'aria-label': t( 'You are here' ) }, h( 'span', { class: 'tsl-s-crumb', 'aria-current': 'page' }, h( 'h1', { text: t( 'Tables' ) } ) ) ) ), h( 'div', { class: 'tsl-s-actions' }, wideBtn ) );
		const actions = bar.lastChild;
		const inner = h( 'div', { class: 'tsl-s-home__in' } );
		const find = h( 'div', { class: 'tsl-s-home__find' }, finder( t( 'Search tables' ), ( text ) => {
			looking = text;
			draw();
		} ) );
		const home = h( 'main', { class: 'tsl-s-home' }, find, inner );

		let busy = false;
		async function make( path, data, how = '1' ) {
			if ( busy ) {
				return;
			}
			busy = true;
			try {
				const r = await api( { path: D.path + path, method: 'POST', data: Object.assign( { folder }, data ) } );
				location.href = addressOf( r.id ) + '&made=' + how;
				return true;
			} catch ( e ) {
				busy = false;
				fail( e );
			}
		}
		/** The ways to begin a first table, in the page: the examples, then the others. */
		function starts() {
			const start = ( cover, name, fn ) => h( 'button', { type: 'button', class: 'tsl-t-start', onclick: fn }, cover, h( 'b', { text: name } ) );
			return h( 'div', { class: 'tsl-t-starts' },
				samples().map( ( s ) => start( s.cover, s.name, s.run ) ),
				others().map( ( x ) => start( h( 'span', { class: 'tsl-t-start__icon' }, icon( x.icon ) ), x.name, x.run ) )
			);
		}
		const samples = () => SAMPLES.map( ( s ) => ( {
			cover: peekOf( s.rows.slice( 0, 5 ).map( ( r ) => r.slice( 0, 3 ) ) ),
			name: s.name,
			run: () => make( '/create', { name: s.name, data: Object.assign( {}, s.data, { rows: s.rows, cols: colsOf( s ) } ) }, 'example' ),
		} ) );
		const others = () => {
			const own = ( file, name ) => make( '/create', { name, data: { rows: file.rows, spans: file.spans || [] } }, file.cut ? 'cut' : '1' );
			return [
				{ name: t( 'Empty table' ), icon: 'plus', run: () => make( '/create', { name: t( 'New table' ), data: EMPTY() } ) },
				{ name: t( 'From an Excel or CSV file' ), icon: 'import', run: () => pickFile( own ) },
				{ name: t( 'From a link' ), icon: 'link', leaves: true, run: () => pickLink( own ) },
				D.import.some( ( x ) => x.tables.some( ( y ) => ! y.done ) ) ? { name: t( 'From tables on this site' ), icon: 'copy', leaves: true, run: () => askImport( D.import ) } : null,
				// Starts of an add-on: rows that come from the site, for example.
				...( D.starts || [] ).map( ( s ) => ( { name: s.name, icon: s.icon || 'plus', run: () => make( '/create', { name: s.name, data: s.data } ) } ) ),
			].filter( Boolean );
		};
		function add( e ) {
			pick( {
				title: t( 'What is the table for?' ),
				help: t( 'Pick the closest example and write your words over it.' ),
				groups: [ [ '', samples() ] ],
				or: t( 'Other ways to start' ),
				others: others(),
			}, e );
		}
		const took = ( r ) => {
			tables = r.tables;
			trashed = r.trash;
			folders = r.folders;
			D.import = r.import || D.import;
			draw();
		};
		const send = async ( path, data ) => {
			try {
				const r = await api( { path: D.path + path, method: 'POST', data } );
				took( r );
				return r;
			} catch ( e ) {
				fail( e );
			}
		};
		/* Folders */
		function newFolder() {
			askText( t( 'New folder' ), '', 40, async ( name ) => {
				const r = await send( '/folder', { action: 'new', name } );
				if ( r && r.folder ) {
					goTo( r.folder );
					draw();
				}
			} );
		}
		function folderBar( searching ) {
			const here = folders.find( ( x ) => x.id === folder );
			const chip = ( id, name, count ) => h( 'button', { type: 'button', class: 'tsl-t-chip', 'data-id': id, 'aria-pressed': String( ! searching && folder === id ), onclick: () => {
				goTo( id );
				looking = '';
				find.querySelector( 'input' ).value = '';
				draw();
				inner.querySelector( '.tsl-t-chip[data-id="' + id + '"]' ).focus( { preventScroll: true } );
				const body = inner.querySelector( '.tsl-s-tiles, .tsl-s-empty' );
				if ( ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
					body.animate( { opacity: [ 0, 1 ], transform: [ 'translateY(6px)', 'none' ] }, { duration: 200, easing: 'cubic-bezier(0.2, 0, 0, 1)' } );
				}
			} }, id ? icon( 'folder' ) : null, h( 'span', { text: name } ), h( 'small', { text: String( count ) } ) );
			const more = here && ! searching && iconBtn( t( 'Actions for %s', here.name ), 'more', { class: 'tsl-s-icon tsl-s-icon--sm', 'aria-haspopup': 'menu', 'aria-expanded': 'false', onclick: () => menuToggle( root, home, more, here.name, [
				[ t( 'Rename' ), 'pencil', () => askText( t( 'Rename' ), here.name, 40, ( name ) => send( '/folder', { action: 'rename', folder: here.id, name } ) ) ],
				[ t( 'Delete the folder' ), 'trash', async () => {
					const full = tables.some( ( g ) => g.folder === here.id );
					if ( ! full || await window.TaseloAsk( { title: t( 'Delete the folder %s?', here.name ), text: t( 'The tables in it stay, in All.' ), yes: t( 'Delete' ), no: t( 'Cancel' ), danger: true } ) ) {
						goTo( '' );
						send( '/folder', { action: 'delete', folder: here.id } );
					}
				}, 'is-danger' ],
			] ) } );
			return h( 'div', { class: 'tsl-t-folders', role: 'group', 'aria-label': t( 'Folders' ) }, chip( '', t( 'All' ), tables.length ), folders.map( ( x ) => [ chip( x.id, x.name, tables.filter( ( g ) => g.folder === x.id ).length ), x === here && more ] ).flat() );
		}
		/** Where a table goes: a folder there is, a new one, or none. */
		function askFolder( g ) {
			const name = 'tsl-t-in-' + ++uid;
			const fresh = h( 'input', { type: 'text', class: 'tsl-s-input', maxlength: 40, 'aria-label': t( 'Name of the new folder' ), placeholder: t( 'Name of the new folder' ), oninput: () => ( list.querySelector( '[value="*"]' ).checked = true ) } );
			const row = ( value, text, extra ) => h( 'li', {}, h( 'label', {}, h( 'input', { type: 'radio', name, value, checked: folders.length ? ( g.folder || '' ) === value : value === '*' } ), extra || h( 'span', {}, h( 'b', { text } ) ) ) );
			const list = h( 'ul', { class: 'tsl-s-ticks' }, folders.length ? [ row( '', t( 'No folder' ) ), ...folders.map( ( x ) => row( x.id, x.name ) ) ] : null, row( '*', '', fresh ) );
			ask( t( 'Put %s in a folder', g.name ), list, () => {
				const pick = ( list.querySelector( 'input:checked' ) || {} ).value;
				if ( pick === '*' ? fresh.value.trim() : pick !== undefined && pick !== ( g.folder || '' ) ) {
					send( '/folder', Object.assign( { action: 'move', id: g.id }, pick === '*' ? { name: fresh.value.trim() } : { folder: pick } ) );
				}
			}, t( 'Put it there' ) );
			( folders.length ? list.querySelector( 'input:checked' ) || fresh : fresh ).focus();
		}
		async function toTrash( g ) {
			if ( g.pages.length && ! await window.TaseloAsk( { title: t( 'Move %s to the trash?', g.name ), text: t( 'These pages will show nothing in its place: %s.', g.pages.map( ( x ) => x.title ).join( ', ' ) ), yes: t( 'Move to the trash' ), no: t( 'Cancel' ), danger: true } ) ) {
				return;
			}
			if ( await send( '/trash', { id: g.id, action: 'move' } ) ) {
				toast( t( '%s is in the trash.', g.name ), () => send( '/trash', { id: g.id, action: 'restore' } ) );
			}
		}
		/** The settings of the whole site: who makes the tables, and what deleting the plugin does. */
		function openSettings() {
			const now = D.settings;
			askSettings( {
				now,
				who: { title: t( 'Who can make tables' ), authors: t( 'Authors can see and change every table.' ) },
				leave: { title: t( 'If Taselo Tables is deleted' ), keep: t( 'Keep the tables' ), gone: t( 'For good, with their drafts, folders, styles and trash.' ), warn: t( 'Deleting the plugin will also delete all the tables (now %d), with their drafts, folders, styles and trash, for good. The pictures of your media library stay.', now.tables ) },
				save: async ( next ) => {
					D.settings = await api( { path: D.path + '/settings', method: 'POST', data: next } );
					D.yours = D.settings.yours || null;
				},
			} );
		}
		function askTrash() {
			const list = h( 'ul', { class: 'tsl-t-list' } );
			// The button that was pressed goes away with its row: the focus stays in the window.
			const next = () => ( list.querySelector( 'button' ) || list.closest( 'dialog' ).querySelector( 'button' ) ).focus();
			const fill = () => list.replaceChildren( ...( trashed.length ? trashed.map( ( g ) => h( 'li', {}, h( 'b', { text: g.name } ),
				btn( t( 'Restore' ), { onclick: async () => {
					await send( '/trash', { id: g.id, action: 'restore' } );
					fill();
					next();
				} } ),
				btn( t( 'Delete for good' ), { class: 'tsl-s-btn tsl-s-danger', onclick: async () => {
					if ( await window.TaseloAsk( { title: t( 'Delete %s for good?', g.name ), text: t( 'It cannot be brought back.' ), yes: t( 'Delete for good' ), no: t( 'Cancel' ), danger: true } ) ) {
						await send( '/trash', { id: g.id, action: 'delete' } );
						fill();
						next();
					}
				} } ) ) ) : [ h( 'li', { text: t( 'The trash is empty.' ) } ) ] ) );
			fill();
			ask( t( 'Trash' ), list );
		}
		/** Tables that are already on this site, from one place or from all of them. */
		function askImport( places ) {
			const boxes = [];
			const lists = places.map( ( place ) => {
				const any = place.key !== 'pages';
				return [
					places.length > 1 ? h( 'h3', { class: 'tsl-t-from', text: place.label } ) : null,
					h( 'ul', { class: 'tsl-s-ticks' }, place.tables.map( ( x ) => {
						const box = h( 'input', { type: 'checkbox', checked: any && ! x.done && ! x.note, disabled: !! x.note } );
						boxes.push( [ place.key, x, box ] );
						return h( 'li', {}, h( 'label', {}, box, h( 'span', {}, h( 'b', { text: x.name } ), h( 'small', { text: x.note || ( x.done ? t( 'Already copied' ) : '' ) } ) ) ) );
					} ) ),
					h( 'p', { class: 'tsl-s-help', text: any ? t( 'When that plugin is off, its shortcodes show these copies.' ) : t( 'Your pages keep the table they have: put the Taselo Tables block in its place when you like.' ) } ),
				];
			} );
			ask( places.length > 1 ? t( 'Tables on this site' ) : t( 'Copy the tables of %s', places[ 0 ].label ), [
				h( 'p', { class: 'tsl-s-help', text: t( 'A copy is made here; the others are not touched.' ) } ),
				lists.flat(),
			].flat().filter( Boolean ), async () => {
				const ids = {};
				boxes.filter( ( x ) => x[ 2 ].checked ).forEach( ( [ key, x ] ) => ( ids[ key ] = ids[ key ] || [] ).push( x.id ) );
				const r = Object.keys( ids ).length && await send( '/import', { ids, folder } );
				if ( r ) {
					toast( t( 'Tables copied: %d.', r.made ) + ( r.formulas ? ' ' + t( 'Cells with a formula this plugin does not read, to write again: %d.', r.formulas ) : '' ) + ( r.failed ? ' ' + t( 'Not copied: %d.', r.failed ) : '' ) );
				}
			}, t( 'Copy' ) );
		}
		function tile( g ) {
			// A table whose rows come from elsewhere (the products of a shop) says where, not the rows it last had.
			const from = g.source && ( D.sources || {} )[ g.source ] ? D.sources[ g.source ].title : '';
			const facts = [ from || ( g.rows ? counted( g.rows, g.cols ) : t( 'Empty' ) ), ! g.live ? t( 'Not published yet' ) : g.draft ? t( 'Changes not published' ) : '' ].filter( Boolean ).join( ' · ' );
			const li = h( 'li', { class: 'tsl-s-tile' } );
			const more = iconBtn( t( 'Actions for %s', g.name ), 'more', { class: 'tsl-s-icon tsl-s-icon--sm tsl-s-menu__more', 'aria-haspopup': 'menu', 'aria-expanded': 'false', onclick: () => menuToggle( li, home, more, g.name, [
				[ t( 'Open' ), 'open', () => ( location.href = addressOf( g.id ) ) ],
				[ t( 'Rename' ), 'pencil', () => askText( t( 'Rename' ), g.name, 60, ( name ) => send( '/rename', { id: g.id, name } ) ) ],
				[ t( 'Duplicate' ), 'copy', () => make( '/copy', { id: g.id } ) ],
				[ t( 'Put in a folder' ), 'folder', () => askFolder( g ) ],
				[ t( 'Move to the trash' ), 'trash', () => toTrash( g ), 'is-danger' ],
			] ) } );
			li.append( h( 'a', { href: addressOf( g.id ), draggable: 'false' },
				h( 'span', { class: 'tsl-s-tile__cover' }, ( g.peek || [] ).flat().some( Boolean ) ? peekOf( g.peek ) : icon( 'data' ) ),
				h( 'b', { text: g.name } ), h( 'small', { text: facts } ),
				g.pages.length ? h( 'small', { class: 'tsl-s-tile__pages', title: g.pages.map( ( x ) => x.title ).join( ', ' ) }, icon( 'use' ), h( 'span', { text: t( 'On: %s', g.pages[ 0 ].title ) } ), g.pages.length > 1 ? h( 'span', { class: 'tsl-s-tile__more', text: t( '+%d more', g.pages.length - 1 ) } ) : null ) : null
			), more );
			return li;
		}
		function draw() {
			closeActions();
			find.hidden = tables.length < 8;
			actions.querySelectorAll( '[data-home]' ).forEach( ( n ) => n.remove() );
			actions.prepend( ...[
				tables.length > 1 || folders.length ? btn( t( 'New folder' ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--quiet', onclick: newFolder }, 'folder' ) : '',
				trashed.length ? btn( String( trashed.length ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--quiet', 'aria-label': t( 'Trash' ) + ' (' + trashed.length + ')', title: t( 'Trash' ), onclick: askTrash }, 'trash' ) : '',
				D.settings ? iconBtn( t( 'Settings' ), 'gear', { 'data-home': '1', class: 'tsl-s-icon tsl-s-icon--bar', onclick: openSettings } ) : '',
				btn( t( 'New table' ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--main', onclick: add }, 'plus' ),
			].filter( Boolean ) );
			const words = plain( looking ).split( /\s+/ ).filter( Boolean );
			const named = ( id ) => ( folders.find( ( x ) => x.id === id ) || { name: '' } ).name;
			if ( ! folders.some( ( x ) => x.id === folder ) ) {
				folder = '';
			}
			// A search looks everywhere: in the names, in the first cells, in the folders.
			const list = tables.filter( ( g ) => {
				const text = words.length && plain( [ g.name, named( g.folder ), ...( g.peek || [] ).flat() ].join( ' ' ) );
				return words.length ? words.every( ( w ) => text.includes( w ) ) : ! folder || g.folder === folder;
			} );
			const waiting = D.import.filter( ( x ) => x.key !== 'pages' && x.tables.some( ( y ) => ! y.done && ! y.note ) && ! store.get( 'taseloTablesNoImport-' + x.key + D.user ) );
			const none = words.length ? t( 'No table has these words.' ) : t( 'This folder is empty.' );
			inner.replaceChildren( ...[
				words.length || folder ? null : P.askCard( D.ask ),
				waiting.length ? h( 'div', { class: 'tsl-s-import-note tsl-t-note' }, h( 'p', { text: t( 'Tables of other plugins on this site: %s.', waiting.map( ( x ) => x.label ).join( ', ' ) ) } ), btn( t( 'Copy them here' ), { onclick: () => askImport( waiting ) } ), iconBtn( t( 'Not now' ), 'close', { onclick: () => {
					waiting.forEach( ( x ) => store.set( 'taseloTablesNoImport-' + x.key + D.user, '1' ) );
					draw();
				} } ) ) : null,
				folders.length ? folderBar( words.length > 0 ) : null,
				list.length ? h( 'ul', { class: 'tsl-s-tiles is-l is-rows' }, list.map( tile ) ) : ! words.length && ! folder ? h( 'section', { class: 'tsl-t-first' }, h( 'h2', { text: t( 'Make your first table' ) } ), h( 'p', { text: t( 'Choose an example and write your words over it, or start empty.' ) } ), starts() ) : h( 'div', { class: 'tsl-s-empty' }, h( 'h2', { text: none } ), words.length ? null : btn( t( 'New table' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: add }, 'plus' ) ),
				words.length || folder || ! list.length ? null : P.askLine( D.ask ),
			].filter( Boolean ) );
		}
		root.classList.add( 'is-home' );
		root.replaceChildren( bar, home, toasts );
		drawExpanded();
		draw();
		height();
		if ( params.has( 'settings' ) ) {
			params.delete( 'settings' );
			history.replaceState( null, '', location.pathname + '?' + params );
			if ( D.settings ) {
				openSettings();
			}
		}
		if ( params.has( 'new' ) ) {
			params.delete( 'new' );
			history.replaceState( null, '', location.pathname + '?' + params );
			add();
		}
		// The address of a table that is not in the list any more: where it is, or that it is gone.
		if ( D.lost ) {
			params.delete( 'collection' );
			history.replaceState( null, '', location.pathname + '?' + params );
			const kept = trashed.find( ( x ) => x.id === D.lost );
			if ( kept ) {
				askTrash();
				toast( t( '%s is in the trash.', kept.name ) );
			} else {
				toast( t( 'This table has been deleted.' ) );
			}
		}
	}
	if ( D.home ) {
		startHome();
		return;
	}

	/* State ---------------------------------------------------------------------------- */
	const S = { name: D.name, data: D.data, styles: D.styles, tab: 'data', peek: false, device: 'computer', cell: [ 0, 0 ], tall: 0, size: null };
	const options = Object.fromEntries( D.options.map( ( c ) => [ c.key, c ] ) );
	const rows = () => S.data.rows;
	const wide = () => ( S.data.rows[ 0 ] || [] ).length;
	if ( ! rows().length ) {
		Object.assign( S.data, EMPTY(), { spans: [], paint: [] } );
	}
	let watchers = [];
	const past = [];
	const future = [];
	let lastKey = '';
	let lastTime = 0;
	const snapshot = () => JSON.stringify( { name: S.name, data: S.data } );
	let now = snapshot();

	/** Changes the state: undo, preview and saving follow from here. Changes with the same key, close in time, are one step back. */
	function change( fn, key ) {
		const layout = layoutOf( layoutNow() );
		const by = layout.examples && layout.examples.by;
		const was = by && S.data[ by ];
		fn();
		// The option that chooses the example: while the table is still an example, it brings its own.
		if ( by && S.data[ by ] !== was && layout.examples.of[ S.data[ by ] ] && layoutOf( layoutNow() ) === layout && ( isBlank() || exampleOf() ) ) {
			putExample( layout );
		}
		const next = snapshot();
		if ( next === now ) {
			return;
		}
		if ( ! key || key !== lastKey || Date.now() - lastTime > 1200 ) {
			past.push( now );
			if ( past.length > 100 ) {
				past.shift();
			}
		}
		future.length = 0;
		lastKey = key || '';
		lastTime = Date.now();
		now = next;
		after();
	}
	function travel( from, to ) {
		if ( from.length ) {
			to.push( now );
			now = from.pop();
			lastKey = '';
			Object.assign( S, JSON.parse( now ) );
			after( true );
		}
	}
	const undo = () => travel( past, future );
	const redo = () => travel( future, past );
	function after( all ) {
		refresh( all );
		preview();
		save();
	}

	/* Saving --------------------------------------------------------------------------- */
	let rev = D.rev;
	let hasDraft = D.draft;
	let live = D.live;
	let pending = false;
	let saving = null;
	let saveTimer = 0;
	let stuck = ''; // conflict or gone: nothing more is saved until someone decides
	function save() {
		pending = true;
		if ( stuck ) {
			return;
		}
		status( 'saving' );
		clearTimeout( saveTimer );
		saveTimer = setTimeout( flush, 700 );
	}
	async function flush( how = {} ) {
		clearTimeout( saveTimer );
		while ( saving ) {
			await saving;
		}
		if ( stuck && ! how.force ) {
			return false;
		}
		if ( ! pending && ! how.publish && ! how.force ) {
			return true;
		}
		pending = false;
		saving = api( { path: D.path + '/draft', method: 'POST', data: { collection: D.collection, rev, name: S.name.trim() || D.name, data: S.data, publish: !! how.publish, force: !! how.force } } )
			.then( ( r ) => {
				rev = r.rev;
				hasDraft = r.draft;
				live = r.live;
				stuck = '';
				status( pending ? 'saving' : 'saved' );
				return true;
			} )
			.catch( ( e ) => {
				pending = true;
				stuck = e && e.code === 'taselo_changed' ? 'conflict' : e && e.code === 'taselo_gone' ? 'gone' : '';
				status( stuck || 'error' );
				speak( statusText.textContent, 'assertive' );
				if ( ! stuck ) {
					saveTimer = setTimeout( flush, 10000 );
				}
				return false;
			} )
			.finally( () => ( saving = null ) );
		return saving;
	}
	window.addEventListener( 'online', () => pending && flush() );
	window.addEventListener( 'beforeunload', ( e ) => {
		if ( stuck !== 'gone' && ( pending || saving ) ) {
			flush();
			e.preventDefault();
			e.returnValue = '';
		}
	} );
	const statusText = h( 'span', { class: 'tsl-s-status', tabindex: '-1' } );
	let waiting = () => false; // published, but in no page yet: said by the first steps
	let onStatus = () => {}; // the first steps, once they are there: Publish ticks itself
	const publishBtn = btn( t( 'Publish' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: async () => {
		publishBtn.disabled = true;
		const done = await flush( { publish: true } );
		if ( done ) {
			speak( t( 'Published' ) );
		}
		// The button is off once published: the keyboard stays here, on what it says, not at the top of the page.
		if ( document.activeElement === document.body || ! document.activeElement ) {
			( publishBtn.disabled ? statusText : publishBtn ).focus( { preventScroll: true } );
		}
	} } );
	function status( state ) {
		publishBtn.disabled = ! hasDraft && state === 'saved' || state === 'gone';
		if ( state === 'error' && statusText.dataset.state === 'error' ) {
			return; // already said, and the button may have the focus
		}
		statusText.dataset.state = state === 'saved' && hasDraft ? 'draft' : state === 'gone' ? 'error' : state;
		const say = {
			saving: () => [ t( 'Saving…' ) ],
			saved: () => [ hasDraft ? t( 'Draft saved' ) : waiting() ? t( 'Ready, not in a page yet' ) : t( 'Published' ) ],
			error: () => [ t( 'Not saved' ) + ' ', btn( t( 'Try again' ), { class: 'tsl-s-link', onclick: () => flush() } ) ],
			gone: () => [ t( 'This table has been deleted.' ) ],
			conflict: () => [ t( 'Someone else has changed this table.' ) + ' ',
				btn( t( 'Load their version' ), { class: 'tsl-s-link', onclick: () => {
					pending = false;
					location.reload();
				} } ),
				btn( t( 'Keep mine' ), { class: 'tsl-s-link', onclick: () => flush( { force: true } ) } ) ],
		};
		statusText.replaceChildren( ...say[ state ]() );
		watchers.forEach( ( fn ) => fn() );
		onStatus();
	}

	/* Preview -------------------------------------------------------------------------- */
	const WIDTH = { computer: 1280, tablet: 820, phone: 390 };
	const frame = h( 'iframe', { class: 'tsl-s-frame', title: t( 'Preview' ) } );
	const url = new URL( D.frame, location.href );
	url.protocol = location.protocol;
	url.host = location.host;
	frame.src = url.href;
	const stage = h( 'div', { class: 'tsl-s-stage' }, h( 'div', { class: 'tsl-s-screen' }, frame ) );
	const note = h( 'p', { class: 'tsl-s-note', role: 'alert', hidden: true, text: t( 'The preview could not be loaded.' ) } );
	const check = h( 'div', { class: 'tsl-t-check', role: 'status', hidden: true } );
	stage.append( note, check );
	let ready = false;
	let html = null;
	let previewTimer = 0;
	let request = 0;
	const post = ( message ) => ready && frame.contentWindow.postMessage( Object.assign( { taselo: 'tables-panel' }, message ), location.origin );
	/** Rows an add-on brings from the site or from elsewhere, as the preview has them: the cells here follow. */
	function siteRows( list ) {
		if ( ! fromSite() || ! Array.isArray( list ) || ! list.length || JSON.stringify( list ) === JSON.stringify( rows() ) ) {
			return;
		}
		const wideNow = Math.max( ...list.map( ( r ) => r.length ) );
		S.data.rows = list.map( ( r ) => Array.from( { length: wideNow }, ( x, i ) => String( r[ i ] ?? '' ) ) );
		while ( S.data.cols.length < wideNow ) {
			S.data.cols.push( blank() );
		}
		S.data.cols.length = wideNow;
		S.cell = [ Math.min( S.cell[ 0 ], S.data.rows.length - 1 ), Math.min( S.cell[ 1 ], wideNow - 1 ) ];
		refresh( true );
	}
	function preview( wait = 140 ) {
		clearTimeout( previewTimer );
		previewTimer = setTimeout( async () => {
			const mine = ++request;
			const shown = sampleNow();
			try {
				const r = await api( { path: D.path + '/preview', method: 'POST', data: { data: shown ? Object.assign( {}, S.data, asExample( shown ) ) : S.data } } );
				if ( mine === request ) {
					html = r.html;
					note.hidden = true;
					post( { html } );
					siteRows( r.rows );
					S.sums = shown ? {} : r.sums || {};
					sums();
				}
			} catch ( e ) {
				if ( mine === request ) {
					note.hidden = false;
					preview( 15000 );
				}
			}
		}, wait );
	}
	window.addEventListener( 'message', ( e ) => {
		const m = e.data || {};
		if ( e.source !== frame.contentWindow || m.taselo !== 'tables-frame' ) {
			return;
		}
		if ( m.ready ) {
			ready = true;
			if ( html !== null ) {
				post( { html } );
			}
		}
		if ( m.size ) {
			S.size = m.size;
			S.tall = m.size.tall;
			fit();
			drawCheck();
		}
		if ( m.undo || m.redo ) {
			( m.undo ? undo : redo )();
		}
	} );
	/** The frame keeps the real width of the device and is scaled to fit the space. */
	function fit() {
		// While the cells are written, the table is seen under them, where there is room for both.
		const split = !! S.grid && stage.clientHeight >= 520 && stage.clientWidth >= 600 && rows().flat().some( ( x ) => String( x ).trim() );
		stage.classList.toggle( 'is-split', split );
		stage.classList.toggle( 'is-wall', !! S.grid && ! split );
		const above = split ? Math.round( stage.clientHeight * 0.54 ) : 0;
		sheet.style.bottom = split ? stage.clientHeight - above + 'px' : '';
		const style = getComputedStyle( stage );
		const w = stage.clientWidth - parseFloat( style.paddingLeft ) * 2;
		const tall = stage.clientHeight - above - parseFloat( style.paddingTop ) * 2;
		const width = S.device === 'computer' ? Math.max( WIDTH.computer, Math.floor( w ) ) : WIDTH[ S.device ];
		const side = Math.min( width, Math.floor( w ) );
		const screen = stage.firstChild;
		// As wide as the table, too: a table narrower than the page has no empty page beside it, nor above and below it.
		const wide = S.size && S.size.wide && S.size.wide.length ? S.size.wide : null;
		let [ left, across, top, high ] = wide && wide[ 1 ] < width ? wide : [ 0, width, 0, 0 ];
		// On the colour of the page a table has no frame of its own: a little of the page around them, as much as there is.
		if ( across < width && ! S.data.bg && [ '', 'site' ].includes( S.data.scheme || '' ) ) {
			const x = Math.max( 0, Math.min( 24, left, width - left - across ) );
			const y = high ? Math.max( 0, Math.min( 24, top ) ) : 0;
			[ left, across, top, high ] = [ left - x, across + x * 2, top - y, high ? high + y * 2 : 0 ];
		}
		const narrow = across < width;
		// Only the table is shown: it is made smaller only if it does not fit, so its words keep their real size.
		const scale = narrow ? Math.min( 1, Math.floor( w ) / across ) : side / width;
		// A pixel inside the scaled edges of what is shown: the white page never shows as a line beside it.
		const shown = narrow && high ? Math.min( tall, Math.max( 1, Math.floor( high * scale ) - 1 ) ) : S.tall ? Math.min( tall, Math.floor( S.tall * scale ) - 1 ) : tall;
		const seen = narrow ? Math.max( 1, Math.floor( across * scale ) - 1 ) : side;
		screen.style.width = seen + 'px';
		screen.style.marginInlineStart = Math.max( 0, Math.floor( ( w - seen ) / 2 ) ) + 'px'; // in the middle on a whole pixel: a sharp edge
		screen.style.height = Math.round( shown ) + 'px';
		screen.style.marginTop = above + Math.max( 0, Math.round( ( tall - shown ) / 2 ) ) + 'px';
		frame.style.width = width + 'px';
		frame.style.height = Math.ceil( tall / scale ) + ( narrow ? top : 0 ) + 'px';
		// The frame slides so the table is in the screen; on a page written from right to left it starts at the right edge.
		const dx = ( getComputedStyle( screen ).direction === 'rtl' ? width - seen : 0 ) - ( narrow ? left * scale + 0.5 : 0 );
		const dy = narrow && high ? -( top * scale + 0.5 ) : 0;
		frame.style.transform = scale < 1 || dx || dy ? 'translate(' + dx.toFixed( 2 ) + 'px, ' + dy.toFixed( 2 ) + 'px) scale(' + scale + ')' : 'none';
	}
	new ResizeObserver( fit ).observe( stage );

	/* The layout of the screen shown ---------------------------------------------------- */
	const LAYOUT = { computer: 'layout', tablet: 'layout_tablet', phone: 'layout_phone' };
	// One layout for every screen, fitting itself to each, unless the table has "A different layout on each screen".
	const perScreen = () => !! S.data.per_screen;
	const layoutNow = () => S.data[ perScreen() ? LAYOUT[ S.device ] : 'layout' ];
	// A layout may have styles, each a layout of its own in the data (Layouts: of): the panel shows the layout, and its styles under it.
	const layoutOf = ( key ) => D.layouts.find( ( x ) => x.key === key ) || D.layouts[ 0 ];
	const groupOf = ( key ) => D.layouts.find( ( x ) => x.key === layoutOf( key ).of ) || layoutOf( key );
	const stylesOf = ( key ) => D.layouts.filter( ( x ) => x === groupOf( key ) || x.of === groupOf( key ).key );
	const setLayout = ( key ) => {
		change( () => {
			( perScreen() ? [ LAYOUT[ S.device ] ] : Object.values( LAYOUT ) ).forEach( ( k ) => ( S.data[ k ] = key ) );
			// A table with nothing of one's own in it yet shows the layout with its example; what is written is never touched.
			if ( isBlank() || exampleOf() ) {
				putExample( layoutOf( key ) );
			}
		} );
		howTo.chosen();
	};
	/* The example of each layout (its layout.php: example): what a table made for it looks like. */
	const isBlank = () => ! rows().flat().some( ( x ) => String( x ).trim() );
	// A layout may have one for each value of an option of its own (layout.php: examples, by).
	const exampleFor = ( l ) => ( l.examples && l.examples.of[ S.data[ l.examples.by ] ] ) || l.example;
	const EXAMPLES = D.layouts.map( ( l ) => [ l, [ l.example, ...Object.values( ( l.examples || {} ).of || {} ) ].filter( Boolean ).map( ( x ) => JSON.stringify( x.rows ) ) ] );
	const exampleOf = () => {
		const mine = JSON.stringify( S.data.rows );
		return ( EXAMPLES.find( ( x ) => x[ 1 ].includes( mine ) ) || [] )[ 0 ];
	};
	const asExample = ( x ) => ( { rows: clone( x.rows ), cols: colsOf( x ), spans: [], paint: [], headings: true, rowhead: true, foot: false } );
	/** The example the preview shows while there is nothing in the cells: only there, never saved nor on the site. */
	const sampleNow = () => ( isBlank() && ! fromSite() ? exampleFor( layoutOf( layoutNow() ) ) : null );
	function putExample( l ) {
		const x = exampleFor( l );
		if ( fromSite() || ! x ) {
			return;
		}
		// What was turned off stays off in the example that comes: a column with the same heading.
		const off = l.picks ? S.data.cols.map( ( c, i ) => ( goneCol( i ) ? rows()[ 0 ][ i ] : '' ) ).filter( Boolean ) : [];
		Object.assign( S.data, asExample( x ) );
		const left = S.data.cols.map( ( c, i ) => i ).filter( ( i ) => ! off.includes( rows()[ 0 ][ i ] ) );
		if ( left.length > 1 && picksOf( l ).every( ( p ) => p.on !== 'cols' || p.list().some( ( o ) => left.includes( o.at[ 0 ] ) ) ) ) {
			S.data.cols.forEach( ( c, i ) => ! left.includes( i ) && ( c.hide = Object.keys( LAYOUT ) ) );
		}
		S.cell = [ 0, 0 ];
		drawn = ''; // the cells are drawn again, even with as many rows as before
	}
	/* What a layout shows, chosen from what is in the table (its layout.php: picks): the columns whose heading is like
	   some words, or all the others; the titles between the rows, each with its rows; the rows. What is off stays in the
	   table, out of sight on the site: the same as hiding that column or that row in Data. */
	const goneCol = ( c ) => ( ( S.data.cols[ c ] || {} ).hide || [] ).length === 3;
	const goneRow = ( r ) => !! ( howOf( r, -1 ) || {} ).hide;
	const isTitle = ( r ) => S.data.spans.some( ( x ) => x[ 0 ] === r && x[ 2 ] === 1 && x[ 3 ] === wide() );
	function picksOf( l ) {
		const top = S.data.headings ? 1 : 0;
		const lines = () => rows().map( ( x, r ) => r ).filter( ( r ) => r >= top && ! isTitle( r ) && rows()[ r ].some( ( x ) => String( x ).trim() ) );
		const heads = () => ( S.data.headings ? rows()[ 0 ].map( ( x, c ) => [ String( x ).trim(), c ] ).filter( ( x ) => x[ 0 ] ) : [] );
		const by = () => S.data.cols.findIndex( ( c ) => c.group ); // the column the rows are grouped by gives the titles
		const lists = {
			cols: ( p ) => {
				const like = new RegExp( p.like, 'i' );
				return heads().filter( ( [ x, c ] ) => ( p.others ? c > 0 && c !== by() && ! like.test( x ) : like.test( x ) ) ).map( ( [ x, c ] ) => ( { label: x.replace( /\s*\(.*$/, '' ) || x, at: [ c ], off: goneCol( c ) } ) );
			},
			titles: () => by() > -1 ? [ ...new Set( lines().map( ( r ) => String( rows()[ r ][ by() ] ).trim() ) ) ].filter( Boolean ).map( ( name ) => {
				const at = lines().filter( ( r ) => String( rows()[ r ][ by() ] ).trim() === name );
				return { label: name, at, off: at.every( goneRow ) };
			} ) : rows().map( ( x, r ) => r ).filter( isTitle ).map( ( r ) => {
				const next = rows().findIndex( ( x, i ) => i > r && isTitle( i ) );
				const at = lines().filter( ( i ) => i > r && ( next < 0 || i < next ) );
				return { label: String( rows()[ r ][ 0 ] ).trim(), at: [ r, ...at ], off: goneRow( r ) };
			} ),
			rows: () => lines().map( ( r ) => ( { label: String( rows()[ r ][ 0 ] ).trim() || String( r + 1 ), at: [ r ], off: goneRow( r ) } ) ),
		};
		return ( l.picks || [] ).map( ( p ) => Object.assign( {}, p, { list: () => lists[ p.on ]( p ) } ) );
	}
	function turn( p, o, on ) {
		const left = p.list().filter( ( x ) => ! x.off ).length;
		// The columns of the names may all go only while the first column, that names the rows, is not one of them.
		const free = p.on === 'cols' && ! p.others && ! p.list().some( ( x ) => x.at[ 0 ] === 0 );
		if ( ! on && ! free && left <= ( p.least || 1 ) ) {
			toast( p.least > 1 ? t( 'At least %d of them stay.', p.least ) : t( 'At least one of them stays.' ) );
			return;
		}
		change( () => o.at.forEach( ( i ) => {
			if ( p.on === 'cols' ) {
				S.data.cols[ i ].hide = on ? [] : Object.keys( LAYOUT );
				return;
			}
			const at = S.data.paint.findIndex( ( x ) => x[ 0 ] === i && x[ 1 ] === -1 );
			const how = at < 0 ? {} : S.data.paint[ at ][ 2 ];
			on ? delete how.hide : ( how.hide = true );
			if ( at < 0 && ! on ) {
				S.data.paint.push( [ i, -1, how ] );
			} else if ( at > -1 && ! Object.keys( how ).length ) {
				S.data.paint.splice( at, 1 );
			}
		} ) );
	}
	/** The chips of each part, under the option that says what the table is for. */
	function picksBox() {
		const box = h( 'div', { class: 'tsl-s-field tsl-t-picks', 'data-control': 'picks' } );
		let said = '';
		watchers.push( () => {
			const parts = fromSite() ? [] : picksOf( layoutOf( layoutNow() ) ).map( ( p ) => [ p, p.list() ] ).filter( ( [ , list ] ) => list.length > 1 );
			box.hidden = ! parts.length;
			const next = JSON.stringify( parts.map( ( [ p, list ] ) => [ p.label, list ] ) );
			if ( next === said ) {
				return;
			}
			const was = box.contains( document.activeElement ) ? document.activeElement.dataset.pick : '';
			said = next;
			box.replaceChildren( h( 'span', { class: 'tsl-s-label', text: t( 'What visitors see' ) } ), ...parts.map( ( [ p, list ], n ) => h( 'div', { class: 'tsl-t-picks__part', role: 'group', 'aria-label': p.label },
				h( 'span', { class: 'tsl-t-picks__name', text: p.label } ),
				h( 'div', { class: 'tsl-t-chips' }, list.map( ( o, i ) => h( 'button', { type: 'button', class: 'tsl-t-chip', 'data-pick': n + '.' + i, 'aria-pressed': String( ! o.off ), onclick: () => turn( p, o, o.off ) }, icon( 'check' ), h( 'span', { text: o.label } ) ) ) ) ) ),
			h( 'p', { class: 'tsl-s-help', text: t( 'What you turn off stays in your table, out of sight on the site.' ) } ) );
			if ( was ) {
				( box.querySelector( '[data-pick="' + was + '"]' ) || box ).focus();
			}
		} );
		return box;
	}
	/* The guide of each layout (its layout.php: fill, guide): the shared one, and where its steps are here.
	   cells, row:N, col:N; price, photo, when (the column that has them, or every cell); tool:name; preview;
	   control:key, a setting; control:key:price, a setting of that column. */
	const howTo = P.guides( {
		key: 'taseloTablesGuides-' + D.user,
		now: () => Object.assign( {}, groupOf( layoutNow() ), layoutOf( layoutNow() ), { label: groupOf( layoutNow() ).label } ),
		button: () => panel.querySelector( '.tsl-s-how .tsl-s-btn' ) || tabs.querySelector( '[aria-selected="true"]' ),
		find: guidePlace,
		before: () => isBlank() && change( () => putExample( layoutOf( layoutNow() ) ) ),
		words: { how: t( 'Show me how' ), step: t( '%1$d of %2$d' ), next: t( 'Next' ), back: t( 'Back' ), done: t( 'Got it' ), close: t( 'Close the guide' ), off: t( 'Do not start guides by themselves' ), offSay: t( 'Show me how, under the layout, starts them when you want.' ), name: t( 'Guides start by themselves' ), help: t( 'The first time you choose a layout, a few steps show how it is filled.' ) },
	} );
	function guidePlace( where ) {
		const [ what, name, of ] = where.split( ':' );
		const found = readTable();
		const kind = { price: found.lead, photo: found.photo, when: found.when };
		const all = () => cells.flat().filter( Boolean ).map( ( el ) => el.parentNode );
		const show = ( tab ) => {
			S.tab = tab;
			S.peek = false;
			refresh( true );
			panel.scrollTop = 0;
		};
		if ( what === 'preview' ) {
			show( 'style' );
			return { nodes: [ stage ] };
		}
		if ( what === 'control' ) {
			const place = places.find( ( x ) => x.key === name );
			if ( of && ( kind[ of ] ?? -1 ) > -1 ) {
				S.cell = [ 0, kind[ of ] ];
				only( 0, kind[ of ] );
			}
			show( place ? place.tab : /^(col|cell|row)_/.test( name ) ? 'data' : 'style' );
			const node = panel.querySelector( '[data-control="' + name + '"]' );
			if ( ! node || node.hidden ) {
				return null;
			}
			for ( let box = node.closest( 'details' ); box; box = box.parentNode.closest( 'details' ) ) {
				box.open = true;
			}
			if ( root.classList.contains( 'is-alone' ) ) {
				showRail( true );
			}
			node.scrollIntoView( { block: 'center' } );
			return { nodes: [ node ], within: getComputedStyle( panel ).overflowY === 'visible' ? null : panel };
		}
		show( 'data' );
		if ( what === 'tool' ) {
			return { nodes: [ bar2.querySelector( '[data-tool="' + name + '"]' ) ] };
		}
		const c = what === 'col' ? Math.min( Number( name ), wide() - 1 ) : kind[ what ] ?? -1;
		const only1 = what === 'row' ? cells[ Math.min( Number( name ), rows().length - 1 ) ] : c > -1 ? cells.map( ( row ) => row[ c ] ) : null;
		scroller.scrollTo( 0, 0 );
		const nodes = only1 ? only1.filter( Boolean ).map( ( el ) => el.parentNode ) : all();
		if ( only1 && nodes[ 0 ] && ( c > 0 || what === 'row' ) ) {
			nodes[ 0 ].scrollIntoView( { block: 'nearest', inline: 'nearest' } );
		}
		return { nodes, within: scroller };
	}
	// Off, the computer's layout for all; on, every screen starts from it, or from what it had before it was turned off
	// a moment ago (a switch pressed by mistake loses nothing).
	let keptScreens = null;
	const turnScreens = ( on ) => change( () => {
		const before = on ? keptScreens : null;
		keptScreens = on ? null : { layout: S.data.layout, layout_tablet: S.data.layout_tablet, layout_phone: S.data.layout_phone };
		S.data.per_screen = on;
		Object.values( LAYOUT ).forEach( ( k ) => ( S.data[ k ] = before && before.layout === S.data.layout ? before[ k ] : S.data.layout ) );
	} );
	/** What would not read well on this screen, with the way out. */
	function drawCheck() {
		const size = S.size;
		let say = '';
		const shown = sampleNow();
		if ( shown ) {
			say = t( 'An example, only here: write in the cells, and your table takes its place.' );
		} else if ( size && size.view && size.view === layoutNow() ) {
			if ( size.view === 'table' && size.narrow ) {
				say = t( 'Too wide for this screen, so here it shows as cards.' );
			} else if ( size.view === 'table' && size.over > 2 ) {
				say = t( 'On this screen the table is cut: it is wider than the page.' );
			} else if ( size.view === 'table' && S.device !== 'computer' && size.squeezed > 2.4 ) {
				say = t( 'On this screen the columns are very narrow.' );
			} else if ( size.view === 'cards' && ! S.data.headings ) {
				say = t( 'Cards read well with headings: turn on “The first row is the headings”.' );
			}
		}
		check.hidden = ! say || S.grid;
		if ( check.dataset.say !== say ) {
			check.dataset.say = say;
			// On a tablet or a phone, for this screen only: the switch turns on, the other screens keep theirs.
			const here = ( key ) => change( () => {
				S.data.per_screen = true;
				Object.values( LAYOUT ).forEach( ( k ) => ( S.data[ k ] = S.data.layout ) );
				S.data[ LAYOUT[ S.device ] ] = key;
			} );
			const use = ( key ) => btn( key === 'scroll' ? t( 'Keep the table, going sideways' ) : t( 'Use %s', layoutOf( key ).label ), { onclick: () => ( S.device === 'computer' || perScreen() ? setLayout( key ) : here( key ) ) } );
			// Seen as cards already: the way out is a table that slides. Cut or squeezed: that, or cards.
			check.replaceChildren( h( 'span', { text: say } ), ...( shown ? [ btn( t( 'Write the table' ), { onclick: () => {
				S.tab = 'data';
				S.peek = false;
				refresh( true );
				focusCell( 0, 0 );
			} } ) ] : say && size.view === 'table' ? ( size.narrow ? [ use( 'scroll' ) ] : [ use( 'scroll' ), use( 'cards' ) ] ) : [] ) );
		}
	}

	/* Header --------------------------------------------------------------------------- */
	const nameInput = h( 'input', { class: 'tsl-s-name', type: 'text', maxlength: 60, 'aria-label': t( 'Name of this table' ), value: S.name,
		oninput: ( e ) => change( () => ( S.name = e.target.value ), 'name' ),
		onkeydown: ( e ) => e.key === 'Enter' && e.target.blur(),
		onblur: ( e ) => {
			if ( ! S.name.trim() ) {
				change( () => ( S.name = D.name ) );
			}
			e.target.value = S.name;
		},
	} );
	const undoBtn = iconBtn( t( 'Undo' ), 'undo', { onclick: undo } );
	const redoBtn = iconBtn( t( 'Redo' ), 'redo', { onclick: redo } );
	const devices = h( 'div', { class: 'tsl-s-seg tsl-s-devices', role: 'group', 'aria-label': t( 'Preview size' ) }, [ [ 'computer', t( 'Computer' ) ], [ 'tablet', t( 'Tablet' ) ], [ 'phone', t( 'Phone' ) ] ].map( ( [ key, label ] ) =>
		h( 'button', { type: 'button', 'data-device': key, onclick: () => {
			if ( S.tab === 'data' ) {
				S.peek = true; // a screen is chosen to be seen
			}
			device( key );
		} }, icon( key ), h( 'span', { text: label } ) )
	) );
	function device( key ) {
		S.device = key;
		devices.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.device === key ) ) );
		check.hidden = true; // until the frame says how the table is there
		S.size = null;
		fit();
		preview( 0 );
		refresh();
	}
	const crumb = h( 'nav', { class: 'tsl-s-crumbs', 'aria-label': t( 'You are here' ) }, h( 'a', { class: 'tsl-s-crumb', href: addressOf( '' ), onclick: async ( e ) => {
		if ( ! ( e.metaKey || e.ctrlKey || e.shiftKey ) && ( pending || saving ) && stuck !== 'gone' ) {
			e.preventDefault();
			if ( await flush() ) {
				location.href = addressOf( '' );
			} else {
				toast( t( 'Not saved yet. Check the connection and try again.' ) );
			}
		}
	} }, icon( 'data' ), h( 'span', { text: t( 'Tables' ) } ) ), icon( 'right' ) );
	const header = h( 'div', { class: 'tsl-s-bar' }, backBtn, h( 'div', { class: 'tsl-s-title' }, crumb, nameInput ), h( 'div', { class: 'tsl-s-actions' }, statusText, undoBtn, redoBtn, devices, railBtn, wideBtn, publishBtn ) );

	/* Controls ------------------------------------------------------------------------- */
	const shows = ( rule ) => ! rule || ( rule[ 0 ] === 'any' ? rule[ 1 ].some( shows ) : rule[ 0 ] === 'all' ? rule[ 1 ].every( shows ) : showsOne( rule ) );
	/** What the table holds, for options that only mean something with it: _pictures, a column of pictures. */
	const facts = {
		_pictures: () => {
			const body = ( S.data.rows || [] ).slice( S.data.headings ? 1 : 0, 201 );
			const wide = body.reduce( ( n, r ) => Math.max( n, r.length ), 0 );
			return [ ...Array( wide ).keys() ].some( ( c ) => {
				const full = body.map( ( r ) => String( r[ c ] ?? '' ).trim() ).filter( Boolean );
				return full.length > 0 && full.filter( ( x ) => PICTURE.test( x ) ).length * 2 >= full.length;
			} ) ? '1' : '0';
		},
		// _groups: rows in groups, by a column or by titles merged across a whole row.
		_groups: () => {
			const wide = ( S.data.rows[ 0 ] || [] ).length;
			return S.data.cols.some( ( x ) => x && x.group ) || ( S.data.spans || [] ).some( ( s ) => s[ 3 ] === wide && s[ 2 ] === 1 && wide > 1 ) ? '1' : '0';
		},
	};
	// col.<key>: a setting of the column chosen in Data, for what an add-on adds to a column.
	const valueOf = ( key ) => ( facts[ key ] ? facts[ key ]() : key.startsWith( 'col.' ) ? column()[ key.slice( 4 ) ] : S.data[ key ] );
	const showsOne = ( rule ) => rule[ 1 ].some( ( v ) => ( v[ 0 ] === '!' ? String( valueOf( rule[ 0 ] ) ?? '' ) !== v.slice( 1 ) : String( valueOf( rule[ 0 ] ) ) === v ) );
	const put = ( c, value ) => change( () => ( S.data[ c.key ] = value ), 'data.' + c.key );
	function lightOf( hex ) {
		const c = [ 1, 3, 5 ].map( ( i ) => parseInt( hex.slice( i, i + 2 ), 16 ) / 255 ).map( ( v ) => ( v <= 0.03928 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 ) );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}
	const contrast = ( a, b ) => {
		const [ x, y ] = [ lightOf( a ), lightOf( b ) ].sort( ( p, q ) => q - p );
		return ( x + 0.05 ) / ( y + 0.05 );
	};
	/** The parts of a control, for an option or for anything else: get and set its value. */
	function control( c, get = () => S.data[ c.key ], give = ( value ) => put( c, value ) ) {
		const id = 'tsl-s-' + c.key + '-' + ++uid;
		const label = ( tag = 'label' ) => h( tag, tag === 'label' ? { class: 'tsl-s-label', for: id, text: c.label } : { class: 'tsl-s-label', id: id + '-l', text: c.label } );
		const help = c.help ? h( 'p', { class: 'tsl-s-help', text: c.help } ) : null;
		let node;
		let update;
		if ( c.type === 'range' ) {
			const slider = h( 'input', { type: 'range', id, min: c.min, max: c.max, step: c.step || 1, oninput: ( e ) => give( Number( e.target.value ) ) } );
			const number = h( 'input', { type: 'number', class: 'tsl-s-number', 'aria-label': c.label, min: c.min, max: c.max, onchange: ( e ) => give( Math.max( c.min, Math.min( c.max, Math.round( Number( e.target.value ) ) || 0 ) ) ) } );
			const auto = c.nullable ? btn( t( 'Automatic' ), { class: 'tsl-s-link', onclick: () => give( null ) } ) : null;
			node = h( 'div', { class: 'tsl-s-field' }, h( 'div', { class: 'tsl-s-row' }, label(), h( 'span', { class: 'tsl-s-value' }, auto, number, c.unit ? h( 'span', { 'aria-hidden': 'true', text: c.unit } ) : null ) ), slider, help );
			update = () => {
				const v = get();
				const none = v === null || v === undefined;
				const shown = none ? c.usual || c.min : v;
				slider.value = shown;
				if ( document.activeElement !== number ) {
					number.value = none ? '' : shown;
				}
				slider.style.setProperty( '--at', ( ( shown - c.min ) / ( c.max - c.min ) ) * 100 + '%' );
				if ( auto ) {
					auto.setAttribute( 'aria-pressed', String( none ) );
				}
			};
		} else if ( c.type === 'toggle' ) {
			const box = h( 'input', { type: 'checkbox', role: 'switch', class: 'tsl-switch', id, onchange: ( e ) => give( e.target.checked ) } );
			node = h( 'div', { class: 'tsl-s-field tsl-s-field--switch' }, label(), box, help );
			update = () => ( box.checked = !! get() );
		} else if ( c.type === 'color' ) {
			const pick = h( 'input', { type: 'color', id, oninput: ( e ) => give( e.target.value ) } );
			const hex = h( 'input', { type: 'text', class: 'tsl-s-hex', 'aria-label': c.label, maxlength: 7, placeholder: t( 'Automatic' ), onchange: ( e ) => {
				const v = e.target.value.trim().replace( /^([0-9a-f]{3}|[0-9a-f]{6})$/i, '#$1' );
				if ( v === '' || /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test( v ) ) {
					give( v.replace( /^#(.)(.)(.)$/, '#$1$1$2$2$3$3' ).toLowerCase() || c.inherit || '' );
				}
				update();
			} } );
			const clear = iconBtn( t( 'Automatic' ), 'close', { class: 'tsl-s-icon tsl-s-icon--sm', onclick: () => {
				give( c.inherit || '' );
				pick.focus();
			} } );
			const warn = c.key === 'ink' ? h( 'p', { class: 'tsl-s-warn', role: 'status' } ) : null;
			node = h( 'div', { class: 'tsl-s-field' }, h( 'div', { class: 'tsl-s-row' }, label(), h( 'span', { class: 'tsl-s-color' }, h( 'span', { class: 'tsl-s-swatch' }, pick ), hex, clear ) ), warn, help );
			update = () => {
				const v = get() || '';
				pick.value = v || '#ffffff';
				pick.parentNode.classList.toggle( 'is-auto', ! v );
				hex.value = v;
				clear.classList.toggle( 'is-off', v === ( c.inherit || '' ) );
				if ( warn ) {
					warn.textContent = v && S.data.bg && contrast( v, S.data.bg ) < 4.5 ? t( 'This text may be hard to read on this background.' ) : '';
				}
			};
		} else if ( c.type === 'select' ) {
			// A list too long for buttons: the categories of a shop, what a column shows.
			const select = h( 'select', { class: 'tsl-s-input', id, onchange: ( e ) => give( e.target.value ) }, c.choices.map( ( o ) => h( 'option', { value: o.value, text: o.label } ) ) );
			node = h( 'div', { class: 'tsl-s-field' }, label(), select, help );
			update = () => ( select.value = String( get() ?? '' ) );
		} else if ( c.type === 'date' ) {
			const input = h( 'input', { type: 'date', class: 'tsl-s-input', id, onchange: ( e ) => give( e.target.value ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else if ( c.type === 'text' ) {
			const input = h( 'input', { type: 'text', class: 'tsl-s-input', id, maxlength: c.maxlength || 200, placeholder: c.placeholder || '', spellcheck: c.placeholder ? 'false' : 'true', oninput: ( e ) => give( e.target.value ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else {
			const group = h( 'div', { class: 'tsl-s-seg tsl-s-seg--fill', role: 'group', 'aria-labelledby': id + '-l' }, c.choices.map( ( o ) => h( 'button', { type: 'button', 'data-v': o.value, text: o.label, onclick: () => give( o.value ) } ) ) );
			node = h( 'div', { class: 'tsl-s-field' }, label( 'span' ), group, help );
			update = () => group.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === String( get() ) ) ) );
		}
		node.dataset.control = c.key;
		watchers.push( () => {
			node.hidden = ! shows( c.show_if );
			update();
		} );
		return node;
	}


	/* Design --------------------------------------------------------------------------- */
	const ART = {
		table: '<g><rect x="4" y="5" width="16" height="3" rx="1.5" opacity=".4"/><rect x="42" y="5" width="12" height="3" rx="1.5" opacity=".4"/><rect x="78" y="5" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="12" width="88" height="1" opacity=".3"/><rect x="4" y="18" width="28" height="5" rx="2"/><rect x="42" y="19" width="18" height="3" rx="1.5" opacity=".4"/><rect x="78" y="18" width="14" height="5" rx="2"/><rect x="4" y="28" width="88" height="1" opacity=".3"/><rect x="4" y="34" width="22" height="5" rx="2"/><rect x="42" y="35" width="18" height="3" rx="1.5" opacity=".4"/><rect x="78" y="34" width="14" height="5" rx="2"/><rect x="4" y="44" width="88" height="1" opacity=".3"/><rect x="4" y="50" width="26" height="5" rx="2"/><rect x="42" y="51" width="18" height="3" rx="1.5" opacity=".4"/><rect x="78" y="50" width="14" height="5" rx="2"/></g>',
		scroll: '<g><path d="M10 6h16v48H10a6 6 0 0 1-6-6V12a6 6 0 0 1 6-6z"/><rect x="26" y="6" width="66" height="48" opacity=".14"/><path d="M42 30h34m-7-6 7 6-7 6" fill="none" stroke="currentColor" stroke-width="3"/></g>',
		cards: '<g><rect x="4" y="4" width="26" height="26" rx="5"/><rect x="4" y="36" width="20" height="5" rx="2"/><rect x="4" y="45" width="13" height="3" rx="1.5" opacity=".3"/><rect x="35" y="4" width="26" height="26" rx="5" opacity=".5"/><rect x="35" y="36" width="20" height="5" rx="2" opacity=".5"/><rect x="35" y="45" width="13" height="3" rx="1.5" opacity=".3"/><rect x="66" y="4" width="26" height="26" rx="5" opacity=".5"/><rect x="66" y="36" width="20" height="5" rx="2" opacity=".5"/><rect x="66" y="45" width="13" height="3" rx="1.5" opacity=".3"/></g>',
		list: '<g><rect x="4" y="3" width="15" height="15" rx="4"/><rect x="24" y="6" width="36" height="5" rx="2"/><rect x="24" y="14" width="24" height="3" rx="1.5" opacity=".3"/><rect x="78" y="8" width="14" height="5" rx="2"/><rect x="4" y="22" width="15" height="15" rx="4" opacity=".5"/><rect x="24" y="25" width="30" height="5" rx="2" opacity=".5"/><rect x="24" y="33" width="24" height="3" rx="1.5" opacity=".3"/><rect x="78" y="27" width="14" height="5" rx="2" opacity=".5"/><rect x="4" y="41" width="15" height="15" rx="4" opacity=".5"/><rect x="24" y="44" width="34" height="5" rx="2" opacity=".5"/><rect x="24" y="52" width="24" height="3" rx="1.5" opacity=".3"/><rect x="78" y="46" width="14" height="5" rx="2" opacity=".5"/></g>',
		fold: '<g><rect x="4" y="3" width="88" height="30" rx="6" opacity=".16"/><rect x="10" y="8" width="30" height="5" rx="2"/><rect x="80" y="10" width="7" height="2" rx="1"/><rect x="10" y="20" width="14" height="6" rx="2" opacity=".45"/><rect x="30" y="20" width="14" height="6" rx="2" opacity=".45"/><rect x="50" y="20" width="14" height="6" rx="2" opacity=".45"/><rect x="10" y="38" width="26" height="5" rx="2" opacity=".6"/><path d="M80 40.5h7M83.5 37v7" stroke="currentColor" stroke-width="2" opacity=".6"/><rect x="10" y="47" width="76" height="1" opacity=".3"/><rect x="10" y="51" width="30" height="5" rx="2" opacity=".6"/><path d="M80 53.5h7M83.5 50v7" stroke="currentColor" stroke-width="2" opacity=".6"/></g>',
		timeline: '<g><rect x="31" y="9" width="2" height="42" rx="1" opacity=".35"/><rect x="8" y="5" width="13" height="10" rx="2.5" opacity="1"/><circle cx="32" cy="10" r="4" opacity="1"/><rect x="44" y="5" width="36" height="5" rx="2" opacity="1"/><rect x="44" y="13" width="25" height="3" rx="1.5" opacity=".3"/><rect x="8" y="25" width="13" height="10" rx="2.5" opacity=".55"/><circle cx="32" cy="30" r="4" opacity=".55"/><rect x="44" y="25" width="36" height="5" rx="2" opacity=".55"/><rect x="44" y="33" width="25" height="3" rx="1.5" opacity=".3"/><rect x="8" y="45" width="13" height="10" rx="2.5" opacity=".55"/><circle cx="32" cy="50" r="4" opacity=".55"/><rect x="44" y="45" width="36" height="5" rx="2" opacity=".55"/><rect x="44" y="53" width="25" height="3" rx="1.5" opacity=".3"/></g>',
		pricing: '<g><rect x="4" y="11" width="26" height="42" rx="4" opacity=".45"/><rect x="34" y="4" width="28" height="52" rx="4"/><rect x="66" y="11" width="26" height="42" rx="4" opacity=".45"/></g>',
	};
	/** The settings of one layout: seen with it. */
	const OWN = { card_photo: 'cards', keep: 'fold', star_first: 'pricing', time_next: 'timeline' };
	function drawing( key ) {
		const box = h( 'span', { class: 'tsl-s-art' } );
		const own = ( D.layouts.find( ( l ) => l.key === key ) || {} ).art;
		box.innerHTML = '<svg viewBox="0 0 96 60" aria-hidden="true" focusable="false" style="fill:currentColor">' + ( ART[ key ] || own || ART.table ) + '</svg>';
		return box;
	}
	/* What a layout takes from the table: the same reading as the site's (Plugin::render, Cells::is_price / is_picture). */
	const PICTURE = /^!\[[^\[\]]*\]\([^)\s]+\)$/;
	const SIGN = '(?:\\p{Sc}|(?<![\\p{L}\\p{N}_])(?:EUR|USD|GBP|CHF|AUD|CAD|kr|zł|Kč|Ft|lei)(?![\\p{L}\\p{N}_]))'; // \b as PHP reads it, with letters of every language
	const PRICE = new RegExp( '^(?:\\p{L}{1,6}\\.?\\s)?(?:\\p{L}{0,2}' + SIGN + '\\s?\\d|\\d[\\d.,\'\\s]*' + SIGN + ')', 'u' );
	const cellWords = ( x ) => String( x ).replace( /:([a-z]{3,8}):/g, ( m, k ) => ( D.icons && D.icons[ k ] ? '' : m ) )
		.replace( /!\[([^\[\]]*)\]\([^)\s]*\)|\[\[([^\[\]]*)\]\([^)\s]*\)\]|\[([^\[\]]*)\]\([^)\s]*\)/g, ( m, a, b, c ) => c ?? b ?? a ?? '' )
		.replace( /\{\{(?:[a-z]{3,6}\|)?([^{}|\n]+)\}\}/g, '$1' ).replace( /\*\*/g, '' ).replace( /\n/g, ' ' ).trim();
	const isPrice = ( x ) => { const w = cellWords( x ); return w.length <= 24 && PRICE.test( w ); };
	/* A date, a year or an hour, as Cells::is_when() reads it: the dates of Timeline. */
	/* A date, a year or an hour, as Cells::is_when() reads it (the same pattern, from the site): the dates of Timeline. */
	const WHEN = ( () => {
		try {
			return new RegExp( D.when || '(?!)', 'iu' );
		} catch ( e ) {
			return /(?!)/;
		}
	} )();
	const isWhen = ( x ) => { const w = cellWords( x ).trim(); return !! w && w.length <= 40 && WHEN.test( w ); };
	/** What each column of the table is: the pictures, the prices, the dates, the name of the row. */
	function readTable() {
		const all = rows();
		const wideNow = all.length ? all[ 0 ].length : 0;
		const top = S.data.headings ? 1 : 0;
		const bot = S.data.foot && all.length > top + 1 ? all.length - 1 : all.length;
		const body = all.slice( top, Math.min( bot, top + 200 ) );
		const most = ( c, is ) => {
			const full = body.map( ( r ) => r[ c ] ).filter( ( x ) => String( x ?? '' ).trim() );
			return full.length > 0 && full.filter( is ).length * 2 >= full.length;
		};
		const kinds = ( is ) => [ ...Array( wideNow ).keys() ].filter( ( c ) => most( c, is ) );
		const photo = kinds( ( x ) => PICTURE.test( String( x ).trim() ) )[ 0 ] ?? -1;
		const prices = kinds( isPrice );
		let name = S.data.rowhead ? ( photo === 0 && wideNow > 1 ? 1 : 0 ) : -1;
		if ( name > -1 && ( S.data.cols[ name ] || {} ).group && wideNow > 1 ) { // as in Plugin.php: the next one in sight
			const next = [ ...Array( wideNow ).keys() ].find( ( c ) => c !== photo && ! ( S.data.cols[ c ] || {} ).group && ! ( S.data.cols[ c ] || {} ).under );
			name = next ?? name;
		}
		return { all, wideNow, top, photo, prices, name, lead: prices.filter( ( c ) => c !== name )[ 0 ] ?? -1, when: kinds( isWhen )[ 0 ] ?? -1 };
	}
	function usesOf( layout ) {
		const { all, wideNow, top, photo, prices, name, lead, when } = readTable();
		if ( ! wideNow ) {
			return '';
		}
		const named = ( c ) => ( top && bare( cellWords( all[ 0 ][ c ] ) ) ) || t( 'Column %s', letter( c ) );
		const names = ( list ) => list.map( named ).join( ', ' );
		const none = t( 'none' );
		const price = prices.length === 1 && prices[ 0 ] !== name && name > -1 ? prices[ 0 ] : -1;
		if ( layout === 'table' ) {
			return t( 'every column, as you write it.' );
		}
		if ( layout === 'scroll' ) {
			return t( 'Stays: %s', named( 0 ) );
		}
		if ( layout === 'flip' ) {
			return top ? t( 'the headings go down the side, each row is a column.' ) : t( 'each row is a column.' );
		}
		if ( layout === 'compare' ) {
			return t( 'each column is one.' );
		}
		if ( layout === 'cards' ) {
			return [ t( 'Title: %s', name > -1 ? named( name ) : none ), t( 'Picture: %s', photo > -1 ? named( photo ) : none ), t( 'Price: %s', price > -1 ? named( price ) : prices.length > 1 ? t( 'none, two columns of prices' ) : none ) ].join( ' · ' );
		}
		if ( layout === 'list' || layout === 'pricelist' ) {
			return [ t( 'Name: %s', name > -1 ? named( name ) : none ), t( 'Picture: %s', photo > -1 ? named( photo ) : none ), t( 'At the end: %s', lead > -1 ? named( lead ) : none ) ].join( ' · ' );
		}
		if ( layout === 'fold' ) {
			const inSight = [ ...Array( wideNow ).keys() ].filter( ( c ) => ! ( c > 0 && ( S.data.cols[ c ] || {} ).under ) ); // "Columns that stay" counts the columns in sight
			const opens = inSight.filter( ( c, at ) => ( S.data.cols[ c ] || {} ).fold ? S.data.cols[ c ].fold === 'open' : at >= ( S.data.keep || 2 ) );
			const stay = inSight.filter( ( c ) => ! opens.includes( c ) );
			return [ t( 'Stay: %s', stay.length ? names( stay ) : none ), t( 'Open: %s', opens.length ? names( opens ) : none ) ].join( ' · ' );
		}
		if ( layout === 'timeline' ) {
			// The dates in the first column: the title is the column after them, as the site shows it.
			const title = name > -1 && name === when ? ( name + 1 < wideNow && name + 1 !== photo ? name + 1 : -1 ) : name;
			return [ t( 'Dates: %s', when > -1 ? named( when ) : none ), t( 'Title: %s', title > -1 ? named( title ) : none ), t( 'Picture: %s', photo > -1 ? named( photo ) : none ) ].join( ' · ' );
		}
		if ( layout === 'pricing' ) {
			const plans = [ ...Array( wideNow ).keys() ].filter( ( c ) => ! S.data.rowhead || c > 0 );
			return t( 'Plans: %s', plans.length ? names( plans ) : none );
		}
		return '';
	}
	const awayLayouts = Object.assign( {}, D.data ); // what is shown while the add-on of its layout is off (D.away)
	function layoutBox() {
		const away = h( 'p', { class: 'tsl-s-help', hidden: true, text: t( 'The layout of this table belongs to an add-on that is off. It is kept, and comes back with the add-on.' ) } );
		const art = h( 'span', { class: 'tsl-s-layout-now__art' } );
		const name = h( 'span', { class: 'tsl-s-layout-now__name' } );
		const what = h( 'span', { class: 'tsl-s-layout-now__family' } );
		// The layouts in their groups, each with its name when there is more than one (as in Gallery).
		const families = [];
		D.layouts.filter( ( l ) => groupOf( l.key ) === l ).forEach( ( l ) => {
			const f = families.find( ( x ) => x[ 0 ] === ( l.family || '' ) ) || families[ families.push( [ l.family || '', [] ] ) - 1 ];
			f[ 1 ].push( l );
		} );
		const list = h( 'div', { class: 'tsl-s-families', role: 'group', 'aria-label': t( 'Layout' ), hidden: true, onkeydown: ( e ) => {
			if ( e.key === 'Escape' ) {
				e.stopPropagation();
				show( false );
				changeBtn.focus();
			}
		} }, families.map( ( [ name, layouts ] ) => h( 'div', { class: 'tsl-s-family' },
			families.length > 1 && name ? h( 'p', { class: 'tsl-s-family__name', text: name } ) : null,
			h( 'div', { class: 'tsl-s-layouts' }, layouts.map( ( l ) => h( 'button', { type: 'button', 'data-v': l.key, title: l.text, onclick: () => {
				setLayout( groupOf( layoutNow() ) === l ? layoutNow() : l.key ); // the layout in use keeps its style
				show( false );
				changeBtn.focus( { preventScroll: true } );
			} }, drawing( l.key ), h( 'span', { text: l.label } ) ) ) )
		) ) );
		const changeBtn = btn( t( 'Change' ), { 'aria-label': t( 'Change layout' ), 'aria-expanded': 'false', onclick: () => show( list.hidden ) } );
		function show( on ) {
			list.hidden = ! on;
			changeBtn.textContent = on ? t( 'Close' ) : t( 'Change' );
			changeBtn.setAttribute( 'aria-label', on ? t( 'Close' ) : t( 'Change layout' ) );
			changeBtn.setAttribute( 'aria-expanded', String( on ) );
			if ( on ) {
				( list.querySelector( '[aria-pressed="true"]' ) || list.querySelector( 'button' ) ).focus();
			}
		}
		const layoutName = () => groupOf( layoutNow() ).label;
		// A different layout on each screen: the switch, and a row for each screen (the same in every Taselo plugin).
		const each = P.screens( { on: perScreen, turn: turnScreens, layoutOf: ( s ) => S.data[ LAYOUT[ s ] ], nameOf: ( k ) => layoutOf( k ).label, drawing, here: () => S.device, pick: ( s ) => {
			device( s );
			show( true );
		} } );
		watchers.push( each.update );
		const box = fold( 'layout', t( 'Layout' ), layoutName,
			h( 'div', { class: 'tsl-s-layout-now' }, art, h( 'span', { class: 'tsl-s-layout-now__words' }, name, what ), changeBtn ), away, list, each.node );
		watchers.push( () => {
			D.away = D.away && Object.values( LAYOUT ).every( ( key ) => S.data[ key ] === awayLayouts[ key ] ); // another one chosen: that is the layout now
			away.hidden = ! D.away;
		} );
		const uses = h( 'p', { class: 'tsl-s-help tsl-t-uses' } ); // what the layout takes from the table, under its name
		watchers.push( () => {
			const said = usesOf( layoutNow() );
			uses.hidden = ! said;
			if ( uses.dataset.said !== said ) {
				uses.dataset.said = said;
				// Each "Title: Service" on one line, so a name never goes alone to the next line.
				uses.replaceChildren( h( 'b', { text: t( 'From your table:' ) } ), ' ', ...said.split( ' · ' ).flatMap( ( one, i ) => [ i ? ' · ' : '', h( 'span', { class: 'tsl-t-uses__one', text: one } ) ] ) );
			}
		} );
		// The styles of the layout, when it has more than one, drawn as the layouts are in their list.
		const stylesLabel = h( 'span', { class: 'tsl-s-label', id: 'tsl-t-kinds' } );
		const stylesList = h( 'div', { class: 'tsl-s-layouts', role: 'group', 'aria-labelledby': 'tsl-t-kinds' } );
		const kinds = h( 'div', { class: 'tsl-s-field tsl-t-kinds', 'data-control': 'kind' }, stylesLabel, stylesList );
		const ASK = { table: t( 'Kind of table' ), list: t( 'Kind of list' ), flip: t( 'What stands side by side' ) };
		let kindsOf = '';
		watchers.push( () => {
			const group = groupOf( layoutNow() );
			const styles = stylesOf( layoutNow() );
			kinds.hidden = styles.length < 2;
			if ( kindsOf !== group.key ) {
				kindsOf = group.key;
				stylesLabel.textContent = ASK[ group.key ] || t( 'Style' );
				stylesList.replaceChildren( ...styles.map( ( l ) => h( 'button', { type: 'button', 'data-v': l.key, title: l.text, onclick: () => setLayout( l.key ) }, drawing( l.key ), h( 'span', { text: l.style || l.label } ) ) ) );
			}
			[ ...stylesList.children ].forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === layoutNow() ) ) );
		} );
		const own = Object.entries( OWN ).map( ( [ key, layout ] ) => {
			const node = control( Object.assign( {}, options[ key ], { show_if: null } ) );
			// Under the layout of this screen; and what else it needs, after the layouts (a column of pictures).
			const rule = options[ key ].show_if || [];
			const rest = rule[ 0 ] === 'all' ? rule[ 1 ].slice( 1 ) : [];
			watchers.push( () => ( node.hidden = layoutNow() !== layout || ! rest.every( shows ) ) );
			return node;
		} );
		// What an add-on puts in this group: under the layouts too, or it would not be seen at all.
		const known = [ ...Object.values( LAYOUT ), 'per_screen', ...Object.keys( OWN ) ];
		const more = D.options.filter( ( c ) => c.panel === options.layout.panel && ! known.includes( c.key ) ).map( ( c ) => control( c ) );
		// What the layout shows of the table: after the option that says what the table is for.
		const asks = D.layouts.map( ( l ) => ( l.examples || {} ).by ).filter( Boolean );
		if ( D.layouts.some( ( l ) => l.picks ) ) {
			more.splice( more.findIndex( ( node ) => asks.includes( node.dataset.control ) ) + 1, 0, picksBox() );
		}
		watchers.push( howTo.update );
		list.after( howTo.node, uses, kinds, ...own, ...more );
		box.dataset.control = 'layout';
		watchers.push( () => {
			const l = layoutOf( layoutNow() );
			const group = groupOf( l.key );
			name.textContent = group.label;
			what.textContent = l.text;
			art.replaceChildren( drawing( l.key ) );
			list.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === group.key ) ) );
		} );
		return box;
	}
	const valuesNow = () => Object.fromEntries( D.styleKeys.map( ( k ) => [ k, clone( S.data[ k ] ?? null ) ] ) );
	const same = ( s ) => D.styleKeys.every( ( k ) => JSON.stringify( s.values[ k ] ?? null ) === JSON.stringify( S.data[ k ] ?? null ) );
	async function storeStyles( styles ) {
		const before = S.styles;
		S.styles = styles;
		refresh( true );
		try {
			S.styles = await api( { path: D.path + '/styles', method: 'POST', data: { styles } } );
		} catch ( e ) {
			S.styles = before;
			fail( e );
		}
		refresh( true );
	}
	function stylesBox() {
		const row = ( s ) => {
			const tick = icon( 'check' );
			const use = h( 'button', { type: 'button', class: 'tsl-s-styles__use', title: s.name, onclick: () => {
				change( () => Object.assign( S.data, clone( s.values ) ) );
				speak( s.name );
			} }, h( 'span', { class: 'tsl-t-style', style: '--c:' + ( s.values.accent || '#0d5a44' ) + ';--b:' + ( s.values.bg || '#fff' ) } ), h( 'span', { class: 'tsl-s-menu__what' }, h( 'b', { text: s.name } ) ), tick );
			const more = iconBtn( t( 'Actions for %s', s.name ), 'more', { class: 'tsl-s-icon tsl-s-icon--sm tsl-s-menu__more', 'aria-haspopup': 'menu', 'aria-expanded': 'false', onclick: () => menuToggle( box, list, more, s.name, [
				[ t( 'Rename' ), 'pencil', () => askText( t( 'Name of the style' ), s.name, 40, ( name ) => storeStyles( S.styles.map( ( x ) => ( x === s ? Object.assign( {}, x, { name } ) : x ) ) ) ) ],
				! same( s ) && [ t( 'Update with this design' ), 'refresh', () => storeStyles( S.styles.map( ( x ) => ( x === s ? Object.assign( {}, x, { values: valuesNow() } ) : x ) ) ) ],
				[ t( 'Delete' ), 'trash', async () => {
					if ( await window.TaseloAsk( { title: t( 'Delete %s?', s.name ), text: t( 'Your tables do not change.' ), yes: t( 'Delete' ), no: t( 'Cancel' ), danger: true } ) ) {
						storeStyles( S.styles.filter( ( x ) => x !== s ) );
					}
				}, 'is-danger' ],
			] ) } );
			const li = h( 'li', { class: 'tsl-s-menu__row' }, use, more );
			watchers.push( () => {
				const here = same( s );
				li.classList.toggle( 'is-here', here );
				use.setAttribute( 'aria-pressed', String( here ) );
				tick.style.display = here ? '' : 'none';
			} );
			return li;
		};
		const list = h( 'ul', { class: 'tsl-s-styles__list' } );
		const box = h( 'div', { class: 'tsl-s-styles' },
			S.styles.length ? list : h( 'p', { class: 'tsl-s-help', text: t( 'Save the design of this table as a style, to use it in others.' ) } ),
			h( 'div', { class: 'tsl-s-styles__foot' }, btn( t( 'Save as a style' ), { class: 'tsl-s-btn tsl-s-styles__new', onclick: () => askText( t( 'Name of the style' ), t( 'My style' ) + ' ', 40, ( name ) => storeStyles( S.styles.concat( { id: 's' + Date.now().toString( 36 ), name, values: valuesNow() } ) ) ) }, 'plus' ) )
		);
		list.append( ...S.styles.map( row ) );
		return box;
	}
	/* Quick styles: looks made of options that exist, three for each layout (Plugin::looks) ------------ */
	const SIMPLE = { key: 'simple', label: t( 'Simple' ), values: {} };
	const YOURS = () => ( D.yours ? [ D.yours ] : [] ); // the colours of the site, chosen in the Settings: in every layout, after Simple
	const looksHere = () => [ SIMPLE ].concat( YOURS(), ( D.layouts.find( ( l ) => l.key === layoutNow() ) || {} ).looks || [] );
	/** What a quick style sets back first: everything any style touches, so one never keeps a piece of another. */
	const LOOK_KEYS = [ ...new Set( D.styleKeys.filter( ( k ) => k !== 'size' ).concat( D.layouts.flatMap( ( l ) => ( l.looks || [] ).flatMap( ( x ) => Object.keys( x.values ) ) ) ) ) ];
	const startOf = ( k ) => clone( ( D.defaults || {} )[ k ] ?? null );
	const lookIs = ( l ) => LOOK_KEYS.every( ( k ) => JSON.stringify( k in l.values ? l.values[ k ] : startOf( k ) ) === JSON.stringify( S.data[ k ] ?? null ) );
	function useLook( l ) {
		S.look = l.key; // before the change: the box is drawn again with it
		change( () => {
			LOOK_KEYS.forEach( ( k ) => ( S.data[ k ] = startOf( k ) ) );
			Object.assign( S.data, clone( l.values ) );
		} );
		watchers.forEach( ( fn ) => fn() ); // a twin changes nothing in the options: the mark moves all the same
		speak( l.label );
	}
	S.look = '';
	/** Every quick style, of every layout: the one in use is named on any screen. */
	const looksAll = () => [ SIMPLE ].concat( YOURS(), D.layouts.flatMap( ( l ) => l.looks || [] ) );
	/** The one in use, never two: twins happen (Your colours may be the colours of Simple), and then it is the one chosen here. Of another layout only when none of this one fits. */
	const lookNow = () => {
		const fit = looksHere().filter( lookIs );
		return fit.find( ( l ) => l.key === S.look ) || fit[ 0 ] || looksAll().find( lookIs ) || null;
	};
	/** What the closed Styles section says: the style in use, or the one chosen here and changed since. */
	function styleNow() {
		const mine = S.styles.find( same );
		if ( mine ) {
			return mine.name;
		}
		const l = lookNow();
		if ( l ) {
			return l.key === 'simple' ? '' : l.label;
		}
		const was = S.look && looksAll().find( ( x ) => x.key === S.look );
		return was && was.key !== 'simple' ? t( '%s · changed', was.label ) : '';
	}
	/** The words of the drawings: the table's own, or a price list (plans for Pricing) while it is empty. */
	function lookWords( layout ) {
		// A column shown under another one is not a column of its own in the drawings either.
		const all = rows().map( ( r ) => r.filter( ( x, c ) => ! ( S.data.cols[ c ] || {} ).under ).map( ( x ) => bare( String( x ).replace( /!\[[^\]]*\]\([^)]*\)|\[([^\]]*)\]\([^)]*\)/g, '$1' ).replace( /[*_`#]/g, '' ) ) ) );
		const filled = all.filter( ( r ) => r.some( ( x ) => x ) );
		const own = filled.length > 1 && filled[ 0 ].filter( ( x ) => x ).length > 1;
		const list = own ? filled : layout === 'pricing' ? D.sample.plans : D.sample.rows;
		return list.slice( 0, 4 ).map( ( r ) => r.slice( 0, 4 ) );
	}
	/** The words on a colour: white, or black where white is hard to read (Plugin::ink_on). */
	const inkOn = ( hex ) => {
		const [ r, g, b ] = [ 1, 3, 5 ].map( ( i ) => parseInt( hex.slice( i, i + 2 ), 16 ) / 255 ).map( ( c ) => ( c <= 0.03928 ? c / 12.92 : ( ( c + 0.055 ) / 1.055 ) ** 2.4 ) );
		return 1.05 / ( 0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05 ) >= 4.5 ? '#fff' : '#0a0a0a';
	};
	/** A small table drawn with the style's lines, colours and corners, in the shape of the layout. */
	function lookArt( layout, values ) {
		const v = Object.assign( {}, D.defaults, values );
		const dark = v.scheme === 'dark';
		const site = ! v.scheme || v.scheme === 'site';
		const bg = dark ? '#17191e' : ( site && v.bg ) || '#ffffff';
		const ink = dark ? '#e9ebef' : ( site && v.ink ) || '#1c1f24';
		const box = h( 'span', { class: 'tsl-s-art tsl-t-mini', 'data-layout': layout, 'data-lines': v.lines, 'data-head': v.head, 'data-density': v.density, 'aria-hidden': 'true' } );
		box.style.cssText = '--m-bg:' + bg + ';--m-ink:' + ink + ';--m-accent:' + ( v.accent || '#0d5a44' ) + ';--m-on:' + inkOn( v.accent || '#0d5a44' ) + ';--m-r:' + Math.round( ( v.radius ?? { table: 14, scroll: 22, flip: 20, cards: 18, list: 18, fold: 22, pricing: 24, timeline: 24 }[ layout ] ?? 0 ) / 3 ) + 'px';
		box.toggleAttribute( 'data-stripes', !! v.stripes );
		const words = lookWords( layout );
		const head = words[ 0 ];
		const body = words.slice( 1 );
		const cell = ( tag, text, cls ) => h( tag, { class: cls || '', text: text || '' } );
		const pics = S.data.rows.some( ( r ) => r.some( ( x ) => /!\[/.test( String( x ) ) ) );
		const photos = layout === 'cards' && pics;
		if ( photos ) { // three of them side by side, or one under the other with the picture beside: picture, name, price
			box.append( h( 'span', { class: 'tsl-t-mini__tiles' + ( v.card_photo === 'above' ? '' : ' is-beside' ) }, body.slice( 0, 3 ).map( ( r ) => h( 'span', { class: 'tsl-t-mini__tile' },
				h( 'span', { class: 'tsl-t-mini__photo' } ), cell( 'b', r.find( ( x ) => x && ! isPrice( x ) ) ), cell( 'span', r.find( ( x ) => isPrice( x || '' ) ) ) ) ) ) );
			return box;
		}
		if ( layout === 'cards' || layout === 'pricing' ) {
			const first = Math.max( 0, ( body[ 0 ] || [] ).findIndex( ( x ) => x ) );
			const cards = layout === 'cards'
				? body.slice( 0, 2 ).map( ( r ) => [ r[ first ], r.slice( first + 1, first + 3 ).map( ( x, i ) => [ head[ first + i + 1 ], x ] ) ] )
				: head.slice( 1, 4 ).map( ( name, c ) => [ name, body.slice( 0, 2 ).map( ( r ) => [ '', r[ c + 1 ] ] ) ] );
			box.append( h( 'span', { class: 'tsl-t-mini__cards' }, cards.map( ( [ name, pairs ], i ) => h( 'span', { class: 'tsl-t-mini__card' + ( layout === 'pricing' && i === 1 ? ' is-star' : '' ) },
				cell( 'b', name, 'tsl-t-mini__name' ),
				pairs.map( ( [ k, x ] ) => h( 'span', { class: 'tsl-t-mini__pair' }, k ? cell( 'span', k ) : null, cell( 'span', x ) ) ) ) ) ) );
			return box;
		}
		if ( layout === 'list' ) { // a line for each row: the name, a quieter line under it, the price at the end
			const end = Math.max( 1, head.findIndex( ( x, c ) => c > 0 && body.filter( ( r ) => isPrice( r[ c ] || '' ) ).length * 2 >= body.length ) );
			box.append( h( 'span', { class: 'tsl-t-mini__list' }, body.slice( 0, 3 ).map( ( r ) => h( 'span', { class: 'tsl-t-mini__item' },
				pics ? h( 'span', { class: 'tsl-t-mini__photo' } ) : null,
				h( 'span', { class: 'tsl-t-mini__words' }, cell( 'b', r.find( ( x ) => x ) ), cell( 'span', r.filter( ( x, c ) => c > r.findIndex( ( y ) => y ) && c !== end && x ).join( ' · ' ) ) ),
				cell( 'b', r[ end ], 'tsl-t-mini__end' ) ) ) ) );
			return box;
		}
		if ( layout === 'timeline' ) { // a dot on a line for each row: its first words, the rest under them; one of them on the main colour
			box.append( h( 'span', { class: 'tsl-t-mini__time' }, body.slice( 0, 3 ).map( ( r, i ) => h( 'span', { class: 'tsl-t-mini__moment' + ( i === 1 ? ' is-next' : '' ) },
				cell( 'b', r[ 0 ] ), cell( 'span', r.slice( 1, 3 ).filter( Boolean ).join( ' · ' ) ) ) ) ) );
			return box;
		}
		if ( layout === 'flip' ) { // the headings down the side, each row a column beside them, one of them on the main colour
			box.append( h( 'span', { class: 'tsl-t-mini__cols' }, h( 'span', { class: 'tsl-t-mini__col is-side' }, head.map( ( x ) => cell( 'span', x ) ) ),
				body.slice( 0, 3 ).map( ( r, i ) => h( 'span', { class: 'tsl-t-mini__col' + ( i === 1 ? ' is-next' : '' ) }, r.map( ( x, c ) => cell( c ? 'span' : 'b', x ) ) ) ) ) );
			return box;
		}
		const keep = layout === 'fold' ? Math.max( 1, Math.min( 3, v.keep || 2 ) ) : 3;
		const line = ( r, tag ) => h( 'span', { class: 'tsl-t-mini__row' }, r.slice( 0, keep ).map( ( x ) => cell( tag, x ) ), layout === 'fold' && tag === 'span' ? h( 'i', { class: 'tsl-t-mini__more' } ) : null );
		box.append( h( 'span', { class: 'tsl-t-mini__table' }, h( 'span', { class: 'tsl-t-mini__head' }, line( head, 'b' ) ), body.map( ( r, i ) => {
			const row = line( r, 'span' );
			row.classList.toggle( 'is-open', layout === 'fold' && i === 0 );
			return row;
		} ) ) );
		return box;
	}
	function looksBox() {
		const id = 'tsl-s-looks-' + ++uid;
		const list = h( 'div', { class: 'tsl-s-looks tsl-t-looks', role: 'group', 'aria-labelledby': id } );
		let drawn = '';
		watchers.push( () => {
			const looks = looksHere();
			const now = JSON.stringify( [ layoutNow(), looks.map( ( l ) => l.key ), D.yours && D.yours.values, lookWords( layoutNow() ), S.data.keep, S.data.card_photo ] );
			if ( now !== drawn ) {
				drawn = now;
				list.replaceChildren( ...looks.map( ( l ) => h( 'button', { type: 'button', class: 'tsl-s-look', 'data-look': l.key, title: l.title || null, onclick: () => useLook( l ) }, lookArt( layoutNow(), l.values ), h( 'span', { text: l.label } ) ) ) );
			}
			[ ...list.children ].forEach( ( b, i ) => {
				b.setAttribute( 'aria-pressed', String( lookNow() === looks[ i ] ) );
				b.classList.toggle( 'is-changed', ! lookNow() && S.look === looks[ i ].key && ! S.styles.find( same ) ); // where one started from: a dashed border
			} );
		} );
		return h( 'div', { class: 'tsl-s-field tsl-s-looks-box', 'data-control': 'looks' }, h( 'span', { class: 'tsl-s-label', id, text: t( 'Quick styles' ) } ), list, h( 'p', { class: 'tsl-s-help', text: t( 'One click sets the whole look, on every screen; change anything after.' ) } ) );
	}
	function stylesFold() {
		return fold( 'styles', t( 'Styles' ), styleNow, looksBox(), h( 'div', { class: 'tsl-s-mystyles' }, h( 'span', { class: 'tsl-s-label', text: t( 'My styles' ) } ), stylesBox() ) );
	}
	// What visitors can do is all in Tools, with what an add-on puts in that group.
	const TOOLS = [ 'sort', 'search', 'per_page', 'zoom', 'print' ];
	const USE = ( D.options.find( ( c ) => c.key === 'sort' ) || {} ).panel;
	const tabOf = ( c ) => ( TOOLS.includes( c.key ) || ( USE && c.panel === USE ) ? 'tools' : 'style' );
	const groupsOf = ( tab ) => {
		const out = {};
		D.options.filter( ( c ) => c.panel !== options.layout.panel && tabOf( c ) === tab ).forEach( ( c ) => ( out[ c.panel ] = out[ c.panel ] || [] ).push( c ) );
		return Object.entries( out );
	};
	const size = options.size;
	size.usual = 16;
	function styleTab() {
		return [
			layoutBox(),
			stylesFold(),
			h( 'div', { class: 'tsl-s-groups' }, groupsOf( 'style' ).map( ( [ title, list ], i ) => P.groupBox( title, list.map( ( c ) => control( c ) ), i === 0 ) ) ),
		];
	}
	/** The columns visitors can filter by. */
	function filterBox() {
		const list = h( 'div', { class: 'tsl-t-chips', role: 'group', 'aria-label': t( 'Filter by' ) } );
		let drawn = '';
		watchers.push( () => {
			const names = S.data.cols.map( ( x, c ) => ( S.data.headings && bare( rows()[ 0 ][ c ] ) ) || t( 'Column %s', letter( c ) ) );
			if ( drawn !== JSON.stringify( names ) ) {
				drawn = JSON.stringify( names );
				list.replaceChildren( ...names.map( ( name, c ) => h( 'button', { type: 'button', class: 'tsl-t-chip', onclick: () => change( () => ( S.data.cols[ c ].filter = ! S.data.cols[ c ].filter ) ) }, icon( 'check' ), h( 'span', { text: name } ) ) ) );
			}
			[ ...list.children ].forEach( ( b, c ) => b.setAttribute( 'aria-pressed', String( !! S.data.cols[ c ].filter ) ) );
		} );
		return h( 'div', { class: 'tsl-s-field', 'data-control': 'filter' }, h( 'span', { class: 'tsl-s-label', text: t( 'Filter by' ) } ), list, h( 'p', { class: 'tsl-s-help', text: t( 'A menu above the table for each column you choose: for example Material, Size or Day.' ) } ) );
	}
	/** Tools in parts with a name, as Gallery does, once there are 8 or more: what an add-on brings goes in its part, or in the last. */
	const PARTS = [
		[ t( 'Finding rows' ), [ 'sort', 'search', 'per_page', 'groups', 'address', 'big' ] ],
		[ t( 'Buttons' ), [ 'zoom', 'print', 'print_logo', 'download' ] ],
		[ t( 'When and who' ), [] ],
	];
	const partOf = ( c ) => {
		const i = PARTS.findIndex( ( p ) => p[ 1 ].includes( c.key ) );
		return i < 0 ? PARTS.length - 1 : i;
	};
	const toolsTab = () => [ h( 'div', { class: 'tsl-s-groups' }, groupsOf( 'tools' ).map( ( [ title, list ] ) => {
		const named = list.length + 1 >= 8;
		const sorted = list.map( ( c, i ) => [ c, i ] ).sort( ( a, b ) => partOf( a[ 0 ] ) - partOf( b[ 0 ] ) || a[ 1 ] - b[ 1 ] ).map( ( x ) => x[ 0 ] );
		return P.groupBox( title, sorted.flatMap( ( c, i ) => {
			const nodes = c.key === 'per_page' ? [ filterBox(), control( c ) ] : [ control( c ) ];
			if ( named && ( i === 0 || partOf( sorted[ i - 1 ] ) !== partOf( c ) ) ) {
				nodes[ 0 ].prepend( h( 'p', { class: 'tsl-s-group-name', role: 'heading', 'aria-level': '4', text: PARTS[ partOf( c ) ][ 0 ] } ) );
				nodes[ 0 ].classList.add( 'has-group-name' );
			}
			return nodes;
		} ), true );
	} ) ) ];

	/* Data: the column chosen, and where the cells come from ----------------------------- */
	const letter = ( c ) => ( c > 25 ? String.fromCharCode( 64 + Math.floor( c / 26 ) ) : '' ) + String.fromCharCode( 65 + ( c % 26 ) );
	const column = () => S.data.cols[ S.cell[ 1 ] ] || S.data.cols[ 0 ];
	/** Where the rows come from, when an add-on brings them from the site (S.data.source), and what it says of them. */
	const fromSite = () => !! ( S.data.source && ( D.sources || {} )[ S.data.source.type ] );
	const siteNote = () => ( fromSite() && D.sources[ S.data.source.type ].note ) || '';
	const forSource = ( c ) => ! c.source || ( !! S.data.source && S.data.source.type === c.source );
	function replaceAll( data, text ) {
		change( () => {
			Object.assign( S.data, data.look ); // an example made for one layout brings it
			S.data.rows = data.rows;
			S.data.cols = data.cols || data.rows[ 0 ].map( () => ( { align: '', width: 0 } ) );
			S.data.spans = data.spans || [];
			S.data.paint = [];
			S.cell = [ 0, 0 ];
			only( 0, 0 );
		} );
		refresh( true );
		toast( text, undo );
	}
	/** A list an add-on gives (POST x.path with the table): a click puts the table as it was then, all of it. */
	async function askPicker( x ) {
		let got = null;
		try {
			got = await api( { path: x.path, method: 'POST', data: { collection: D.collection } } );
		} catch ( e ) {
			toast( ( e && e.message ) || t( 'Not saved yet. Check the connection and try again.' ) );
			return;
		}
		const choices = ( got && got.choices ) || [];
		let box = null;
		const list = h( 'div', { class: 'tsl-t-picks', role: 'group', 'aria-label': x.name }, choices.map( ( o ) => h( 'button', { type: 'button', class: 'tsl-t-pick', disabled: !! o.now, onclick: () => {
			box.close();
			if ( o.data && Array.isArray( o.data.rows ) && o.data.rows.length ) {
				change( () => {
					S.data = Object.assign( {}, clone( o.data ) );
					S.cell = [ 0, 0 ];
					only( 0, 0 );
				} );
				refresh( true );
				toast( x.done || t( 'The table is as it was. Undo brings it back.' ), undo );
			}
		} }, h( 'b', { text: o.label } ), o.note ? h( 'span', { text: o.note } ) : null ) ) );
		box = ask( x.title || x.name, [ choices.length ? list : null, h( 'p', { class: 'tsl-s-help', text: choices.length ? x.help || '' : x.empty || x.help || '' } ) ] );
		( list.querySelector( 'button:not([disabled])' ) || box.querySelector( 'button' ) )?.focus();
	}
	const fromLink = () => pickLink( takeFile );
	const fromFile = () => pickFile( takeFile );
	/** A file read: in place of the table, or, when the table has rows already, under them if that is the choice. */
	function takeFile( file ) {
		const said = ( n ) => t( 'The file is in the table: %s.', counted( n, file.rows[ 0 ].length ) ) + ( file.cut ? ' ' + t( 'The rest was too long to fit.' ) : '' );
		if ( ! rows().some( ( row ) => row.some( ( cell ) => String( cell ).trim() ) ) ) {
			replaceAll( file, said( file.rows.length ) );
			return;
		}
		let how = 'add';
		const seg = h( 'div', { class: 'tsl-s-seg tsl-s-seg--fill', role: 'group', 'aria-label': t( 'The rows of the file' ) }, [ [ 'add', t( 'Under the rows' ) ], [ 'replace', t( 'In place of the table' ) ] ].map( ( [ key, label ] ) =>
			h( 'button', { type: 'button', 'data-v': key, 'aria-pressed': String( key === how ), text: label, onclick: () => {
				how = key;
				seg.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === how ) ) );
			} } ) ) );
		ask( t( 'Where do the rows go?' ), [
			h( 'span', { class: 'tsl-s-label', text: t( 'The rows of the file' ) } ),
			seg,
			h( 'p', { class: 'tsl-s-help', text: t( 'Under the rows. The same headings are not added twice. Undo brings back the table as it was.' ) } ),
		], () => ( how === 'add' ? addRows( file, said ) : replaceAll( file, said( file.rows.length ) ) ), t( 'Put them in' ) );
	}
	/** The rows of a file under the ones of the table, before the last row of totals if there is one. */
	function addRows( file, said ) {
		const same = ( a, b ) => a.length && a.every( ( x, i ) => String( x ).trim().toLowerCase() === String( b[ i ] ?? '' ).trim().toLowerCase() );
		const skip = S.data.headings && same( file.rows[ 0 ], rows()[ 0 ] ) ? 1 : 0;
		const more = file.rows.slice( skip );
		if ( ! more.length ) {
			toast( t( 'The file is empty.' ) );
			return;
		}
		change( () => {
			const need = Math.max( ...more.map( ( r ) => r.length ) );
			while ( wide() < need ) {
				rows().forEach( ( r ) => r.push( '' ) );
				S.data.cols.push( blank() );
			}
			const at = endRow();
			rows().splice( at, 0, ...more.map( ( r ) => Array.from( { length: wide() }, ( x, i ) => r[ i ] ?? '' ) ) );
			shift( 0, added( at, more.length ), true, at, [], more.length );
			( file.spans || [] ).filter( ( x ) => x[ 0 ] >= skip ).forEach( ( x ) => S.data.spans.push( [ x[ 0 ] - skip + at, x[ 1 ], x[ 2 ], x[ 3 ] ] ) );
			S.cell = [ at, 0 ];
			only( at, 0 );
		} );
		refresh( true );
		toast( said( more.length ), undo );
	}
	function toFile() {
		const quote = ( x ) => ( /[",\n]/.test( x ) ? '"' + x.replace( /"/g, '""' ) + '"' : x );
		const a = h( 'a', { href: URL.createObjectURL( new Blob( [ '﻿' + rows().map( ( r ) => r.map( quote ).join( ',' ) ).join( '\r\n' ) ], { type: 'text/csv' } ) ), download: ( S.name.trim() || 'table' ).replace( /[\\/:*?"<>|]/g, '-' ) + '.csv' } );
		a.click();
		setTimeout( () => URL.revokeObjectURL( a.href ), 4000 );
	}
	/** The screens where the column is seen. */
	function screensBox() {
		const help = h( 'p', { class: 'tsl-s-help' } );
		const seg = h( 'div', { class: 'tsl-s-seg tsl-s-seg--fill', role: 'group', 'aria-label': t( 'Show this column on' ) }, [ [ 'computer', t( 'Computer' ) ], [ 'tablet', t( 'Tablet' ) ], [ 'phone', t( 'Phone' ) ] ].map( ( [ key, label ] ) =>
			h( 'button', { type: 'button', 'data-v': key, text: label, onclick: () => {
				const hid = column().hide || [];
				// The last column of a screen stays.
				if ( ! hid.includes( key ) && S.data.cols.filter( ( x ) => ! ( x.hide || [] ).includes( key ) ).length < 2 ) {
					toast( t( 'At least one column stays.' ) );
					return;
				}
				change( () => ( column().hide = hid.includes( key ) ? hid.filter( ( x ) => x !== key ) : hid.concat( key ) ) );
			} } ) ) );
		watchers.push( () => {
			const hid = column().hide || [];
			seg.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( ! hid.includes( b.dataset.v ) ) ) );
			help.textContent = hid.length ? t( 'It stays in the cells, and is not seen where it is off.' ) : '';
			help.hidden = ! hid.length;
		} );
		return h( 'div', { class: 'tsl-s-field', 'data-control': 'col_hide' }, h( 'span', { class: 'tsl-s-label', text: t( 'Show this column on' ) } ), seg, help );
	}
	/** The settings of a column in parts with a name, once 8 or more are always there (true: shown only at times): how it looks, when and where, what it does. */
	const COLUMN_PART = { show: 0, tone: 0, shows: 0, meta: 0, field: 0, dates: 1, from: 1, until: 1 };
	function columnParts( items ) {
		const names = [ t( 'Look' ), t( 'When and where' ), t( 'What it does' ) ];
		const sorted = items.map( ( x, i ) => [ x, i ] ).sort( ( a, b ) => a[ 0 ][ 0 ] - b[ 0 ][ 0 ] || a[ 1 ] - b[ 1 ] ).map( ( x ) => x[ 0 ] );
		return sorted.map( ( [ part, node ], i ) => {
			if ( items.filter( ( x ) => ! x[ 2 ] ).length >= 8 && ( i === 0 || sorted[ i - 1 ][ 0 ] !== part ) ) {
				node.prepend( h( 'p', { class: 'tsl-s-group-name', role: 'heading', 'aria-level': '4', text: names[ part ] } ) );
				node.classList.add( 'has-group-name' );
			}
			return node;
		} );
	}
	function dataTab() {
		const title = h( 'h3', {} );
		const what = h( 'h3', {} );
		const give = ( key ) => ( value ) => change( () => ( column()[ key ] = value === null ? 0 : value ), 'col.' + key + S.cell[ 1 ] );
		const dye = ( key ) => ( value ) => change( () => paintWith( key, value ), 'paint.' + key + JSON.stringify( S.sel ) );
		watchers.push( () => {
			const c = Math.min( S.cell[ 1 ], wide() - 1 );
			const words = S.data.headings ? bare( rows()[ 0 ][ c ] ) : '';
			title.textContent = t( 'Column %s', letter( c ) ) + ( words ? ': ' + words : '' );
			const b = painting();
			what.textContent = S.pick === 'col' ? t( 'Column %s', letter( b.c1 ) ) : S.pick === 'row' ? t( 'Row %d', b.r1 + 1 ) : t( 'Cell %s', letter( b.c1 ) + ( b.r1 + 1 ) + ( b.r1 !== b.r2 || b.c1 !== b.c2 ? '–' + letter( b.c2 ) + ( b.r2 + 1 ) : '' ) );
		} );
		const badge = control( { key: 'col_badge', type: 'text', label: t( 'Words above the heading' ), help: t( 'For example: Most popular.' ) }, () => column().badge, give( 'badge' ) );
		badge.querySelector( 'input' ).maxLength = 30;
		watchers.push( () => ( badge.hidden = ! column().star || ! S.data.headings ) );
		const foldBox = control( { key: 'col_fold', type: 'segmented', label: t( 'When rows open' ), choices: [ { value: '', label: t( 'Automatic' ) }, { value: 'stay', label: t( 'Stays' ) }, { value: 'open', label: t( 'Opens' ) } ] }, () => column().fold || '', give( 'fold' ) );
		watchers.push( () => ( foldBox.hidden = ! Object.values( LAYOUT ).some( ( key ) => S.data[ key ] === 'fold' ) ) );
		// A column under the one before it: not the first, which has none before it.
		const under = control( { key: 'col_under', type: 'toggle', label: t( 'Under the column before' ), help: t( 'Smaller, under its words, on every screen: a detail under a name.' ) }, () => !! column().under, give( 'under' ) );
		watchers.push( () => ( under.hidden = Math.min( S.cell[ 1 ], wide() - 1 ) === 0 ) );
		// Words as labels: not for the names of the rows, which are always words of their own.
		const labels = control( { key: 'col_labels', type: 'segmented', label: t( 'Words as labels' ), choices: [ { value: '', label: t( 'Automatic' ) }, { value: 'yes', label: t( 'Always' ) }, { value: 'no', label: t( 'Never' ) } ], help: t( 'A few words that come again, such as Adults and Children, each in a colour of its own.' ) }, () => column().labels || '', give( 'labels' ) );
		// Nor for a column an add-on already colours by value: one way of colouring at a time.
		watchers.push( () => ( labels.hidden = ( !! S.data.rowhead && Math.min( S.cell[ 1 ], wide() - 1 ) === 0 ) || !! column().tone ) );
		const giveTotal = ( value ) => change( () => {
			column().total = value;
			// A total needs a last row to be in.
			if ( value && ! S.data.foot ) {
				S.data.foot = true;
				rows().push( rows()[ 0 ].map( ( x, c ) => ( c ? '' : t( 'Total' ) ) ) );
			}
		} );
		const sample = h( 'select', { class: 'tsl-s-input', id: 'tsl-t-sample', onchange: ( e ) => {
			const own = e.target.value === 'layout' && layoutOf( layoutNow() );
			const s = own ? { rows: exampleFor( own ).rows, cols: colsOf( exampleFor( own ) ) } : SAMPLES[ e.target.value ];
			if ( s ) {
				replaceAll( { rows: clone( s.rows ), cols: colsOf( s ), look: s.data }, t( 'The example has replaced what was in the table.' ) );
			}
		} }, h( 'option', { value: '', text: t( 'Choose an example' ) } ), layoutOf( layoutNow() ).example ? h( 'option', { value: 'layout', text: t( 'For this layout: %s', groupOf( layoutNow() ).label ) } ) : null, SAMPLES.map( ( s, i ) => h( 'option', { value: i, text: s.name } ) ) );
		// Where the rows come from, when an add-on brings them from the site: what it says, and its controls (kept in S.data.source).
		const siteTitle = h( 'h3', {} );
		const siteSays = h( 'p', { class: 'tsl-s-help' } );
		const siteBox = h( 'div', { class: 'tsl-s-plain' }, siteTitle, siteSays, ( D.sourceControls || [] ).map( ( c ) => {
			const node = control( Object.assign( {}, c, { key: 'src_' + c.key } ), () => ( S.data.source || {} )[ c.key ] ?? ( c.default ?? '' ), ( value ) => change( () => ( S.data.source[ c.key ] = value ), 'src.' + c.key ) );
			watchers.push( () => ( node.hidden = ! forSource( c ) ) );
			return node;
		} ) );
		watchers.push( () => {
			siteBox.hidden = ! fromSite();
			siteTitle.textContent = fromSite() ? D.sources[ S.data.source.type ].title || '' : '';
			siteSays.textContent = siteNote();
		} );
		// The row of the cell chosen: it can stand out, with a few words beside its name.
		const rowAt = () => Math.min( painting().r1, rows().length - 1 );
		const rowOf = ( key ) => ( howOf( rowAt(), -1 ) || {} )[ key ] || '';
		const giveRow = ( key ) => ( value ) => change( () => {
			const r = rowAt();
			const at = S.data.paint.findIndex( ( x ) => x[ 0 ] === r && x[ 1 ] === -1 );
			const how = at < 0 ? {} : S.data.paint[ at ][ 2 ];
			value ? ( how[ key ] = value ) : delete how[ key ];
			if ( key === 'star' && ! value ) {
				delete how.flag; // its words go with it
			}
			if ( at < 0 && Object.keys( how ).length ) {
				S.data.paint.push( [ r, -1, how ] );
			} else if ( at > -1 && ! Object.keys( how ).length ) {
				S.data.paint.splice( at, 1 );
			}
		}, 'row.' + key + rowAt() );
		const rowTitle = h( 'h3', {} );
		const rowStar = control( { key: 'row_star', type: 'toggle', label: t( 'Make this row stand out' ), help: t( 'A bestseller, an offer, the plan you suggest: it is marked in every layout.' ) }, () => !! rowOf( 'star' ), giveRow( 'star' ) );
		const rowFlag = control( { key: 'row_flag', type: 'text', label: t( 'Words beside it' ), help: t( 'For example: Bestseller, New, Today.' ) }, () => rowOf( 'flag' ), giveRow( 'flag' ) );
		rowFlag.querySelector( 'input' ).maxLength = 30;
		const rowHide = control( { key: 'row_hide', type: 'toggle', label: t( 'Hide this row on the site' ), help: t( 'It stays in the table, for you and for the formulas.' ) }, () => !! rowOf( 'hide' ), giveRow( 'hide' ) );
		const rowBox = h( 'div', { class: 'tsl-s-plain' }, rowTitle, rowStar, rowFlag, rowHide );
		watchers.push( () => {
			const r = rowAt();
			rowTitle.textContent = t( 'Row %d', r + 1 );
			rowBox.hidden = S.pick === 'col' || ( !! S.data.headings && r === 0 ) || rows().length < 2;
			rowFlag.hidden = ! rowOf( 'star' );
		} );
		watchers.push( howTo.update );
		return [
			fromSite() ? null : howTo.node,
			siteBox,
			h( 'div', { class: 'tsl-s-plain' }, what,
				control( { key: 'cell_bg', type: 'color', label: t( 'Background' ) }, () => paintOf( 'bg' ), dye( 'bg' ) ),
				control( { key: 'cell_ink', type: 'color', label: t( 'Text' ) }, () => paintOf( 'ink' ), dye( 'ink' ) ),
				control( { key: 'cell_align', type: 'segmented', label: t( 'Place' ), choices: [ { value: '', label: t( 'Automatic' ) }, { value: 'start', label: t( 'Start' ) }, { value: 'center', label: t( 'Centre' ) }, { value: 'end', label: t( 'End' ) } ] }, () => paintOf( 'align' ), dye( 'align' ) ),
				h( 'p', { class: 'tsl-s-help', text: t( 'Drag over the cells to choose several. Click a letter or a number for a whole column or row.' ) } )
			),
			rowBox,
			h( 'div', { class: 'tsl-s-plain' }, title,
				...columnParts( [
					[ 0, control( { key: 'col_align', type: 'segmented', label: t( 'Place' ), choices: [ { value: '', label: t( 'Start' ) }, { value: 'center', label: t( 'Centre' ) }, { value: 'end', label: t( 'End' ) } ], help: t( 'Numbers and prices read better at the end.' ) }, () => column().align, give( 'align' ) ) ],
					[ 0, control( { key: 'col_width', type: 'range', label: t( 'Width' ), min: 0, max: 600, unit: 'px', nullable: true }, () => column().width || null, give( 'width' ) ) ],
					[ 0, control( { key: 'col_star', type: 'toggle', label: t( 'Make this column stand out' ) }, () => column().star, give( 'star' ) ) ],
					[ 0, under, true ],
					[ 0, labels ],
					[ 0, badge, true ],
					[ 1, screensBox() ],
					[ 1, foldBox, true ],
					[ 2, control( { key: 'col_total', type: 'segmented', label: t( 'In the last row' ), choices: [ { value: '', label: t( 'Nothing' ) }, { value: 'sum', label: t( 'Total' ) }, { value: 'average', label: t( 'Average' ) } ] }, () => column().total || '', giveTotal ) ],
					[ 2, control( { key: 'col_group', type: 'toggle', label: t( 'Group the rows by this column' ), help: t( 'Each value becomes a title with its rows under it, and the column hides.' ) }, () => !! column().group, ( value ) => change( () => S.data.cols.forEach( ( x, c ) => ( x.group = !! value && c === Math.min( S.cell[ 1 ], wide() - 1 ) ) ), 'col.group' ) ) ],
					// What an add-on adds to a column: controls as the others, kept in the column, in the part its key says.
					...( D.columnControls || [] ).map( ( c ) => {
						const node = control( Object.assign( {}, c, { key: 'col_' + c.key } ), () => column()[ c.key ] ?? ( c.default ?? '' ), give( c.key ) );
						watchers.push( () => ( node.hidden = ! forSource( c ) || ! shows( c.show_if ) ) );
						return [ COLUMN_PART[ c.key ] ?? 2, node, !! c.show_if || !! c.source ];
					} ),
				] ),
				h( 'p', { class: 'tsl-s-help', text: t( 'Drag a letter or a number to move its column or row.' ) } )
			),
			P.groupBox( t( 'Spreadsheet' ), [
				h( 'p', { class: 'tsl-s-help', text: t( 'Copy cells in Excel or Google Sheets and paste them in a cell: the table grows by itself.' ) } ),
				h( 'p', { class: 'tsl-s-help', text: t( 'A cell that begins with = works out a number, as in Excel: =B2*C2, =SUM(B2:B9), =AVERAGE(B2:B9).' ) } ),
				h( 'div', { class: 'tsl-t-pair' }, btn( t( 'Open a file' ), { title: t( 'Excel or CSV' ), onclick: fromFile }, 'import' ), btn( t( 'Save CSV' ), { onclick: toFile }, 'export' ) ),
				btn( t( 'From a link' ), { title: t( 'Google Sheets, Dropbox, OneDrive' ), onclick: fromLink }, 'link' ),
				h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-sample', text: t( 'Start from an example' ) } ), sample, h( 'p', { class: 'tsl-s-help', text: t( 'It replaces what is in the table. Undo brings it back.' ) } ) ),
				// What an add-on keeps of the table (its versions, for example): a list, and the one chosen is the table again.
				...( D.pickers || [] ).map( ( x ) => btn( x.name, { onclick: () => askPicker( x ) }, x.icon || 'plus' ) ),
			], true ),
		];
	}

	/* The spreadsheet ------------------------------------------------------------------- */
	const sheet = h( 'div', { class: 'tsl-t-sheet', hidden: true } );
	const peekBtn = btn( t( 'Preview' ), { class: 'tsl-s-btn tsl-t-seen', onclick: () => {
		S.peek = ! S.peek;
		refresh();
	} }, 'eye' );
	const tool = ( label, ico, fn ) => iconBtn( label, ico, { onmousedown: ( e ) => e.preventDefault(), onclick: fn } );
	const scroller = h( 'div', { class: 'tsl-t-scroll' } );
	// A table with nothing in it yet: what to do, under the empty cells.
	const emptyHint = h( 'p', { class: 'tsl-t-empty', text: t( 'Write in the cells, or paste cells from Excel or Google Sheets. The first row is the headings.' ) } );
	// The example of a layout, not touched yet: whose it is, and the way to start from nothing.
	const exampleSays = h( 'span' );
	const exampleHint = h( 'div', { class: 'tsl-t-empty tsl-t-example', hidden: true }, exampleSays, btn( t( 'Empty the table' ), { onclick: () => {
		replaceAll( EMPTY(), t( 'The table is empty. Undo brings the example back.' ) );
		focusCell( 0, 0 );
	} } ) );
	const mergeBtn = btn( t( 'Merge' ), { onmousedown: ( e ) => e.preventDefault(), onclick: () => joinCells() }, 'merge' );
	const markBtn = btn( t( 'Insert' ), { 'aria-haspopup': 'menu', 'aria-expanded': 'false', onmousedown: ( e ) => e.preventDefault(), onclick: () => {
		const [ r, c ] = here();
		const at = spotIn( cellAt( r, c ) );
		// Once the menu has closed, so the cell keeps the caret.
		const add = ( words ) => () => setTimeout( () => {
			const text = rows()[ r ][ c ];
			write( r, c, text.slice( 0, at[ 0 ] ) + words + text.slice( at[ 1 ] ), at[ 0 ] + words.length );
		} );
		menuToggle( root, root, markBtn, t( 'Insert' ), [
			[ t( 'Tick' ), 'check', add( '✓' ) ],
			[ t( 'Cross' ), 'cross', add( '✗' ) ],
			[ t( 'Stars' ), 'star', () => askStars( r, c ) ],
			[ t( 'Label' ), 'label', () => askLabel( r, c, at ) ],
			[ t( 'Icon' ), 'heart', () => askIcon( r, c, at ) ],
			[ t( 'List with ticks' ), 'ticks', () => setTimeout( () => {
				const list = ( rows()[ r ][ c ].trim() || t( 'First' ) + '\n' + t( 'Second' ) ).split( '\n' ).filter( ( x ) => x.trim() ).map( ( x ) => '✓ ' + x.replace( /^([-•✓✔✗✘✕])\s+/u, '' ) );
				if ( list.length === 1 ) {
					list.push( '✓ ' );
				}
				const text = list.join( '\n' );
				write( r, c, text, text.length );
			} ) ],
			[ t( 'Shortcode' ), 'code', () => askCode( r, c ) ],
			// What an add-on puts in a cell: words chosen from its list.
			...( D.inserts || [] ).map( ( x ) => [ x.name, x.icon || 'plus', () => askInsert( x, add ) ] ),
		] );
	} }, 'plus' );
	const pictureBtn = tool( t( 'Picture' ), 'picture', addPicture );
	pictureBtn.dataset.tool = 'picture';
	const bar2 = h( 'div', { class: 'tsl-t-tools', role: 'toolbar', 'aria-label': t( 'Cells' ) },
		btn( t( 'Row' ), { title: t( 'Add a row' ), 'data-tool': 'row', onclick: () => addRow( endRow() ) }, 'plus' ),
		btn( t( 'Column' ), { title: t( 'Add a column' ), 'data-tool': 'column', onclick: () => addCol( wide() ) }, 'plus' ),
		h( 'span', { class: 'tsl-t-gap' } ),
		tool( t( 'Bold' ), 'bold', () => wrap( '**', '**' ) ),
		tool( t( 'Link' ), 'link', () => askLink( false ) ),
		tool( t( 'Button' ), 'button', () => askLink( true ) ),
		pictureBtn,
		markBtn,
		h( 'span', { class: 'tsl-t-gap' } ),
		mergeBtn
	);
	sheet.append( bar2, scroller );
	const back2 = h( 'div', { class: 'tsl-t-back', hidden: true } );
	stage.append( sheet, back2 );
	let cells = [];

	/* Cells chosen: one, several (drag, or Shift), a whole row or a whole column --------------- */
	S.sel = [ 0, 0, 0, 0 ]; // from row, column, to row, column
	S.pick = 'cells';
	const spanAt = ( r, c ) => S.data.spans.find( ( [ y, x, tall, w ] ) => r >= y && r < y + tall && c >= x && c < x + w );
	/** The cell that is seen at a place: itself, or the one it is joined to. */
	const seen = ( r, c ) => ( spanAt( r, c ) || [ r, c ] ).slice( 0, 2 );
	/** The rectangle chosen, grown until no joined cells are cut. */
	function box() {
		const last = [ rows().length - 1, wide() - 1 ];
		let [ r1, c1, r2, c2 ] = [ Math.min( S.sel[ 0 ], S.sel[ 2 ] ), Math.min( S.sel[ 1 ], S.sel[ 3 ] ), Math.max( S.sel[ 0 ], S.sel[ 2 ] ), Math.max( S.sel[ 1 ], S.sel[ 3 ] ) ];
		[ r1, r2 ] = [ Math.min( r1, last[ 0 ] ), Math.min( r2, last[ 0 ] ) ];
		[ c1, c2 ] = [ Math.min( c1, last[ 1 ] ), Math.min( c2, last[ 1 ] ) ];
		for ( let grown = true; grown; ) {
			grown = false;
			S.data.spans.forEach( ( [ y, x, tall, w ] ) => {
				const [ y2, x2 ] = [ y + tall - 1, x + w - 1 ];
				if ( y <= r2 && y2 >= r1 && x <= c2 && x2 >= c1 && ( y < r1 || y2 > r2 || x < c1 || x2 > c2 ) ) {
					[ r1, c1, r2, c2 ] = [ Math.min( r1, y ), Math.min( c1, x ), Math.max( r2, y2 ), Math.max( c2, x2 ) ];
					grown = true;
				}
			} );
		}
		return { r1, c1, r2, c2 };
	}
	function only( r, c ) {
		S.sel = [ r, c, r, c ];
		S.pick = 'cells';
	}
	const oneCell = () => {
		const b = box();
		const span = spanAt( b.r1, b.c1 );
		return ( b.r1 === b.r2 && b.c1 === b.c2 ) || !! ( span && span[ 0 ] === b.r1 && span[ 1 ] === b.c1 && b.r2 === b.r1 + span[ 2 ] - 1 && b.c2 === b.c1 + span[ 3 ] - 1 );
	};
	const many = () => S.pick !== 'cells' || ! oneCell();
	function showChosen() {
		scroller.querySelectorAll( 'td.is-sel' ).forEach( ( td ) => td.classList.remove( 'is-sel' ) );
		const b = box();
		if ( many() ) {
			for ( let r = b.r1; r <= b.r2; r++ ) {
				for ( let c = b.c1; c <= b.c2; c++ ) {
					const el = cellAt( r, c );
					if ( el ) {
						el.parentNode.classList.add( 'is-sel' );
					}
				}
			}
		}
		const joined = !! S.data.spans.find( ( x ) => x[ 0 ] === b.r1 && x[ 1 ] === b.c1 && x[ 0 ] + x[ 2 ] - 1 === b.r2 && x[ 1 ] + x[ 3 ] - 1 === b.c2 );
		const words = joined ? t( 'Split' ) : t( 'Merge' );
		if ( mergeBtn.lastChild.textContent !== words ) {
			mergeBtn.lastChild.textContent = words;
		}
		mergeBtn.disabled = ! joined && ( b.r1 === b.r2 && b.c1 === b.c2 );
		watchers.forEach( ( fn ) => fn() );
	}
	function extend( r, c ) {
		if ( S.sel[ 2 ] === r && S.sel[ 3 ] === c && S.pick === 'cells' ) {
			return;
		}
		S.sel = [ S.sel[ 0 ], S.sel[ 1 ], r, c ];
		S.pick = 'cells';
		window.getSelection().removeAllRanges();
		showChosen();
	}
	function joinCells() {
		const b = box();
		const mine = ( x ) => x[ 0 ] >= b.r1 && x[ 1 ] >= b.c1 && x[ 0 ] + x[ 2 ] - 1 <= b.r2 && x[ 1 ] + x[ 3 ] - 1 <= b.c2;
		if ( S.data.spans.some( ( x ) => x[ 0 ] === b.r1 && x[ 1 ] === b.c1 && x[ 0 ] + x[ 2 ] - 1 === b.r2 && x[ 1 ] + x[ 3 ] - 1 === b.c2 ) ) {
			change( () => ( S.data.spans = S.data.spans.filter( ( x ) => ! mine( x ) ) ) );
		} else {
			const last = rows().length - 1;
			const across = ( line ) => b.r1 <= line && b.r2 > line;
			if ( ( S.data.headings && across( 0 ) ) || ( S.data.foot && last > 1 && across( last - 1 ) ) ) {
				toast( t( 'The headings and the last row cannot be joined with the other rows.' ) );
				return;
			}
			change( () => {
				const words = [];
				for ( let r = b.r1; r <= b.r2; r++ ) {
					for ( let c = b.c1; c <= b.c2; c++ ) {
						words.push( rows()[ r ][ c ].trim() );
						rows()[ r ][ c ] = '';
					}
				}
				rows()[ b.r1 ][ b.c1 ] = words.filter( Boolean ).join( '\n' );
				S.data.spans = S.data.spans.filter( ( x ) => ! mine( x ) ).concat( [ [ b.r1, b.c1, b.r2 - b.r1 + 1, b.c2 - b.c1 + 1 ] ] );
			} );
		}
		S.cell = [ b.r1, b.c1 ];
		refresh( true );
		focusCell( b.r1, b.c1 );
		S.sel = [ b.r1, b.c1, b.r2, b.c2 ];
		showChosen();
	}
	/** The colours and the place of what is chosen. */
	const howOf = ( r, c ) => ( S.data.paint.find( ( x ) => x[ 0 ] === r && x[ 1 ] === c ) || [] )[ 2 ];
	// A whole row or column is itself, even when joined cells go past it.
	const painting = () => ( S.pick === 'cells' ? box() : { r1: Math.min( S.sel[ 0 ], rows().length - 1 ), c1: Math.min( S.sel[ 1 ], wide() - 1 ) } );
	function paintOf( key ) {
		const b = painting();
		if ( S.pick === 'col' ) {
			return ( howOf( -1, b.c1 ) || {} )[ key ] || '';
		}
		if ( S.pick === 'row' ) {
			return ( howOf( b.r1, -1 ) || {} )[ key ] || '';
		}
		return ( howOf( b.r1, b.c1 ) || {} )[ key ] || ( howOf( b.r1, -1 ) || {} )[ key ] || ( howOf( -1, b.c1 ) || {} )[ key ] || '';
	}
	function paintWith( key, value ) {
		const b = painting();
		const set = ( r, c, v ) => {
			const at = S.data.paint.findIndex( ( x ) => x[ 0 ] === r && x[ 1 ] === c );
			const how = at < 0 ? {} : S.data.paint[ at ][ 2 ];
			v ? ( how[ key ] = v ) : delete how[ key ];
			if ( at < 0 && v ) {
				S.data.paint.push( [ r, c, how ] );
			} else if ( at > -1 && ! Object.keys( how ).length ) {
				S.data.paint.splice( at, 1 );
			}
		};
		if ( S.pick === 'cells' ) {
			for ( let r = b.r1; r <= b.r2; r++ ) {
				for ( let c = b.c1; c <= b.c2; c++ ) {
					const [ y, x ] = seen( r, c );
					if ( y === r && x === c ) {
						set( r, c, value );
					}
				}
			}
			return;
		}
		const col = S.pick === 'col';
		// The whole column or row: its cells have nothing of their own any more.
		S.data.paint.filter( ( x ) => x[ 0 ] > -1 && x[ 1 ] > -1 && ( col ? x[ 1 ] === b.c1 : x[ 0 ] === b.r1 ) ).forEach( ( x ) => set( x[ 0 ], x[ 1 ], '' ) );
		col ? set( -1, b.c1, value ) : set( b.r1, -1, value );
	}
	/** Rows (0) or columns (1) change place: the joined cells and the colours go with them. to( i ) is the new place, null if it is gone. */
	function shift( axis, to, grow, joined = -1, skip = [], many = 1 ) {
		const spans = [];
		S.data.spans.forEach( ( x ) => {
			const from = x[ axis ];
			const list = Array.from( { length: x[ axis + 2 ] }, ( y, i ) => to( from + i ) ).filter( ( i ) => i !== null );
			if ( ! list.length ) {
				return;
			}
			const first = Math.min( ...list );
			const many2 = Math.max( ...list ) - first + 1;
			if ( many2 > list.length && ! grow ) {
				return; // told apart by the move
			}
			const next = [ ...x ];
			next[ axis ] = first;
			next[ axis + 2 ] = many2;
			// Moved inside its own joined cells, the first is not the first any more: the words stay in the first.
			const now = to( from );
			if ( now !== null && now !== first ) {
				const list2 = rows();
				const [ y, x2 ] = axis === 0 ? [ now, x[ 1 ] ] : [ x[ 0 ], now ];
				const [ y0, x0 ] = [ next[ 0 ], next[ 1 ] ];
				[ list2[ y0 ][ x0 ], list2[ y ][ x2 ] ] = [ list2[ y ][ x2 ], list2[ y0 ][ x0 ] ];
			}
			if ( next[ 2 ] * next[ 3 ] > 1 ) {
				spans.push( next );
			}
		} );
		S.data.spans = spans;
		follow( axis, to, joined, skip, many );
		S.data.paint = S.data.paint.map( ( x ) => {
			const next = [ x[ 0 ], x[ 1 ], x[ 2 ] ];
			next[ axis ] = x[ axis ] < 0 ? x[ axis ] : to( x[ axis ] );
			return next;
		} ).filter( ( x ) => x[ axis ] !== null );
	}
	/** A cell named in a formula, B12 or $B$12, and a range of them, B2:B9. */
	const NAMED = /(?<![A-Za-z$])(\$?)([A-Za-z]{1,2})(\$?)(\d+)(?::(\$?)([A-Za-z]{1,2})(\$?)(\d+))?(?![A-Za-z(\d])/g;
	const colOf = ( letters ) => [ ...letters.toUpperCase() ].reduce( ( n, l ) => n * 26 + l.charCodeAt( 0 ) - 64, 0 ) - 1;
	const isFormula = ( cell ) => typeof cell === 'string' && /^\s*=\s*[^=>\s]/.test( cell ); // not "===" nor "=> see the note" (Formulas::is)
	/**
	 * The cells each formula names, moved with their rows or columns as a spreadsheet does: a total over B2:B9 takes
	 * in a row added in between and shrinks when one goes; a cell named alone that is deleted makes its formula
	 * say it cannot be worked out.
	 */
	function follow( axis, to, joined, skip = [], many = 1 ) {
		rows().forEach( ( row, at ) => row.forEach( ( cell, c ) => {
			if ( ! isFormula( cell ) ) {
				return;
			}
			const join = skip.includes( at ) ? -1 : joined; // a duplicated row does not take in its own copy
			row[ c ] = cell.replace( NAMED, ( all, d1, c1, d2, r1, d3, c2, d4, r2 ) => {
				const a = [ colOf( c1 ), Number( r1 ) - 1 ];
				const b = c2 === undefined ? a : [ colOf( c2 ), Number( r2 ) - 1 ];
				const i = axis === 0 ? 1 : 0;
				const lo = Math.min( a[ i ], b[ i ] );
				const hi = Math.max( a[ i ], b[ i ] );
				let kept = [];
				if ( hi - lo <= 5000 ) {
					for ( let p = lo; p <= hi; p++ ) {
						const n = to( p );
						if ( n !== null ) {
							kept.push( n );
						}
					}
				} else { // a long range: only its two ends, each moved to the nearest row that is still there
					let p = lo;
					let q = hi;
					while ( p <= hi && to( p ) === null ) {
						p++;
					}
					while ( q >= lo && to( q ) === null ) {
						q--;
					}
					kept = p <= q ? [ to( p ), to( q ) ] : [];
				}
				if ( ! kept.length || ( c2 === undefined && to( a[ i ] ) === null ) ) {
					return '#REF';
				}
				const low = Math.min( ...kept );
				// Rows added just under a list are in its total: a range ending just above them takes them in.
				const top = Math.max( ...kept ) === join - 1 && lo < hi ? join + many - 1 : Math.max( ...kept );
				const from = [ ...a ];
				const end = [ ...b ];
				// Each end keeps its own $ and letter: a range written upside down stays upside down.
				from[ i ] = c2 === undefined ? kept[ 0 ] : a[ i ] <= b[ i ] ? low : top;
				end[ i ] = a[ i ] <= b[ i ] ? top : low;
				const name = ( at, dc, dr ) => dc + letter( at[ 0 ] ) + dr + ( at[ 1 ] + 1 );
				return c2 === undefined ? name( from, d1, d2 ) : name( from, d1, d2 ) + ':' + name( end, d3, d4 );
			} );
		} ) );
	}
	/**
	 * A row copied below its own: its formulas name the cells of the copy, as pasting one row lower does. The
	 * rows under the copy already moved down with it, so only the cells named up to the copied row move.
	 */
	function lower( r ) {
		rows()[ r ] = rows()[ r ].map( ( cell ) => ( isFormula( cell ) ? cell.replace( NAMED, ( all, d1, c1, d2, r1, d3, c2, d4, r2 ) => {
			const one = ( dc, col, dr, row ) => dc + col + dr + ( ! dr && Number( row ) <= r ? Number( row ) + 1 : Number( row ) );
			return c2 === undefined ? one( d1, c1, d2, r1 ) : one( d1, c1, d2, r1 ) + ':' + one( d3, c2, d4, r2 );
		} ) : cell ) );
	}
	/** The words of joined cells are in the first: when that one goes, they pass to the next. */
	function keepWords( axis, i ) {
		S.data.spans.forEach( ( [ y, x, tall, w ] ) => {
			const list = rows();
			if ( axis === 0 && y === i && tall > 1 ) {
				list[ i + 1 ][ x ] = list[ i ][ x ];
			} else if ( axis === 1 && x === i && w > 1 ) {
				list[ y ][ i + 1 ] = list[ y ][ i ];
			}
		} );
	}
	const added = ( at, n = 1 ) => ( i ) => ( i >= at ? i + n : i );
	const gone = ( at ) => ( i ) => ( i === at ? null : i > at ? i - 1 : i );
	const moved = ( from, to ) => ( i ) => ( i === from ? to : from < i && i <= to ? i - 1 : to <= i && i < from ? i + 1 : i );
	/** The colours in the grid, as they will be. */
	let dressed = '';
	/** Under each formula in the grid, what it gives; a formula that cannot be worked out says so. */
	function sums() {
		const got = S.sums || {};
		cells.forEach( ( row, r ) => row.forEach( ( el, c ) => {
			const td = el.parentNode;
			const is = isFormula( ( S.data.rows[ r ] || [] )[ c ] ) && ( r + ',' + c ) in got;
			const said = is ? got[ r + ',' + c ] : '';
			if ( is ) {
				td.dataset.result = said ? '= ' + said : t( 'This formula cannot be worked out' );
			} else {
				delete td.dataset.result;
			}
			td.classList.toggle( 'is-wrong', is && ! said );
		} ) );
	}
	function dress( all ) {
		const sign = JSON.stringify( [ S.data.paint, S.data.cols, S.data.accent, S.data.foot, S.data.headings ] );
		if ( ! all && sign === dressed ) {
			return;
		}
		dressed = sign;
		const how = new Map( S.data.paint.map( ( x ) => [ x[ 0 ] + ',' + x[ 1 ], x[ 2 ] ] ) );
		const last = rows().length - 1;
		scroller.querySelectorAll( '[data-head="col"]' ).forEach( ( b, c ) => b.classList.toggle( 'is-hid', ( ( S.data.cols[ c ] || {} ).hide || [] ).length > 0 ) );
		scroller.querySelectorAll( '[data-head="row"]' ).forEach( ( b, r ) => b.classList.toggle( 'is-hid', !! ( how.get( r + ',-1' ) || {} ).hide ) );
		cells.forEach( ( row, r ) => row.forEach( ( el, c ) => {
			const all2 = Object.assign( {}, how.get( '-1,' + c ), how.get( r + ',-1' ), how.get( r + ',' + c ) );
			const col = S.data.cols[ c ] || {};
			const place = all2.align || col.align || '';
			const td = el.parentNode;
			td.style.background = all2.bg || '';
			el.style.color = all2.ink || ( all2.bg ? ( 1.05 / ( lightOf( all2.bg ) + 0.05 ) >= 4.5 ? '#fff' : '#0a0a0a' ) : '' );
			el.style.textAlign = place;
			td.dataset.place = place;
			td.classList.toggle( 'is-star', !! col.star );
			td.classList.toggle( 'is-off', !! ( how.get( r + ',-1' ) || {} ).hide );
			td.classList.toggle( 'is-foot', !! S.data.foot && r === last );
			const sum = S.data.foot && r === last && col.total;
			sum ? ( el.dataset.hint = sum === 'sum' ? t( 'Total' ) : t( 'Average' ) ) : delete el.dataset.hint;
		} ) );
		sums();
	}
	function askStars( r, c ) {
		let n = 5;
		const row = h( 'div', { class: 'tsl-s-seg tsl-s-seg--fill', role: 'group', 'aria-label': t( 'Stars' ) } );
		const out = h( 'p', { class: 'tsl-t-stars', 'aria-hidden': 'true' } );
		const draw = () => {
			out.textContent = '★'.repeat( Math.floor( n ) ) + ( n % 1 ? '½' : '' ) + '☆'.repeat( 5 - Math.ceil( n ) );
			[ ...row.children ].forEach( ( b ) => b.setAttribute( 'aria-pressed', String( Number( b.dataset.n ) === n ) ) );
		};
		[ 1, 2, 3, 3.5, 4, 4.5, 5 ].forEach( ( x ) => row.append( h( 'button', { type: 'button', 'data-n': x, text: String( x ), onclick: () => {
			n = x;
			draw();
		} } ) ) );
		draw();
		ask( t( 'Stars' ), [ row, out ], () => setTimeout( () => {
			const text = rows()[ r ][ c ];
			const old = /[★☆½]{2,}/u;
			const next = old.test( text ) ? text.replace( old, out.textContent ) : ( text ? text + ' ' : '' ) + out.textContent;
			write( r, c, next, next.length );
		} ), t( 'Insert' ) );
	}
	/** A heading without its marks and icons, to name its column. */
	function bare( text ) {
		return text.replace( /\*\*/g, '' ).replace( /:([a-z]{3,8}):/g, ( m, k ) => ( D.icons && D.icons[ k ] ? '' : m ) ).trim();
	}
	/** An icon where the caret is: :phone: in the cell, drawn on the page. */
	function askIcon( r, c, [ s, e ] ) {
		const names = { phone: t( 'Telephone' ), mail: t( 'Email' ), pin: t( 'Location' ), clock: t( 'Time' ), calendar: t( 'Date' ), truck: t( 'Delivery' ), cart: t( 'Basket' ), card: t( 'Payment' ), gift: t( 'Gift' ), user: t( 'Person' ), globe: t( 'Website' ), wifi: t( 'Wi-Fi' ), parking: t( 'Parking' ), access: t( 'Step-free access' ), leaf: t( 'Natural' ), heart: t( 'Favourite' ), info: t( 'Information' ), warning: t( 'Warning' ) };
		const draw = ( path ) => {
			const wrap = document.createElement( 'span' );
			wrap.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + path + '"/></svg>';
			return wrap.firstChild;
		};
		let box = null;
		const grid = h( 'div', { class: 'tsl-t-icons', role: 'group', 'aria-label': t( 'Icon' ) }, Object.keys( D.icons || {} ).map( ( key ) => h( 'button', { type: 'button', title: names[ key ] || key, 'aria-label': names[ key ] || key, onclick: () => {
			box.close();
			const text = rows()[ r ][ c ];
			const made = ':' + key + ':' + ( text.slice( e ).startsWith( ' ' ) || ! text.slice( e ) ? '' : ' ' );
			setTimeout( () => write( r, c, text.slice( 0, s ) + made + text.slice( e ), s + made.length ) );
		} }, draw( D.icons[ key ] ) ) ) );
		box = ask( t( 'Icon' ), [ grid, h( 'p', { class: 'tsl-s-help', text: t( 'It takes the colour of the words around it.' ) } ) ] );
		grid.firstChild.focus();
	}
	/** A list of an add-on: a click puts its words where the caret was. */
	function askInsert( x, add ) {
		let box = null;
		const list = h( 'div', { class: 'tsl-t-picks', role: 'group', 'aria-label': x.name }, ( x.choices || [] ).map( ( o ) => h( 'button', { type: 'button', class: 'tsl-t-pick' + ( o.thumb ? ' has-thumb' : '' ), onclick: () => {
			box.close();
			add( o.text )();
		} }, o.thumb ? h( 'img', { src: o.thumb, alt: '', loading: 'lazy' } ) : null, h( 'b', { text: o.label } ), o.note ? h( 'span', { text: o.note } ) : null ) ) );
		box = ask( x.title || x.name, [ ( x.choices || [] ).length ? list : null, x.help ? h( 'p', { class: 'tsl-s-help', text: ( x.choices || [] ).length ? x.help : x.empty || x.help } ) : null ] );
		( list.firstChild || box.querySelector( 'button' ) )?.focus();
	}
	/** A shortcode of another plugin: it takes the whole cell. */
	function askCode( r, c ) {
		const was = rows()[ r ][ c ].trim();
		const input = h( 'input', { type: 'text', class: 'tsl-s-input tsl-t-code', id: 'tsl-t-code', maxlength: 600, value: /^\[.*\]$/s.test( was ) ? was : '', placeholder: '[add_to_cart id="12"]', spellcheck: 'false' } );
		ask( t( 'Shortcode' ), [
			h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-code', text: t( 'Shortcode' ) } ), input,
				h( 'p', { class: 'tsl-s-help', text: t( 'Of another plugin, such as the Buy button of a WooCommerce product. It fills the cell.' ) } ) ),
		], () => {
			const code = input.value.trim();
			if ( /^\[[A-Za-z0-9_-]{2,60}[\s\S]*\]$/.test( code ) ) {
				setTimeout( () => write( r, c, code, code.length ) );
			}
		}, t( 'Insert' ) );
		input.focus();
	}
	const LABELS = { green: '#16a34a', blue: '#2563eb', orange: '#ea580c', purple: '#9333ea', teal: '#0d9488', pink: '#db2777', amber: '#d97706', red: '#dc2626', grey: '#64748b' };
	function askLabel( r, c, [ s, e ] ) {
		const text = rows()[ r ][ c ];
		let hue = '';
		let words = text.slice( s, e ).replace( /[{}|]/g, '' );
		// On a label already there: that one is changed.
		for ( const m of text.matchAll( /\{\{(?:([a-z]{3,6})\|)?([^{}|\n]+)\}\}/g ) ) {
			if ( m.index <= s && m.index + m[ 0 ].length >= e ) {
				[ s, e, hue, words ] = [ m.index, m.index + m[ 0 ].length, LABELS[ m[ 1 ] ] ? m[ 1 ] : '', m[ 2 ] ];
			}
		}
		if ( ! words && ! /[{}|\n]/.test( text ) && ! ONE_PICTURE.test( text ) ) {
			[ s, e, words ] = [ 0, text.length, text.trim() ]; // the whole cell becomes the label
		}
		const input = h( 'input', { type: 'text', class: 'tsl-s-input', id: 'tsl-t-label', maxlength: 80, value: words } );
		const names = { '': t( 'Automatic' ), green: t( 'Green' ), blue: t( 'Blue' ), orange: t( 'Orange' ), purple: t( 'Purple' ), teal: t( 'Teal' ), pink: t( 'Pink' ), amber: t( 'Amber' ), red: t( 'Red' ), grey: t( 'Grey' ) };
		const dots = h( 'div', { class: 'tsl-t-hues', role: 'group', 'aria-label': t( 'Colour' ) }, Object.entries( names ).map( ( [ key, name ] ) => h( 'button', { type: 'button', 'data-hue': key, title: name, 'aria-label': name, style: key ? '--l:' + LABELS[ key ] : '', class: key ? '' : 'is-auto', onclick: () => {
			hue = key;
			draw();
		} } ) ) );
		const draw = () => [ ...dots.children ].forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.hue === hue ) ) );
		draw();
		ask( t( 'Label' ), [
			h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-label', text: t( 'Words' ) } ), input ),
			h( 'div', { class: 'tsl-s-field' }, h( 'span', { class: 'tsl-s-label', text: t( 'Colour' ) } ), dots, h( 'p', { class: 'tsl-s-help', text: t( 'Automatic: the same words always have the same colour.' ) } ) ),
		], () => {
			const label = input.value.replace( /[{}|\n]/g, '' ).trim();
			if ( label ) {
				const made = '{{' + ( hue ? hue + '|' : '' ) + label + '}}';
				setTimeout( () => write( r, c, text.slice( 0, s ) + made + text.slice( e ), s + made.length ) );
			}
		}, t( 'Insert' ) );
		input.focus();
	}

	const letGo = () => {
		const a = document.activeElement;
		return a && a.closest && a.closest( '.tsl-t-cell' );
	};
	function caret( el, start, end = start ) {
		const node = el.firstChild;
		const range = document.createRange();
		if ( isPicture( el ) ) {
			[ start, end ] = [ 0, el.textContent.length ]; // as one thing: writing takes its place
		}
		if ( node && node.nodeType === 3 ) {
			range.setStart( node, Math.min( start, node.length ) );
			range.setEnd( node, Math.min( end, node.length ) );
		} else {
			range.selectNodeContents( el );
		}
		const sel = window.getSelection();
		sel.removeAllRanges();
		sel.addRange( range );
	}
	/** Where the caret or the selection is in a cell. */
	function marks( el ) {
		const sel = window.getSelection();
		if ( ! sel.rangeCount || ! el.contains( sel.anchorNode ) ) {
			return [ el.textContent.length, el.textContent.length ];
		}
		const range = sel.getRangeAt( 0 );
		const before = range.cloneRange();
		before.selectNodeContents( el );
		before.setEnd( range.startContainer, range.startOffset );
		const start = before.toString().length;
		return [ start, start + range.toString().length ];
	}
	const cellAt = ( r, c ) => ( cells[ r ] || [] )[ c ];
	/* Pictures in the cells: they are seen as pictures, not as addresses. The cell keeps its text, under them. */
	const ONE_PICTURE = /^\s*!\[([^[\]]*)\]\(([^)\s]+)\)\s*$/;
	const isPicture = ( el ) => ONE_PICTURE.test( el.textContent );
	function showPictures( el ) {
		const td = el.parentNode;
		const layer = el.nextSibling;
		const text = el.textContent;
		const found = text.includes( '![' ) ? [ ...text.matchAll( PICTURES ) ] : [];
		td.classList.toggle( 'is-pic', found.length > 0 && isPicture( el ) );
		td.classList.toggle( 'has-pics', found.length > 0 );
		if ( ! found.length ) {
			if ( layer ) {
				layer.remove();
			}
			return;
		}
		if ( layer && layer.dataset.of === text ) {
			return;
		}
		const words = text.replace( PICTURES, '' ).trim();
		const next = h( 'div', { class: 'tsl-t-pics', 'aria-hidden': 'true', 'data-of': text }, found.map( ( m ) => pictureOf( m ) ), words ? h( 'span', { text: words } ) : null );
		layer ? layer.replaceWith( next ) : td.append( next );
	}
	/** The selection in a cell, to put something there: after a picture, never in the middle of it. */
	const spotIn = ( el ) => ( isPicture( el ) ? [ el.textContent.length, el.textContent.length ] : marks( el ) );
	function focusCell( r, c, all ) {
		const el = cellAt( ...seen( r, c ) );
		if ( el ) {
			el.focus();
			all ? caret( el, 0, el.textContent.length ) : caret( el, el.textContent.length );
			el.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
		}
	}
	function write( r, c, text, start, end ) {
		change( () => ( rows()[ r ][ c ] = text ) );
		const el = cellAt( r, c );
		el.textContent = text;
		showPictures( el );
		el.focus();
		caret( el, start, end );
	}
	const here = () => seen( Math.min( S.cell[ 0 ], rows().length - 1 ), Math.min( S.cell[ 1 ], wide() - 1 ) );
	function wrap( a, b ) {
		const [ r, c ] = here();
		const text = rows()[ r ][ c ];
		let [ s, e ] = marks( cellAt( r, c ) );
		if ( isPicture( cellAt( r, c ) ) ) {
			return;
		}
		if ( s === e ) {
			[ s, e ] = [ 0, text.length ]; // nothing chosen: the whole cell
		}
		const inner = text.slice( s, e );
		if ( inner.startsWith( a ) && inner.endsWith( b ) && inner.length > a.length + b.length ) {
			write( r, c, text.slice( 0, s ) + inner.slice( a.length, -b.length ) + text.slice( e ), s, e - a.length - b.length );
		} else {
			write( r, c, text.slice( 0, s ) + a + inner + b + text.slice( e ), s, e + a.length + b.length );
		}
	}
	function askLink( button ) {
		const [ r, c ] = here();
		const text = rows()[ r ][ c ];
		let [ s, e ] = spotIn( cellAt( r, c ) );
		// On a link already there: that one is changed.
		for ( const m of text.matchAll( /\[?\[([^\[\]]+)\]\(([^)\s]+)\)\]?/g ) ) {
			if ( m.index <= s && m.index + m[ 0 ].length >= e && text[ m.index - 1 ] !== '!' ) {
				[ s, e ] = [ m.index, m.index + m[ 0 ].length ];
				return form( m[ 1 ], m[ 2 ] );
			}
		}
		form( text.slice( s, e ).replace( /[[\]]/g, '' ), '' );
		function form( words, address ) {
			const w = h( 'input', { type: 'text', class: 'tsl-s-input', id: 'tsl-t-w', value: words, maxlength: 200 } );
			const u = h( 'input', { type: 'text', class: 'tsl-s-input', id: 'tsl-t-u', value: address, placeholder: 'https://', inputmode: 'url' } );
			ask( button ? t( 'Button' ) : t( 'Link' ), [
				h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-w', text: t( 'Words' ) } ), w ),
				h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-u', text: t( 'Address' ) } ), u, h( 'p', { class: 'tsl-s-help', text: t( 'A page, an email address or a telephone number.' ) } ) ),
			], () => {
				let to = u.value.trim().replace( /\s/g, '%20' ).replace( /\(/g, '%28' ).replace( /\)/g, '%29' );
				if ( ! to ) {
					return;
				}
				if ( /^[^@\/:]+@[^@\/]+\.\w+$/.test( to ) ) {
					to = 'mailto:' + to;
				} else if ( /^\+?[\d%.-]{6,}$/.test( to ) ) {
					to = 'tel:' + to.replace( /%20/g, '' );
				} else if ( ! /^([a-z]+:|[\/#?])/i.test( to ) ) {
					to = 'https://' + to;
				}
				const label = ( w.value.trim() || u.value.trim() ).replace( /[[\]]/g, '' );
				const made = button ? '[[' + label + '](' + to + ')]' : '[' + label + '](' + to + ')';
				requestAnimationFrame( () => write( r, c, text.slice( 0, s ) + made + text.slice( e ), s + made.length ) );
			} );
			( words ? u : w ).focus();
		}
	}
	/** A picture that is in the cell: its description, or another in its place. */
	function askPicture( r, c, m ) {
		const alt = h( 'input', { type: 'text', class: 'tsl-s-input', id: 'tsl-t-alt', maxlength: 200, value: m[ 1 ] } );
		const box = ask( t( 'Picture' ), [
			h( 'div', { class: 'tsl-t-picture' }, pictureOf( m ), btn( t( 'Change the picture' ), { onclick: () => {
				box.close();
				pickPicture( r, c );
			} }, 'picture' ) ),
			h( 'div', { class: 'tsl-s-field' }, h( 'label', { class: 'tsl-s-label', for: 'tsl-t-alt', text: t( 'Description' ) } ), alt, h( 'p', { class: 'tsl-s-help', text: t( 'For who cannot see it.' ) } ) ),
		], () => setTimeout( () => {
			const made = '![' + alt.value.replace( /[[\]\n]/g, '' ).trim() + '](' + m[ 2 ] + ')';
			write( r, c, made, made.length );
		} ) );
		alt.focus();
	}
	function addPicture() {
		const [ r, c ] = here();
		const m = ONE_PICTURE.exec( rows()[ r ][ c ] );
		m ? askPicture( r, c, m ) : pickPicture( r, c );
	}
	function pickPicture( r, c ) {
		const text = rows()[ r ][ c ];
		const [ s, e ] = ONE_PICTURE.test( text ) ? [ 0, text.length ] : marks( cellAt( r, c ) );
		const media = window.wp.media( { title: t( 'Picture' ), multiple: false, library: { type: 'image' }, button: { text: t( 'Choose' ) } } );
		media.on( 'select', () => {
			const a = media.state().get( 'selection' ).first().toJSON();
			const src = ( ( a.sizes && a.sizes.medium ) || a ).url.replace( /\(/g, '%28' ).replace( /\)/g, '%29' ).replace( /\s/g, '%20' );
			const made = '![' + ( a.alt || a.title || '' ).replace( /[[\]]/g, '' ) + '](' + src + ')';
			write( r, c, text.slice( 0, s ) + made + text.slice( e ), s + made.length );
		} );
		media.open();
	}

	const blank = () => ( { align: '', width: 0 } );
	/** Where a row added at the end goes: over the row that closes the table, if there is one. */
	const endRow = () => ( S.data.foot && rows().length > ( S.data.headings ? 2 : 1 ) ? rows().length - 1 : rows().length );
	function addRow( at ) {
		change( () => {
			rows().splice( at, 0, Array( wide() ).fill( '' ) );
			shift( 0, added( at ), true, at );
		} );
		focusCell( at, Math.min( S.cell[ 1 ], wide() - 1 ) );
	}
	function addCol( at ) {
		change( () => {
			rows().forEach( ( r ) => r.splice( at, 0, '' ) );
			S.data.cols.splice( at, 0, blank() );
			shift( 1, added( at ), true, at );
		} );
		focusCell( 0, at );
	}
	const move = ( list, from, to ) => list.splice( to, 0, list.splice( from, 1 )[ 0 ] );
	function moveRow( from, to ) {
		change( () => {
			move( rows(), from, to );
			shift( 0, moved( from, to ) );
		} );
		S.cell[ 0 ] = to;
		only( to, S.cell[ 1 ] );
		refresh( true );
		speak( t( 'Row %1$d is now row %2$d', from + 1, to + 1 ) );
	}
	function moveCol( from, to ) {
		change( () => {
			rows().forEach( ( r ) => move( r, from, to ) );
			move( S.data.cols, from, to );
			shift( 1, moved( from, to ) );
		} );
		S.cell[ 1 ] = to;
		only( S.cell[ 0 ], to );
		refresh( true );
		speak( t( 'Column %1$s is now column %2$s', letter( from ), letter( to ) ) );
	}
	/** A row out of sight on the site: it stays in the table, for who writes it and for the formulas. */
	function hideRow( r ) {
		change( () => {
			const at = S.data.paint.findIndex( ( x ) => x[ 0 ] === r && x[ 1 ] === -1 );
			const how = at < 0 ? {} : S.data.paint[ at ][ 2 ];
			how.hide ? delete how.hide : ( how.hide = true );
			if ( at < 0 ) {
				S.data.paint.push( [ r, -1, how ] );
			} else if ( ! Object.keys( how ).length ) {
				S.data.paint.splice( at, 1 );
			}
		} );
		speak( ( howOf( r, -1 ) || {} ).hide ? t( 'Row %d is hidden on the site.', r + 1 ) : t( 'Row %d is shown on the site.', r + 1 ) );
	}
	/** The rows between the headings and the last row of totals: the ones that are sorted. */
	const body = () => {
		const top = S.data.headings ? 1 : 0;
		const end = S.data.foot && rows().length > top + 1 ? rows().length - 1 : rows().length;
		return Array.from( { length: Math.max( 0, end - top ) }, ( x, i ) => top + i );
	};
	/** The rows in the order of a column, for good: numbers as numbers, words as a dictionary has them, empty cells last. */
	function sortBy( c, way ) {
		const list = body();
		if ( S.data.spans.some( ( x ) => x[ 2 ] > 1 && x[ 0 ] + x[ 2 ] > list[ 0 ] && x[ 0 ] <= list[ list.length - 1 ] ) ) {
			toast( t( 'Cells joined across rows cannot be sorted. Split them first.' ) );
			return;
		}
		const words = new Intl.Collator( undefined, { numeric: true, sensitivity: 'base' } );
		// What is read in the cell: the result of a formula, the words of a link or of a label, with no marks.
		const plain = ( r ) => String( isFormula( rows()[ r ][ c ] ) ? ( S.sums || {} )[ r + ',' + c ] ?? '' : rows()[ r ][ c ] ?? '' )
			.replace( /!\[([^\[\]]*)\]\([^)\s]+\)/g, '$1' ).replace( /\[([^\[\]]*)\]\([^)\s]+\)/g, '$1' ).replace( /\{\{(?:[^{}|]*\|)?([^{}|]*)\}\}/g, '$1' )
			.replace( /\*{1,2}([^*\n]+)\*{1,2}/g, '$1' ).replace( /<[^>]*>/g, '' ).trim();
		// Numbers, prices, dates and times as the page reads them (tsl-tables.js), when most of the column is that.
		const reads = window.customElements.get( 'tsl-tables' );
		const free = t( 'Free' ).toLowerCase();
		const found = list.map( ( r ) => [ r, plain( r ) ] ).filter( ( x ) => x[ 1 ] );
		const worth = new Map( found.map( ( [ r, x ] ) => [ r, reads && reads.amount ? reads.amount( x, D.point ) : null ] ).filter( ( x ) => x[ 1 ] !== null ) );
		const counts = worth.size > 0 && worth.size >= found.length * 0.6;
		const number = ( r, text ) => ( ! counts ? null : worth.has( r ) ? worth.get( r ) : [ 'free', free ].includes( text.toLowerCase() ) ? 0 : null );
		const order = [ ...list ].sort( ( a, b ) => {
			const x = plain( a );
			const y = plain( b );
			if ( ! x || ! y ) {
				return ! x && ! y ? a - b : ! x ? 1 : -1;
			}
			const nx = number( a, x );
			const ny = number( b, y );
			// In a column of numbers, words come after them.
			const d = nx !== null && ny !== null ? nx - ny : counts && ( nx === null ) !== ( ny === null ) ? ( nx === null ? 1 : -1 ) * way : words.compare( x, y );
			return d ? d * way : a - b;
		} );
		if ( order.every( ( r, i ) => r === list[ i ] ) ) {
			toast( way > 0 ? t( 'The rows are already from A to Z.' ) : t( 'The rows are already from Z to A.' ) );
			return;
		}
		const place = new Map( order.map( ( r, i ) => [ r, list[ i ] ] ) );
		change( () => {
			const was = rows().slice();
			order.forEach( ( r, i ) => ( rows()[ list[ i ] ] = was[ r ] ) );
			shift( 0, ( i ) => ( place.has( i ) ? place.get( i ) : i ) );
		} );
		refresh( true );
		toast( t( 'The rows are in the order of column %s.', letter( c ) ), undo );
	}
	function rowMenu( button, r ) {
		menuToggle( root, root, button, t( 'Row %d', r + 1 ), [
			[ t( 'Add a row above' ), 'up', () => addRow( r ) ],
			[ t( 'Add a row below' ), 'down', () => addRow( r + 1 ) ],
			[ t( 'Duplicate' ), 'copy', () => {
				change( () => {
					rows().splice( r + 1, 0, [ ...rows()[ r ] ] );
					shift( 0, added( r + 1 ), true, r + 1, [ r, r + 1 ] );
					lower( r + 1 );
					S.data.paint.filter( ( x ) => x[ 0 ] === r ).forEach( ( x ) => S.data.paint.push( [ r + 1, x[ 1 ], clone( x[ 2 ] ) ] ) );
					S.data.spans.filter( ( x ) => x[ 0 ] === r && x[ 2 ] === 1 ).forEach( ( x ) => S.data.spans.push( [ r + 1, x[ 1 ], 1, x[ 3 ] ] ) );
				} );
			} ],
			r > 0 && [ t( 'Move up' ), 'up', () => moveRow( r, r - 1 ) ],
			r < rows().length - 1 && [ t( 'Move down' ), 'down', () => moveRow( r, r + 1 ) ],
			! ( S.data.headings && r === 0 ) && rows().length > 1 && [ ( howOf( r, -1 ) || {} ).hide ? t( 'Show on the site' ) : t( 'Hide on the site' ), 'eye', () => hideRow( r ) ],
			rows().length > 1 && [ t( 'Delete the row' ), 'trash', () => {
				change( () => {
					keepWords( 0, r );
					rows().splice( r, 1 );
					shift( 0, gone( r ) );
				} );
			}, 'is-danger' ],
		] );
	}
	function colMenu( button, c ) {
		menuToggle( root, root, button, t( 'Column %s', letter( c ) ), [
			[ t( 'Add a column before' ), 'left', () => addCol( c ) ],
			[ t( 'Add a column after' ), 'right', () => addCol( c + 1 ) ],
			c > 0 && [ t( 'Move back' ), 'left', () => moveCol( c, c - 1 ) ],
			c < wide() - 1 && [ t( 'Move forward' ), 'right', () => moveCol( c, c + 1 ) ],
			body().length > 1 && [ t( 'Sort A to Z' ), 'down', () => sortBy( c, 1 ) ],
			body().length > 1 && [ t( 'Sort Z to A' ), 'up', () => sortBy( c, -1 ) ],
			wide() > 1 && [ t( 'Delete the column' ), 'trash', () => {
				change( () => {
					keepWords( 1, c );
					rows().forEach( ( r ) => r.splice( c, 1 ) );
					S.data.cols.splice( c, 1 );
					shift( 1, gone( c ) );
				} );
			}, 'is-danger' ],
		] );
	}
	/** The head of a row or of a column: a click opens its menu, dragging moves it. */
	function handle( button, kind, i, open ) {
		let dragged = false;
		button.addEventListener( 'click', () => {
			if ( ! dragged ) {
				choose( kind === 'col' ? 0 : i, kind === 'col' ? i : 0, kind );
				open( button, i );
			}
			dragged = false;
		} );
		button.addEventListener( 'pointerdown', ( e ) => {
			if ( e.button !== 0 || e.pointerType === 'touch' ) {
				return; // a finger scrolls; the menu has Move
			}
			const vertical = kind === 'row';
			const heads = [ ...scroller.querySelectorAll( '[data-head="' + kind + '"]' ) ];
			const from = vertical ? e.clientY : e.clientX;
			let to = i;
			dragged = false;
			const go = ( ev ) => {
				const at = vertical ? ev.clientY : ev.clientX;
				if ( ! dragged && Math.abs( at - from ) < 5 ) {
					return;
				}
				dragged = true;
				ev.preventDefault();
				sheet.classList.add( 'is-moving' );
				button.classList.add( 'is-held' );
				const p = scroller.getBoundingClientRect();
				if ( vertical ) {
					scroller.scrollTop += at < p.top + 40 ? -12 : at > p.bottom - 30 ? 12 : 0;
				} else {
					scroller.scrollLeft += at < p.left + 60 ? -12 : at > p.right - 30 ? 12 : 0;
				}
				to = heads.findIndex( ( x ) => {
					const b = x.getBoundingClientRect();
					return at < ( vertical ? b.bottom : b.right );
				} );
				to = to < 0 ? heads.length - 1 : to;
				heads.forEach( ( x, n ) => {
					x.classList.toggle( 'is-before', dragged && n === to && to < i );
					x.classList.toggle( 'is-after', dragged && n === to && to > i );
				} );
			};
			const end = ( keep ) => {
				document.removeEventListener( 'pointermove', go );
				document.removeEventListener( 'pointerup', up );
				document.removeEventListener( 'pointercancel', stop );
				sheet.classList.remove( 'is-moving' );
				heads.forEach( ( x ) => x.classList.remove( 'is-before', 'is-after', 'is-held' ) );
				if ( keep && dragged && to !== i ) {
					( vertical ? moveRow : moveCol )( i, to );
				}
			};
			const up = () => end( true );
			const stop = () => end( false );
			document.addEventListener( 'pointermove', go, { passive: false } );
			document.addEventListener( 'pointerup', up );
			document.addEventListener( 'pointercancel', stop );
		} );
		return button;
	}
	function choose( r, c, pick ) {
		S.cell = [ r, c ];
		S.pick = pick || 'cells';
		S.sel = pick === 'col' ? [ 0, c, rows().length - 1, c ] : pick === 'row' ? [ r, 0, r, wide() - 1 ] : [ r, c, r, c ];
		scroller.querySelectorAll( '[data-head]' ).forEach( ( b ) => b.classList.toggle( 'is-here', Number( b.dataset.i ) === ( b.dataset.head === 'row' ? r : c ) && b.dataset.head !== ( { col: 'row', row: 'col' } )[ pick ] ) );
		showChosen();
	}
	/** Cells copied from a spreadsheet: they go from this one on, and the table grows. */
	function paste( r, c, list ) {
		if ( fromSite() ) {
			speak( siteNote() );
			return;
		}
		change( () => {
			const all = rows();
			while ( all.length < r + list.length ) {
				all.push( Array( wide() ).fill( '' ) );
			}
			const more = c + list[ 0 ].length - wide();
			for ( let i = 0; i < more; i++ ) {
				all.forEach( ( row ) => row.push( '' ) );
				S.data.cols.push( blank() );
			}
			// Cells joined there are told apart.
			S.data.spans = S.data.spans.filter( ( x ) => x[ 0 ] >= r + list.length || x[ 0 ] + x[ 2 ] <= r || x[ 1 ] >= c + list[ 0 ].length || x[ 1 ] + x[ 3 ] <= c );
			list.forEach( ( row, y ) => row.forEach( ( cell, x ) => ( all[ r + y ][ c + x ] = cell ) ) );
		} );
		refresh( true );
		focusCell( r, c );
		speak( t( 'Pasted: %s', counted( list.length, list[ 0 ].length ) ) );
	}
	function keys( e, r, c ) {
		const el = e.currentTarget;
		const mod = e.metaKey || e.ctrlKey;
		if ( e.isComposing ) {
			return;
		}
		const span = spanAt( r, c ) || [ r, c, 1, 1 ];
		if ( e.shiftKey && ! mod && ! e.altKey && e.key.startsWith( 'Arrow' ) ) {
			const [ s, f ] = marks( el );
			const edge = many() || ( e.key === 'ArrowUp' || e.key === 'ArrowLeft' ? f === 0 : s === el.textContent.length );
			if ( edge ) {
				e.preventDefault();
				const b = box();
				const by = { ArrowUp: [ -1, 0 ], ArrowDown: [ 1, 0 ], ArrowLeft: [ 0, -1 ], ArrowRight: [ 0, 1 ] }[ e.key ];
				const now2 = S.pick === 'cells' ? [ S.sel[ 2 ], S.sel[ 3 ] ] : [ b.r2, b.c2 ];
				extend( Math.max( 0, Math.min( rows().length - 1, now2[ 0 ] + by[ 0 ] ) ), Math.max( 0, Math.min( wide() - 1, now2[ 1 ] + by[ 1 ] ) ) );
			}
			return;
		}
		if ( many() && ( e.key === 'Delete' || e.key === 'Backspace' ) ) {
			e.preventDefault();
			emptyChosen();
			return;
		}
		if ( many() && e.key === 'Escape' ) {
			e.preventDefault();
			choose( r, c );
			caret( el, el.textContent.length );
			return;
		}
		if ( many() && ! mod && e.key.length === 1 ) {
			choose( r, c ); // writing goes in the cell
			caret( el, 0, el.textContent.length );
		}
		if ( mod && e.key.toLowerCase() === 'b' ) {
			e.preventDefault();
			wrap( '**', '**' );
		} else if ( mod && e.key.toLowerCase() === 'k' ) {
			e.preventDefault();
			e.stopPropagation();
			askLink( false );
		} else if ( e.key === 'Enter' ) {
			e.preventDefault();
			if ( e.shiftKey || e.altKey ) {
				document.execCommand( 'insertLineBreak' );
			} else if ( r + span[ 2 ] < rows().length ) {
				focusCell( r + span[ 2 ], c );
			} else {
				addRow( endRow() );
			}
		} else if ( e.key === 'Tab' ) {
			let n = r * wide() + c + ( e.shiftKey ? -1 : 1 );
			while ( n > 0 && n < rows().length * wide() && ! cellAt( Math.floor( n / wide() ), n % wide() ) ) {
				n += e.shiftKey ? -1 : 1; // inside joined cells
			}
			if ( n >= 0 ) {
				e.preventDefault();
				if ( n >= rows().length * wide() ) {
					S.cell = [ r, 0 ];
					addRow( endRow() );
				} else {
					focusCell( Math.floor( n / wide() ), n % wide() );
				}
			}
		} else if ( e.key === 'Escape' ) {
			e.preventDefault();
			tabs.querySelector( '[aria-selected="true"]' ).focus();
		} else if ( ! mod && ! e.shiftKey && ! e.altKey && e.key.startsWith( 'Arrow' ) ) {
			const [ s, f ] = marks( el );
			const len = el.textContent.length;
			const one = ! el.textContent.includes( '\n' );
			const to = s !== f && ! ( s === 0 && f === len ) ? null
				: e.key === 'ArrowUp' && ( one || s === 0 ) ? [ r - 1, c ]
					: e.key === 'ArrowDown' && ( one || s === len ) ? [ r + span[ 2 ], c ]
						: e.key === 'ArrowLeft' && s === 0 ? [ r, c - 1 ]
							: e.key === 'ArrowRight' && f === len ? [ r, c + span[ 3 ] ] : null;
			if ( to && to[ 1 ] >= 0 && cellAt( ...seen( ...to ) ) ) {
				e.preventDefault();
				focusCell( ...to );
			}
		}
	}
	function emptyChosen() {
		const b = box();
		change( () => {
			for ( let r = b.r1; r <= b.r2; r++ ) {
				for ( let c = b.c1; c <= b.c2; c++ ) {
					rows()[ r ][ c ] = '';
				}
			}
		} );
		cells.forEach( ( row, r ) => row.forEach( ( el, c ) => {
			if ( el.textContent !== rows()[ r ][ c ] ) {
				el.textContent = rows()[ r ][ c ];
				showPictures( el );
			}
		} ) );
	}
	// Several cells are copied as a spreadsheet copies them.
	const copyChosen = ( e, cut ) => {
		if ( ! many() ) {
			return;
		}
		const b = box();
		const quote = ( x ) => ( /[\t\n"]/.test( x ) ? '"' + x.replace( /"/g, '""' ) + '"' : x );
		e.preventDefault();
		e.clipboardData.setData( 'text/plain', rows().slice( b.r1, b.r2 + 1 ).map( ( row ) => row.slice( b.c1, b.c2 + 1 ).map( quote ).join( '\t' ) ).join( '\n' ) );
		if ( cut ) {
			emptyChosen();
		}
	};
	scroller.addEventListener( 'copy', ( e ) => copyChosen( e ) );
	scroller.addEventListener( 'cut', ( e ) => copyChosen( e, true ) );
	/** Dragging over cells chooses them; Shift and a click, up to there. */
	scroller.addEventListener( 'pointerdown', ( e ) => {
		const td = e.target.closest( 'td[data-at]' );
		if ( ! td || e.button !== 0 || e.pointerType === 'touch' ) {
			return;
		}
		const [ r, c ] = td.dataset.at.split( ',' ).map( Number );
		if ( e.shiftKey && letGo() ) {
			e.preventDefault();
			extend( r, c );
			return;
		}
		if ( many() ) {
			choose( r, c ); // also when the cell has the caret already
		}
		const over = ( ev ) => {
			const at = document.elementFromPoint( ev.clientX, ev.clientY );
			const to = at && at.closest( 'td[data-at]' );
			if ( to && scroller.contains( to ) && ( to !== td || many() ) ) {
				sheet.classList.add( 'is-choosing' );
				if ( ! S.sel || S.sel[ 0 ] !== r || S.sel[ 1 ] !== c ) {
					only( r, c );
				}
				extend( ...to.dataset.at.split( ',' ).map( Number ) );
				const p = scroller.getBoundingClientRect();
				scroller.scrollTop += ev.clientY > p.bottom - 24 ? 12 : ev.clientY < p.top + 50 ? -12 : 0;
				scroller.scrollLeft += ev.clientX > p.right - 24 ? 12 : ev.clientX < p.left + 60 ? -12 : 0;
			}
		};
		const end = () => {
			document.removeEventListener( 'pointermove', over );
			document.removeEventListener( 'pointerup', end );
			document.removeEventListener( 'pointercancel', end );
			if ( sheet.classList.contains( 'is-choosing' ) ) {
				sheet.classList.remove( 'is-choosing' );
				window.getSelection().removeAllRanges();
				const first = cellAt( r, c );
				if ( first && document.activeElement !== first ) {
					const keep = S.sel;
					first.focus( { preventScroll: true } );
					S.sel = keep;
				}
				showChosen();
			}
		};
		document.addEventListener( 'pointermove', over );
		document.addEventListener( 'pointerup', end );
		document.addEventListener( 'pointercancel', end );
	} );
	let drawn = '';
	function drawGrid( all ) {
		const on = S.tab === 'data' && ! S.peek;
		S.grid = on;
		sheet.hidden = ! on;
		back2.hidden = S.tab !== 'data' || on;
		root.classList.toggle( 'has-sheet-open', on );
		fit();
		peekBtn.replaceChildren( icon( on ? 'eye' : 'data' ), on ? t( 'Preview' ) : t( 'Back to the cells' ) );
		( on ? bar2 : back2 ).append( peekBtn );
		if ( ! on ) {
			return;
		}
		const sign = rows().length + 'x' + wide() + S.data.headings + S.data.rowhead + JSON.stringify( S.data.spans ) + fromSite();
		if ( ! all && sign === drawn && cells.length ) {
			dress();
			return;
		}
		drawn = sign;
		const focused = letGo();
		const at = [ scroller.scrollTop, scroller.scrollLeft ];
		cells = [];
		const head = h( 'tr', {}, h( 'td', { class: 'tsl-t-corner' } ), rows()[ 0 ].map( ( x, c ) => h( 'td', { class: 'tsl-t-top' }, handle( h( 'button', { type: 'button', 'data-head': 'col', 'data-i': c, text: letter( c ), 'aria-label': t( 'Column %s', letter( c ) ), 'aria-haspopup': 'menu', 'aria-expanded': 'false' } ), 'col', c, colMenu ) ) ) );
		const body = rows().map( ( row, r ) => {
			cells[ r ] = [];
			return h( 'tr', {}, h( 'td', { class: 'tsl-t-side' }, handle( h( 'button', { type: 'button', 'data-head': 'row', 'data-i': r, text: String( r + 1 ), 'aria-label': t( 'Row %d', r + 1 ), 'aria-haspopup': 'menu', 'aria-expanded': 'false' } ), 'row', r, rowMenu ) ), row.map( ( text, c ) => {
				const span = spanAt( r, c );
				if ( span && ( span[ 0 ] !== r || span[ 1 ] !== c ) ) {
					return null;
				}
				// Rows an add-on brings from the site are written there, not here: they show, they cannot be typed in.
				const fixed = fromSite() && r >= ( S.data.headings ? 1 : 0 );
				const el = h( 'div', { class: 'tsl-t-cell' + ( fixed ? ' is-fixed' : '' ), contenteditable: fixed ? 'false' : 'plaintext-only', role: 'textbox', 'aria-multiline': 'true', 'aria-readonly': fixed ? 'true' : null, 'aria-label': letter( c ) + ( r + 1 ), text,
					oninput: () => {
						change( () => ( rows()[ r ][ c ] = el.innerText.replace( /\n$/, '' ) ), 'cell' + r + ',' + c );
						if ( el.nextSibling ) {
							showPictures( el );
						}
						if ( r === 0 ) {
							watchers.forEach( ( fn ) => fn() );
						}
					},
					onblur: () => showPictures( el ),
					onfocus: () => ( many() && S.sel[ 0 ] === r && S.sel[ 1 ] === c && S.pick === 'cells' ) || choose( r, c ),
					onkeydown: ( e ) => keys( e, r, c ),
					onpaste: ( e ) => {
						const copied = e.clipboardData.getData( 'text/plain' ).replace( /\r\n?/g, '\n' );
						e.preventDefault();
						if ( /[\t\n]/.test( copied.replace( /\n$/, '' ) ) ) {
							paste( r, c, readCells( copied, '\t' ) );
						} else {
							document.execCommand( 'insertText', false, copied.replace( /\n$/, '' ) );
						}
					},
				} );
				if ( ! fixed && el.contentEditable !== 'plaintext-only' ) {
					el.contentEditable = 'true';
				}
				cells[ r ][ c ] = el;
				return h( 'td', { class: ( S.data.headings && r === 0 ) || ( S.data.rowhead && c === 0 ) ? 'is-head' : '', 'data-at': r + ',' + c, colspan: span && span[ 3 ] > 1 ? span[ 3 ] : null, rowspan: span && span[ 2 ] > 1 ? span[ 2 ] : null, onclick: ( e ) => e.target !== el && ! many() && focusCell( r, c ), ondblclick: () => isPicture( el ) && addPicture() }, el );
			} ) );
		} );
		scroller.replaceChildren( h( 'table', { class: 'tsl-t-grid', role: 'presentation' }, h( 'tbody', {}, head, body ) ), emptyHint, exampleHint );
		scroller.scrollTop = at[ 0 ];
		scroller.scrollLeft = at[ 1 ];
		cells.forEach( ( row ) => row.forEach( showPictures ) );
		dress( true );
		S.cell = here();
		if ( focused ) {
			focusCell( ...S.cell );
		}
		choose( ...S.cell );
	}

	/* Use it ---------------------------------------------------------------------------- */
	function useTab() {
		const code = h( 'input', { type: 'text', class: 'tsl-s-input tsl-s-code', readonly: true, value: D.shortcode, 'aria-label': t( 'Shortcode' ), onfocus: ( e ) => e.target.select() } );
		const copy = btn( t( 'Copy' ), { onclick: async () => {
			try {
				await navigator.clipboard.writeText( D.shortcode );
			} catch ( e ) {
				code.select();
				document.execCommand( 'copy' );
			}
			copy.textContent = t( 'Copied' );
			speak( t( 'Copied' ) );
			setTimeout( () => ( copy.textContent = t( 'Copy' ) ), 1600 );
		} } );
		const create = btn( t( 'Create a page with this table' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: async () => {
			// The name it was born with would be the title of the page: visitors read it, so it is asked.
			if ( [ 'Main', t( 'New table' ) ].includes( S.name ) ) {
				const title = h( 'input', { type: 'text', class: 'tsl-s-input', maxlength: 60, 'aria-label': t( 'Title of the page' ) } );
				ask( t( 'Title of the page' ), [ title, h( 'p', { class: 'tsl-s-help', text: t( 'Visitors read it at the top. You can change it later.' ) } ) ], () => {
					if ( title.value.trim() ) {
						change( () => ( S.name = title.value.trim() ), 'name' );
						refresh();
						create.click();
					}
				}, t( 'Create the page' ) );
				title.focus();
				return;
			}
			create.disabled = true;
			// A table never published goes out with its page, or the page would be empty.
			if ( await flush( live ? {} : { publish: true } ) ) {
				try {
					const made = await api( { path: '/wp/v2/pages', method: 'POST', data: { title: S.name, status: 'draft', content: D.block } } );
					location.href = D.editUrl + made.id;
					return;
				} catch ( e ) {
					fail( e );
				}
			} else {
				toast( t( 'Not saved yet. Check the connection and try again.' ) );
			}
			create.disabled = false;
		} } );
		const back = btn( t( 'Back to the published version' ), { onclick: async () => {
			if ( ! await window.TaseloAsk( { title: t( 'Back to the published version?' ), text: t( 'The changes since the last Publish will be lost.' ), yes: t( 'Back to the published version' ), no: t( 'Cancel' ), danger: true } ) ) {
				return;
			}
			clearTimeout( saveTimer );
			while ( saving ) {
				await saving;
			}
			try {
				const r = await api( { path: D.path + '/discard', method: 'POST', data: { collection: D.collection } } );
				S.data = r.data;
				rev = r.rev;
				hasDraft = false;
				pending = false;
				clearTimeout( saveTimer );
				past.length = future.length = 0;
				now = snapshot();
				status( 'saved' );
				refresh( true );
				preview( 0 );
			} catch ( e ) {
				fail( e );
			}
		} } );
		watchers.push( () => ( back.hidden = ! hasDraft || ! live ) );
		// What an add-on gives to copy (a code for other sites, for example): shown when its option is on.
		const uses = ( D.uses || [] ).map( ( x ) => {
			const box = h( 'textarea', { class: 'tsl-s-input tsl-s-code', readonly: true, rows: x.rows || 3, 'aria-label': x.title, onfocus: ( e ) => e.target.select() } );
			box.value = x.code;
			const take = btn( t( 'Copy' ), { onclick: async () => {
				try {
					await navigator.clipboard.writeText( x.code );
				} catch ( e ) {
					box.select();
					document.execCommand( 'copy' );
				}
				take.textContent = t( 'Copied' );
				speak( t( 'Copied' ) );
				setTimeout( () => ( take.textContent = t( 'Copy' ) ), 1600 );
			} } );
			const on = h( 'div', { class: 'tsl-s-row tsl-s-row--code' }, box, take );
			const off = h( 'p', { class: 'tsl-s-help', text: x.off || '' } );
			const help = h( 'p', { class: 'tsl-s-help', text: x.help || '' } );
			watchers.push( () => {
				const yes = ! x.when || !! S.data[ x.when ];
				on.hidden = ! yes;
				help.hidden = ! yes || ! x.help;
				off.hidden = yes || ! x.off;
			} );
			return h( 'div', { class: 'tsl-s-plain' }, h( 'h3', { text: x.title } ), help, on, off );
		} );
		const bare = rows().flat().filter( ( x ) => /!\[\s*\]\(/.test( x ) ).length;
		const todo = [
			bare && t( 'Pictures without a description, for who cannot see them: %d.', bare ),
			S.data.headings && rows()[ 0 ].some( ( x, i ) => ! x.trim() && rows().some( ( r ) => r[ i ] ) ) && t( 'A column has no heading.' ),
		].filter( Boolean );
		return [
			h( 'div', { class: 'tsl-s-use' }, create, h( 'p', { class: 'tsl-s-help', text: t( 'A draft page opens in the editor. Nothing is published until you say so.' ) } ) ),
			h( 'h3', { text: t( 'In a page you already have' ) } ),
			h( 'p', { class: 'tsl-s-help', text: D.elementor ? t( 'Add the Taselo Tables block, or its widget in Elementor, and choose this table.' ) : t( 'Add the Taselo Tables block in the editor and choose this table.' ) } ),
			h( 'h3', { text: t( 'Shortcode' ) } ),
			h( 'div', { class: 'tsl-s-row tsl-s-row--code' }, code, copy ),
			...uses,
			todo.length ? h( 'div', { class: 'tsl-s-plain' }, h( 'h3', { text: t( 'To look at' ) } ), todo.map( ( text ) => h( 'p', { class: 'tsl-s-help', text } ) ) ) : null,
			h( 'div', { class: 'tsl-s-plain tsl-s-publishing' }, h( 'h3', { text: t( 'Publishing' ) } ), h( 'p', { class: 'tsl-s-help', text: t( 'Your site changes only when you choose Publish.' ) } ), back ),
			helpBox(),
		];
	}

	/* Rail ------------------------------------------------------------------------------- */
	const TABS = [ [ 'style', t( 'Design' ), styleTab ], [ 'data', t( 'Data' ), dataTab ], [ 'tools', t( 'Tools' ), toolsTab ], [ 'use', t( 'Use it' ), useTab ] ];
	const tabs = h( 'div', { class: 'tsl-s-tabs', role: 'tablist', 'aria-label': t( 'Settings' ) }, TABS.map( ( [ key, label ] ) => h( 'button', {
		type: 'button', role: 'tab', id: 'tsl-s-tab-' + key, 'aria-controls': 'tsl-s-panel', 'data-tab': key,
		onclick: () => {
			S.tab = key;
			S.peek = false;
			refresh( true );
			panel.scrollTop = 0;
		},
		onkeydown: ( e ) => {
			const by = { ArrowLeft: -1, ArrowRight: 1 }[ e.key ];
			if ( by ) {
				e.preventDefault();
				const list = [ ...tabs.children ];
				const next = list[ ( list.indexOf( e.currentTarget ) + by * ( document.dir === 'rtl' ? -1 : 1 ) + list.length ) % list.length ];
				next.focus();
				next.click();
			}
		},
	}, icon( key ), h( 'span', { text: label } ) ) ) );
	const panel = h( 'div', { class: 'tsl-s-panel', id: 'tsl-s-panel', role: 'tabpanel', tabindex: '0' } );

	/* Find a setting */
	// A layout is found by its name, by the name of a style of it, and by the name it had before 1.3.0.
	const NAMES = D.layouts.flatMap( ( l ) => [ l.label, l.style ] ).concat( 'scroll flip fold' ).filter( Boolean ).join( ' ' );
	// The layout of a tablet and of a phone: with the words of their rows, and only while each screen has its own.
	const places = D.options.map( ( c ) => ( { key: Object.values( LAYOUT ).includes( c.key ) ? 'layout' : c.key, label: { layout_tablet: t( 'Tablet' ), layout_phone: t( 'Phone' ) }[ c.key ] || c.label, panel: c.panel, words: plain( [ c.label, c.panel, c.help, Object.values( LAYOUT ).includes( c.key ) ? NAMES : '' ].join( ' ' ) ), tab: tabOf( c ), device: Object.keys( LAYOUT ).find( ( d ) => LAYOUT[ d ] === c.key ) } ) );
	// The settings of a row, in Data: found too; the row of the cell chosen, or the first under the headings.
	[ [ 'row_star', t( 'Make this row stand out' ) ], [ 'row_hide', t( 'Hide this row on the site' ) ] ].forEach( ( [ key, label ] ) => places.push( { key, label, panel: t( 'Row' ), words: plain( label + ' ' + t( 'Row' ) ), tab: 'data', row: true } ) );
	D.layouts.filter( ( l ) => l.picks ).forEach( ( l ) => places.push( { key: 'picks', label: t( 'What visitors see' ), panel: options.layout.panel, words: plain( [ t( 'What visitors see' ), l.label, ...l.picks.map( ( p ) => p.label ) ].join( ' ' ) ), tab: 'style' } ) );
	let results = [];
	let chosen = 0;
	const foundList = h( 'ul', { role: 'listbox', id: 'tsl-s-found', 'aria-label': t( 'Settings found' ) } );
	const foundNone = h( 'p', { class: 'tsl-s-help', text: t( 'No setting found.' ) } );
	const foundBox = h( 'div', { class: 'tsl-s-found', hidden: true, onpointerdown: ( e ) => e.preventDefault() }, foundList, foundNone );
	const point = ( i ) => {
		chosen = i;
		[ ...foundList.children ].forEach( ( li, n ) => li.setAttribute( 'aria-selected', String( n === i ) ) );
		foundList.children[ i ] ? settingInput.setAttribute( 'aria-activedescendant', 'tsl-s-found-' + i ) : settingInput.removeAttribute( 'aria-activedescendant' );
	};
	const showFound = ( on ) => {
		foundBox.hidden = ! on;
		settingInput.setAttribute( 'aria-expanded', String( on ) );
	};
	function drawFound( text ) {
		const words = plain( text ).split( /\s+/ ).filter( Boolean );
		results = places.filter( ( p ) => ( ! p.device || 'computer' === p.device || perScreen() ) && words.every( ( w ) => p.words.includes( w ) ) ).slice( 0, 12 );
		foundList.replaceChildren( ...results.map( ( p, i ) => h( 'li', { role: 'option', id: 'tsl-s-found-' + i, 'aria-selected': 'false', onclick: () => take( i ), onpointermove: () => chosen !== i && point( i ) }, h( 'b', { text: p.label } ), h( 'small', { text: [ ...new Set( [ TABS.find( ( x ) => x[ 0 ] === p.tab )[ 1 ], p.panel ] ) ].join( ' · ' ) } ) ) ) );
		foundList.hidden = ! results.length;
		foundNone.hidden = !! results.length;
		showFound( words.length > 0 );
		point( 0 );
	}
	function take( i ) {
		const p = results[ i ];
		if ( ! p ) {
			return;
		}
		settingInput.value = '';
		showFound( false );
		S.tab = p.tab;
		if ( p.device ) {
			device( p.device );
		}
		if ( p.row && ( S.pick === 'col' || ( S.data.headings && painting().r1 === 0 ) ) && rows().length > 1 ) {
			const r = S.data.headings && painting().r1 === 0 ? 1 : painting().r1;
			only( r, 0 );
			S.cell = [ r, 0 ];
		}
		refresh( true );
		const node = panel.querySelector( '[data-control="' + p.key + '"]' );
		if ( ! node || node.hidden ) {
			toast( t( 'This setting needs another one: another layout, the headings or a caption.' ) );
			return;
		}
		const box = node.closest( 'details' );
		if ( box ) {
			box.open = true;
		}
		node.scrollIntoView( { block: 'center' } );
		const field = node.querySelector( 'input, select, button' );
		if ( field ) {
			field.focus( { preventScroll: true } );
		}
		node.classList.add( 'is-found' );
		setTimeout( () => node.classList.remove( 'is-found' ), 2400 );
	}
	const settingFind = finder( t( 'Find a setting' ), drawFound, {
		role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': 'tsl-s-found',
		onblur: () => showFound( false ),
		onkeydown: ( e ) => {
			const by = { ArrowDown: 1, ArrowUp: -1 }[ e.key ];
			if ( by && results.length && ! foundBox.hidden ) {
				e.preventDefault();
				point( ( chosen + by + results.length ) % results.length );
			} else if ( e.key === 'Enter' && ! foundBox.hidden ) {
				e.preventDefault();
				take( chosen );
			} else if ( e.key === 'Escape' ) {
				e.target.value = '';
				showFound( false );
			}
		},
	} );
	const settingInput = settingFind.querySelector( 'input' );
	/* First steps ------------------------------------------------------------------------------------------
	   As in Gallery: four steps from a new table to a page that shows it, ticked by what has really been done.
	   They stay away once a table of the site is in a page, or when they are hidden. */
	const STEPS_KEY = 'taseloTablesSteps-' + D.user;
	const stepsKept = ( () => {
		try {
			return JSON.parse( store.get( STEPS_KEY ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	} )();
	const keepSteps = () => store.set( STEPS_KEY, JSON.stringify( stepsKept ) );
	const stepsHere = stepsKept[ D.collection ] || ( stepsKept[ D.collection ] = {} );
	const pagesOf = ( x ) => ( x && x.pages ) || [];
	const inAPage = ( D.tables || [] ).some( ( x ) => pagesOf( x ).length );
	const thisInAPage = pagesOf( ( D.tables || [] ).find( ( x ) => x.id === D.collection ) ).length > 0;
	let stepsOn = ! stepsKept.off && ! inAPage;
	const written = () => rows().flat().filter( ( x ) => String( x ).trim() ).length > 1;
	const firstRows = JSON.stringify( S.data.rows );
	/** The look of the table: everything in it but what is written, and what follows from it. */
	const looksLike = () => JSON.stringify( Object.entries( S.data ).filter( ( [ k ] ) => ! [ 'rows', 'cols', 'spans' ].includes( k ) ) );
	const firstLook = looksLike();
	let makePage = false; // Create the page, asked from the first steps
	if ( params.get( 'made' ) === 'example' ) {
		stepsHere.example = 1;
		keepSteps();
	}
	const STEPS = [
		{ key: 'write', label: stepsHere.example ? 'Make it yours' : 'Write the table', help: stepsHere.example ? 'Write your words over those of the example.' : 'Write in the cells, or paste them from a spreadsheet.', done: () => written() && ! stepsHere.example && ! exampleOf(), go: () => ( S.tab = 'data' ) },
		{ key: 'design', label: 'Choose how it looks', help: 'In Design, the layout, and a quick style if you like.', done: () => !! stepsHere.design, go: () => ( S.tab = 'style' ) },
		{ key: 'published', label: 'Publish', help: 'Your site changes when you choose Publish.', done: () => !! stepsHere.published, go: () => ( publishBtn.disabled ? null : publishBtn.click() ) },
		{ key: 'page', label: 'Put it in a page', help: 'We make a draft page with it, for you to check.', done: () => thisInAPage, go: ( now ) => {
			S.tab = 'use';
			makePage = !! now;
		} },
	];
	const stepsList = h( 'ol', { class: 'tsl-s-steps__list' } );
	const stepsCount = h( 'span', { class: 'tsl-s-steps__count' } );
	const stepsBar = h( 'span', { class: 'tsl-s-steps__bar', 'aria-hidden': 'true' }, h( 'span' ) );
	const stepsNext = h( 'div', { class: 'tsl-s-steps__next' } );
	const stepsMore = h( 'details', { class: 'tsl-s-steps__more' }, h( 'summary', {}, h( 'span', { text: t( 'All the steps' ) } ), icon( 'down' ) ), stepsList );
	const stepsBox = h( 'section', { class: 'tsl-s-steps', 'aria-label': t( 'First steps' ), hidden: true },
		h( 'div', { class: 'tsl-s-steps__head' }, h( 'strong', { text: t( 'First steps' ) } ), stepsCount, iconBtn( t( 'Hide the first steps' ), 'close', { class: 'tsl-s-icon tsl-s-steps__off', onclick: () => {
			stepsKept.off = true;
			keepSteps();
			stepsOn = false;
			refresh( true ); // Use it offers them again
			settingInput.focus();
			speak( t( 'The first steps are hidden. Use it shows them again.' ) );
		} } ) ),
		stepsBar, stepsNext, stepsMore );
	let stepsSign = '';
	/** A step taken: its tab opens, and the focus goes there (the first cell, for the first step). */
	function takeStep( step, now ) {
		if ( now && step.key === 'design' && S.tab === 'style' ) { // the look it has is fine
			stepsHere.design = 1;
			keepSteps();
			updateSteps();
			return;
		}
		step.go( now );
		S.peek = false;
		refresh( true );
		panel.scrollTop = 0;
		if ( step.key === 'write' ) {
			focusCell( 0, 0 );
			return;
		}
		if ( makePage ) {
			makePage = false;
			panel.querySelector( '.tsl-s-use .tsl-s-btn' ).click();
			return;
		}
		const at = step.key === 'page' ? panel.querySelector( '.tsl-s-use .tsl-s-btn' ) : tabs.querySelector( '[aria-selected="true"]' );
		if ( at && step.key !== 'published' ) {
			at.focus( { preventScroll: true } );
		}
	}
	function updateSteps() {
		// What has been done since: words of one's own, a look chosen and not only looked at; a version on the site.
		if ( stepsHere.example && JSON.stringify( S.data.rows ) !== firstRows ) {
			delete stepsHere.example;
			keepSteps();
		}
		if ( ! stepsHere.design && written() && looksLike() !== firstLook ) {
			stepsHere.design = 1;
			keepSteps();
		}
		if ( live && ! hasDraft && ! pending && written() && ! stepsHere.published ) {
			stepsHere.published = 1;
			keepSteps();
		}
		const done = STEPS.map( ( x ) => x.done() );
		const count = done.filter( Boolean ).length;
		const next = STEPS[ done.indexOf( false ) ];
		const sign = ( stepsOn ? 1 : 0 ) + done.join() + S.tab;
		if ( sign === stepsSign ) {
			return;
		}
		stepsSign = sign;
		stepsBox.hidden = ! stepsOn;
		if ( ! stepsOn ) {
			return;
		}
		stepsCount.textContent = t( '%1$d of %2$d', next ? STEPS.indexOf( next ) + 1 : count, STEPS.length ); // the step shown under it
		stepsBar.firstChild.style.width = ( 100 * count / STEPS.length ) + '%';
		stepsList.replaceChildren( ...STEPS.map( ( x, i ) => h( 'li', { class: done[ i ] ? 'is-done' : x === next ? 'is-next' : '' },
			h( 'button', { type: 'button', class: 'tsl-s-steps__step', onclick: () => takeStep( x ) }, h( 'span', { class: 'tsl-s-steps__tick', 'aria-hidden': 'true' }, done[ i ] ? icon( 'check' ) : String( i + 1 ) ), h( 'span', { text: t( x.label ) } ),
				done[ i ] ? h( 'span', { class: 'screen-reader-text', text: t( 'Done' ) } ) : null )
		) ) );
		const had = stepsBox.contains( document.activeElement ); // a step taken from here: the focus stays here
		stepsNext.replaceChildren( ...[ next ? h( 'p', {}, h( 'strong', { text: t( next.label ) } ), ' ', h( 'span', { class: 'tsl-s-help', text: t( next.help ) } ) ) : h( 'p', { text: t( 'Done: this table is in a page.' ) } ),
			next ? btn( t( next.key === 'published' ? 'Publish' : next.key === 'page' ? 'Create the page' : next.key === 'design' && S.tab === 'style' ? 'Keep this look' : 'Go there' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: () => takeStep( next, true ) } ) : null ].filter( Boolean ) ); // a null would be written as "null"
		if ( had && ! document.querySelector( 'dialog[open]' ) && document.activeElement === document.body ) {
			( stepsNext.querySelector( 'button' ) || stepsBox.querySelector( '.tsl-s-steps__off' ) ).focus( { preventScroll: true } );
		}
	}
	onStatus = updateSteps;
	waiting = () => stepsOn && live && ! inAPage;
	/** Once, for who opens a table for the first time: what the four steps are. */
	function welcome() {
		stepsKept.welcomed = true;
		keepSteps();
		const box = ask( t( 'Welcome to Taselo Tables' ), [
			h( 'p', { text: t( 'Four steps, and your table is on your site:' ) } ),
			h( 'ol', { class: 'tsl-s-welcome' }, STEPS.map( ( x ) => h( 'li', {}, h( 'strong', { text: t( x.label ) } ), h( 'span', { class: 'tsl-s-help', text: t( x.help ) } ) ) ) ),
			h( 'p', { class: 'tsl-s-help' }, t( 'The first steps stay at the top of the options, and tick themselves as you go.' ) + ' ', h( 'a', { href: 'https://taselo.com/docs/tables', target: '_blank', rel: 'noopener', text: t( 'Read the guide' ) } ) ),
		], null, t( stepsHere.example ? 'Start: make it yours' : 'Start: write the table' ) );
		box.classList.add( 'tsl-s-ask--welcome' );
		box.querySelector( '[type="submit"]' ).focus(); // the first thing to do, not the cross: no ring where nothing was pressed
		box.addEventListener( 'close', () => focusCell( 0, 0 ) );
		return box;
	}
	/** In Use it: the guide, and the steps again for who hid them. */
	function helpBox() {
		return h( 'div', { class: 'tsl-s-plain tsl-s-helpbox' },
			h( 'h3', { text: t( 'Help' ) } ),
			h( 'a', { class: 'tsl-s-link', href: 'https://taselo.com/docs/tables', target: '_blank', rel: 'noopener', text: t( 'Read the guide' ) } ),
			howTo.choice(),
			stepsOn ? null : btn( t( 'Show the first steps' ), { class: 'tsl-s-link', onclick: () => {
				stepsKept.off = false;
				keepSteps();
				stepsOn = true;
				updateSteps();
				refresh( true );
				stepsBox.querySelector( 'button' ).focus();
			} } )
		);
	}
	const rail = h( 'aside', { class: 'tsl-s-rail', id: 'tsl-s-rail' }, h( 'div', { class: 'tsl-s-settings', role: 'search' }, settingFind, foundBox, stepsBox ), tabs, panel );

	let built = '';
	function refresh( all ) {
		const sign = S.tab + S.styles.length;
		if ( all || sign !== built ) {
			built = sign;
			const at = panel.scrollTop;
			watchers = [];
			panel.replaceChildren( ...TABS.find( ( x ) => x[ 0 ] === S.tab )[ 2 ]().flat().filter( Boolean ) );
			panel.setAttribute( 'aria-labelledby', 'tsl-s-tab-' + S.tab );
			panel.scrollTop = at;
			tabs.querySelectorAll( 'button' ).forEach( ( b ) => {
				const on = b.dataset.tab === S.tab;
				b.setAttribute( 'aria-selected', String( on ) );
				b.tabIndex = on ? 0 : -1;
			} );
		}
		watchers.forEach( ( fn ) => fn() );
		drawGrid( all );
		emptyHint.hidden = ! isBlank();
		const example = exampleOf();
		exampleHint.hidden = ! example;
		if ( example ) {
			exampleSays.textContent = t( 'This is an example for %s: write your words over it.', groupOf( example.key ).label );
		}
		drawCheck();
		updateSteps();
		undoBtn.disabled = ! past.length;
		redoBtn.disabled = ! future.length;
		if ( document.activeElement !== nameInput ) {
			nameInput.value = S.name;
		}
	}
	document.addEventListener( 'keydown', ( e ) => {
		const inField = e.target.closest && e.target.closest( 'input:not([type="checkbox"], [type="range"], [type="color"]), textarea, dialog' );
		if ( ( e.metaKey || e.ctrlKey ) && ! e.altKey && ! inField && ! document.body.classList.contains( 'modal-open' ) ) {
			const key = e.key.toLowerCase();
			if ( key === 'z' || key === 'y' ) {
				e.preventDefault();
				( key === 'y' || e.shiftKey ? redo : undo )();
			}
		} else if ( e.key === '/' && ! inField && ! letGo() && ! P.acting && ! e.target.closest( 'select' ) ) {
			e.preventDefault();
			if ( root.classList.contains( 'is-alone' ) ) {
				showRail( true );
			}
			settingInput.focus();
		}
	} );

	/* Start ------------------------------------------------------------------------------ */
	root.replaceChildren( header, h( 'div', { class: 'tsl-s-body' }, stage, rail ), toasts );
	drawExpanded();
	P.railAsLeft();
	height();
	status( 'saved' );
	device( 'computer' );
	refresh( true );
	const isNew = params.get( 'made' );
	if ( isNew === 'cut' ) {
		toast( t( 'The file is in the table: %s.', counted( rows().length, wide() ) ) + ' ' + t( 'The rest was too long to fit.' ) );
	}
	if ( isNew === 'example' ) { // it is there to be seen, and the first steps are beside it: no window over it
		stepsKept.welcomed = true;
		keepSteps();
	}
	if ( params.has( 'made' ) ) {
		params.delete( 'made' );
		history.replaceState( null, '', location.pathname + '?' + params );
		focusCell( 0, 0 );
	}
	// A table with nothing of one's own in it yet: the guide of its layout, once the welcome is closed.
	const guideFirst = () => ( isBlank() || isNew === 'example' ) && howTo.chosen();
	if ( stepsOn && ! stepsKept.welcomed ) {
		welcome().addEventListener( 'close', guideFirst );
	} else {
		guideFirst();
	}
} )();

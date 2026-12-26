/**
 * Reads an Excel file (.xlsx) in the browser: nothing is sent anywhere, and no library is needed.
 *
 *   const book = await window.taseloXlsx( file );
 *   book.sheets             the names of the sheets that are seen
 *   await book.read( 0 )    { rows, spans, cut }  — cells as Excel shows them; hidden rows and columns are left out
 */
( function () {
	'use strict';

	const MOST = { rows: 2000, cols: 100, bytes: 80e6 };
	const all = ( node, name ) => [ ...node.getElementsByTagNameNS( '*', name ) ];
	const child = ( node, name ) => [ ...node.children ].find( ( x ) => x.localName === name );
	const lang = document.documentElement.lang || undefined;

	/* The file is a ZIP ------------------------------------------------------------------ */
	async function unzip( file ) {
		const data = new DataView( await file.arrayBuffer() );
		let end = data.byteLength - 22;
		while ( end >= 0 && data.getUint32( end, true ) !== 0x06054b50 ) {
			end--;
		}
		if ( end < 0 ) {
			throw new Error( 'not a zip' );
		}
		const entries = {};
		let at = data.getUint32( end + 16, true );
		for ( let i = data.getUint16( end + 10, true ); i > 0; i-- ) {
			const length = data.getUint16( at + 28, true );
			const name = new TextDecoder().decode( new Uint8Array( data.buffer, at + 46, length ) );
			entries[ name.replace( /^\//, '' ).toLowerCase() ] = { how: data.getUint16( at + 10, true ), size: data.getUint32( at + 20, true ), full: data.getUint32( at + 24, true ), from: data.getUint32( at + 42, true ) };
			at += 46 + length + data.getUint16( at + 30, true ) + data.getUint16( at + 32, true );
		}
		return async ( name ) => {
			const x = entries[ name.toLowerCase() ];
			if ( ! x ) {
				return null;
			}
			if ( x.full > MOST.bytes ) {
				throw new Error( 'too large' );
			}
			const start = x.from + 30 + data.getUint16( x.from + 26, true ) + data.getUint16( x.from + 28, true );
			const part = new Blob( [ new Uint8Array( data.buffer, start, x.size ) ] );
			const text = await ( x.how ? new Response( part.stream().pipeThrough( new DecompressionStream( 'deflate-raw' ) ) ) : part ).text();
			return new DOMParser().parseFromString( text, 'application/xml' );
		};
	}
	/** Where a file of the book points: id => address inside the ZIP, or on the web. */
	async function links( open, path ) {
		const cut = path.lastIndexOf( '/' );
		const doc = await open( path.slice( 0, cut + 1 ) + '_rels/' + path.slice( cut + 1 ) + '.rels' );
		const out = {};
		( doc ? all( doc, 'Relationship' ) : [] ).forEach( ( x ) => {
			const to = x.getAttribute( 'Target' ) || '';
			out[ x.getAttribute( 'Id' ) ] = { type: ( x.getAttribute( 'Type' ) || '' ).split( '/' ).pop(), to: x.getAttribute( 'TargetMode' ) === 'External' ? to : new URL( to, 'http://x/' + path ).pathname.slice( 1 ) };
		} );
		return out;
	}

	/* A number, as Excel shows it ---------------------------------------------------------- */
	const BUILT = { 1: '0', 2: '0.00', 3: '#,##0', 4: '#,##0.00', 5: '#,##0', 6: '#,##0', 7: '#,##0.00', 8: '#,##0.00', 9: '0%', 10: '0.00%', 14: 'date', 15: 'd-mmm-yy', 16: 'd-mmm', 17: 'mmm-yy', 18: 'h:mm AM/PM', 19: 'h:mm:ss AM/PM', 20: 'h:mm', 21: 'h:mm:ss', 22: 'date', 37: '#,##0', 38: '#,##0', 39: '#,##0.00', 40: '#,##0.00', 41: '#,##0', 42: '#,##0', 43: '#,##0.00', 44: '#,##0.00', 45: 'mm:ss', 46: '[h]:mm:ss', 47: 'mm:ss' };
	const bare = ( v ) => new Intl.NumberFormat( lang, { useGrouping: false, maximumFractionDigits: 10 } ).format( Number( v.toPrecision( 15 ) ) );
	/** The code without the words in it. */
	const codeOnly = ( code ) => code.replace( /"[^"]*"|\\.|[_*]./g, '' ).replace( /\[(?!h+\]|m+\]|s+\])[^\]]*\]/gi, '' );

	function dated( v, code, old ) {
		const day = v + ( old ? 1462 : v < 60 ? 1 : 0 ) - 25569;
		const d = new Date( Math.round( day * 86400 ) * 1000 );
		const word = ( how ) => new Intl.DateTimeFormat( lang, Object.assign( { timeZone: 'UTC' }, how ) ).format( d );
		if ( code === 'date' ) {
			return word( { day: 'numeric', month: 'numeric', year: 'numeric' } );
		}
		const two = ( n ) => String( n ).padStart( 2, '0' );
		const parts = code.match( /"[^"]*"|\\.|[_*].|\[[^\]]*\]|AM\/PM|A\/P|y+|m+|d+|h+|s+|./gi ) || [];
		const half = parts.some( ( p ) => /^A(M\/P)?\/?/i.test( p ) && /P/i.test( p ) && /^(AM\/PM|A\/P)$/i.test( p ) );
		const kind = parts.map( ( p ) => ( /^(y+|m+|d+|h+|s+)$/i.test( p ) ? p[ 0 ].toLowerCase() : /^\[[hms]+\]$/i.test( p ) ? p[ 1 ].toLowerCase() : '' ) );
		const total = Math.round( v * 86400 );
		return parts.map( ( p, i ) => {
			const n = p.length;
			if ( /^\[[hms]+\]$/i.test( p ) ) {
				return String( Math.floor( total / { h: 3600, m: 60, s: 1 }[ kind[ i ] ] ) );
			}
			if ( kind[ i ] === 'y' ) {
				return n > 2 ? d.getUTCFullYear() : two( d.getUTCFullYear() % 100 );
			}
			if ( kind[ i ] === 'd' ) {
				return n > 3 ? word( { weekday: 'long' } ) : n === 3 ? word( { weekday: 'short' } ) : n === 2 ? two( d.getUTCDate() ) : d.getUTCDate();
			}
			if ( kind[ i ] === 'h' ) {
				const hour = half ? d.getUTCHours() % 12 || 12 : d.getUTCHours();
				return n > 1 ? two( hour ) : hour;
			}
			if ( kind[ i ] === 's' ) {
				return n > 1 ? two( d.getUTCSeconds() ) : d.getUTCSeconds();
			}
			if ( kind[ i ] === 'm' ) {
				const before = kind.slice( 0, i ).filter( Boolean ).pop();
				const after = kind.slice( i + 1 ).find( Boolean );
				if ( n < 3 && ( before === 'h' || after === 's' ) ) {
					return n > 1 ? two( d.getUTCMinutes() ) : d.getUTCMinutes();
				}
				return n > 3 ? word( { month: 'long' } ) : n === 3 ? word( { month: 'short' } ) : n === 2 ? two( d.getUTCMonth() + 1 ) : d.getUTCMonth() + 1;
			}
			if ( /^(AM\/PM|A\/P)$/i.test( p ) ) {
				return d.getUTCHours() < 12 ? 'AM' : 'PM';
			}
			return p[ 0 ] === '"' ? p.slice( 1, -1 ) : p[ 0 ] === '\\' ? p[ 1 ] : /^[_*[]/.test( p ) ? '' : p;
		} ).join( '' ).trim();
	}

	function shown( v, code, old ) {
		if ( ! code || /^(general|@)$/i.test( code ) ) {
			return bare( v );
		}
		// One part for the numbers over zero, one for those under it, one for zero: an empty part shows nothing.
		const choices = [ '' ];
		( code.match( /(?:"[^"]*"|\\.|[^;"\\])+|;/g ) || [ code ] ).forEach( ( p ) => ( p === ';' ? choices.push( '' ) : ( choices[ choices.length - 1 ] += p ) ) );
		const negative = v < 0;
		let pick = choices[ 0 ];
		let minus = negative;
		if ( negative && choices.length > 1 ) {
			pick = choices[ 1 ];
			minus = false;
		} else if ( v === 0 && choices.length > 2 ) {
			pick = choices[ 2 ];
		}
		if ( pick === '' ) {
			return '';
		}
		if ( code === 'date' || ( /[ymdhs]/i.test( codeOnly( pick ) ) && ! /general/i.test( pick ) ) ) {
			return v < 0 ? bare( v ) : dated( v, pick, old );
		}
		if ( /general/i.test( pick ) ) {
			return bare( v );
		}
		// Words, then the number, then words.
		let out = '';
		let run = null;
		let odd = false;
		( pick.match( /"[^"]*"|\\.|[_*].|\[[^\]]*\]|[#0][#0?.,]*|./g ) || [] ).forEach( ( p ) => {
			if ( p[ 0 ] === '"' ) {
				out += p.slice( 1, -1 );
			} else if ( p[ 0 ] === '\\' ) {
				out += p[ 1 ];
			} else if ( p[ 0 ] === '[' ) {
				const sign = /^\[\$([^-\]]*)/.exec( p );
				out += sign ? sign[ 1 ] : '';
			} else if ( /^[#0]/.test( p ) ) {
				odd = odd || run !== null;
				run = p;
				out += '\u0001';
			} else if ( p === '/' || /^E$/i.test( p ) ) {
				odd = true;
			} else if ( ! /^([_*].|\?)$/.test( p ) ) {
				out += p;
			}
		} );
		if ( odd ) {
			return bare( v ); // a fraction, a telephone number: as it is
		}
		if ( run === null ) {
			return out.trim();
		}
		let n = Math.abs( v ) * ( codeOnly( pick ).includes( '%' ) ? 100 : 1 );
		const tail = /,+$/.exec( run );
		n /= tail ? 1000 ** tail[ 0 ].length : 1;
		run = run.replace( /,+$/, '' );
		const [ whole, part = '' ] = run.split( '.' );
		const number = new Intl.NumberFormat( lang, {
			useGrouping: whole.includes( ',' ) ? 'always' : false,
			minimumIntegerDigits: Math.min( 21, Math.max( 1, ( whole.match( /0/g ) || [] ).length ) ),
			minimumFractionDigits: Math.min( 10, ( part.match( /0/g ) || [] ).length ),
			maximumFractionDigits: Math.min( 10, part.length ),
		} ).format( Number( n.toPrecision( 15 ) ) );
		return ( minus ? '-' : '' ) + out.replace( '\u0001', number ).trim();
	}

	/* A sheet ------------------------------------------------------------------------------- */
	const words = ( node ) => all( node, 't' ).filter( ( x ) => x.parentNode.localName !== 'rPh' ).map( ( x ) => x.textContent ).join( '' ).replace( /_x000D_/g, '' ).replace( /\r\n?/g, '\n' );
	const placeOf = ( ref ) => {
		const m = /^\$?([A-Z]+)\$?(\d+)$/.exec( ref || '' );
		return m ? [ Number( m[ 2 ] ) - 1, [ ...m[ 1 ] ].reduce( ( n, ch ) => n * 26 + ch.charCodeAt( 0 ) - 64, 0 ) - 1 ] : null;
	};

	window.taseloXlsx = async function ( file ) {
		const open = await unzip( file );
		const root = Object.values( await links( open, '/' ) ).find( ( x ) => x.type === 'officeDocument' );
		const path = root ? root.to : 'xl/workbook.xml';
		const book = await open( path );
		if ( ! book ) {
			throw new Error( 'not a workbook' );
		}
		const rel = await links( open, path );
		const near = ( type ) => Object.values( rel ).find( ( x ) => x.type === type );
		const docOf = ( type ) => ( near( type ) ? open( near( type ).to ) : null );
		const old = all( book, 'workbookPr' ).some( ( x ) => /^(1|true)$/.test( x.getAttribute( 'date1904' ) || '' ) );
		const relId = ( x ) => [ ...x.attributes ].find( ( a ) => a.localName === 'id' && a.name !== 'id' );
		const sheets = all( book, 'sheet' ).filter( ( x ) => ! /hidden/i.test( x.getAttribute( 'state' ) || '' ) && relId( x ) && rel[ relId( x ).value ] && rel[ relId( x ).value ].type === 'worksheet' );
		const shared = await docOf( 'sharedStrings' );
		const texts = shared ? all( shared, 'si' ).map( words ) : [];
		const styles = await docOf( 'styles' );
		const custom = {};
		const formats = [];
		if ( styles ) {
			all( styles, 'numFmt' ).forEach( ( x ) => ( custom[ x.getAttribute( 'numFmtId' ) ] = x.getAttribute( 'formatCode' ) ) );
			all( styles, 'cellXfs' ).forEach( ( x ) => [ ...x.children ].forEach( ( y ) => {
				const id = y.getAttribute( 'numFmtId' ) || '0';
				formats.push( custom[ id ] || BUILT[ id ] || '' );
			} ) );
		}

		async function read( i ) {
			const at = rel[ relId( sheets[ i ] ).value ].to;
			const doc = await open( at );
			const web = await links( open, at );
			const hidden = new Set();
			all( doc, 'col' ).forEach( ( x ) => {
				if ( /^(1|true)$/.test( x.getAttribute( 'hidden' ) || '' ) ) {
					for ( let c = Number( x.getAttribute( 'min' ) ) - 1; c < Math.min( 16384, Number( x.getAttribute( 'max' ) ) ); c++ ) {
						hidden.add( c );
					}
				}
			} );
			const linked = {};
			all( doc, 'hyperlink' ).forEach( ( x ) => {
				const id = relId( x );
				if ( id && web[ id.value ] && /^(https?:\/\/|mailto:|tel:)[^\s()]+$/i.test( web[ id.value ].to ) ) {
					linked[ ( x.getAttribute( 'ref' ) || '' ).split( ':' )[ 0 ] ] = web[ id.value ].to;
				}
			} );
			const grid = new Map(); // row => ( column => words )
			let lastRow = -1;
			all( doc, 'row' ).forEach( ( row ) => {
				const r = row.getAttribute( 'r' ) ? Number( row.getAttribute( 'r' ) ) - 1 : lastRow + 1;
				lastRow = r;
				if ( /^(1|true)$/.test( row.getAttribute( 'hidden' ) || '' ) ) {
					return;
				}
				const line = new Map();
				let lastCol = -1;
				[ ...row.children ].forEach( ( cell ) => {
					const place = placeOf( cell.getAttribute( 'r' ) );
					const c = place ? place[ 1 ] : lastCol + 1;
					lastCol = c;
					if ( hidden.has( c ) ) {
						return;
					}
					const type = cell.getAttribute( 't' ) || 'n';
					const v = child( cell, 'v' );
					const raw = v ? v.textContent : '';
					let text = '';
					if ( type === 's' ) {
						text = texts[ Number( raw ) ] || '';
					} else if ( type === 'inlineStr' ) {
						text = words( cell );
					} else if ( type === 'b' ) {
						text = raw === '1' ? '✓' : '✗';
					} else if ( type === 'n' && raw !== '' && ! isNaN( Number( raw ) ) ) {
						text = shown( Number( raw ), formats[ Number( cell.getAttribute( 's' ) || 0 ) ] || '', old );
					} else if ( type !== 'e' && type !== 'n' ) {
						text = raw;
					}
					text = text.trim();
					const to = linked[ cell.getAttribute( 'r' ) ];
					if ( to && text && ! /[[\]\n]/.test( text ) ) {
						text = '[' + text + '](' + to + ')';
					}
					if ( text !== '' ) {
						line.set( c, text );
					}
				} );
				grid.set( r, line );
			} );
			// The table is where the words are: the empty edges go, and so do the hidden rows and columns.
			const full = [ ...grid ].filter( ( x ) => x[ 1 ].size );
			if ( ! full.length ) {
				return { rows: [], spans: [], cut: false };
			}
			const gone = new Set( all( doc, 'row' ).filter( ( x ) => /^(1|true)$/.test( x.getAttribute( 'hidden' ) || '' ) ).map( ( x ) => Number( x.getAttribute( 'r' ) ) - 1 ) );
			const ends = ( list ) => [ list.reduce( ( a, b ) => Math.min( a, b ) ), list.reduce( ( a, b ) => Math.max( a, b ) ) ];
			const [ r1, r2 ] = ends( full.map( ( x ) => x[ 0 ] ) );
			const [ c1, c2 ] = ends( full.flatMap( ( x ) => [ ...x[ 1 ].keys() ] ) );
			const range = ( a, b, without ) => Array.from( { length: b - a + 1 }, ( x, n ) => a + n ).filter( ( n ) => ! without.has( n ) );
			const keepR = range( r1, Math.min( r2, r1 + MOST.rows * 2 ), gone ).slice( 0, MOST.rows );
			const keepC = range( c1, Math.min( c2, c1 + MOST.cols * 4 ), hidden ).slice( 0, MOST.cols );
			const spans = [];
			all( doc, 'mergeCell' ).forEach( ( x ) => {
				const [ a, b ] = ( x.getAttribute( 'ref' ) || '' ).split( ':' ).map( placeOf );
				if ( a && b ) {
					const rs = keepR.map( ( r, n ) => [ r, n ] ).filter( ( y ) => y[ 0 ] >= a[ 0 ] && y[ 0 ] <= b[ 0 ] );
					const cs = keepC.map( ( c, n ) => [ c, n ] ).filter( ( y ) => y[ 0 ] >= a[ 1 ] && y[ 0 ] <= b[ 1 ] );
					if ( rs.length && cs.length && rs.length * cs.length > 1 ) {
						spans.push( [ rs[ 0 ][ 1 ], cs[ 0 ][ 1 ], rs.length, cs.length ] );
					}
				}
			} );
			return {
				rows: keepR.map( ( r ) => keepC.map( ( c ) => ( grid.get( r ) && grid.get( r ).get( c ) ) || '' ) ),
				spans,
				cut: keepR[ keepR.length - 1 ] < r2 || keepC[ keepC.length - 1 ] < c2,
			};
		}
		return { sheets: sheets.map( ( x ) => x.getAttribute( 'name' ) ), read };
	};
} )();

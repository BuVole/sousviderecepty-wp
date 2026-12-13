/**
 * Interaktivita receptu (WordPress Interactivity API):
 * přepočet porcí, časovače u kroků, režim vaření s rozsvíceným displejem (Screen Wake Lock API).
 */
import { store, getContext, getElement, withScope } from '@wordpress/interactivity';

/* SV-SCALE-START */
// Přepočet množství ingrediencí: zlomky (1/2, ½, „1 a 1/2“), rozsahy (2–3, 2 až 3), více čísel v textu
// („1 šálek / 240 ml“), zaokrouhlení podle jednotky a české tvary jednotek (1 lžíce → 5 lžic).
const SV_FRAC = { '½': 0.5, '¼': 0.25, '¾': 0.75, '⅓': 1 / 3, '⅔': 2 / 3, '⅛': 0.125 };
const SV_UNITS = [
	[ 'polévková lžíce', 'polévkové lžíce', 'polévkových lžic', 'polévkové lžíce', 'polévkové lžíce', 'polévkových lžic', 'polívkové lžíce' ],
	[ 'čajová lžička', 'čajové lžičky', 'čajových lžiček', 'čajové lžičky' ],
	[ 'kávová lžička', 'kávové lžičky', 'kávových lžiček', 'kávové lžičky' ],
	[ 'lžíce', 'lžíce', 'lžic', 'lžíce', 'lžící' ],
	[ 'lžička', 'lžičky', 'lžiček', 'lžičky' ],
	[ 'šálek', 'šálky', 'šálků', 'šálku' ],
	[ 'hrnek', 'hrnky', 'hrnků', 'hrnku' ],
	[ 'stroužek', 'stroužky', 'stroužků', 'stroužku' ],
	[ 'snítka', 'snítky', 'snítek', 'snítky' ],
	[ 'větvička', 'větvičky', 'větviček', 'větvičky' ],
	[ 'plátek', 'plátky', 'plátků', 'plátku' ],
	[ 'kus', 'kusy', 'kusů', 'kusu' ],
	[ 'lístek', 'lístky', 'lístků', 'lístku' ],
	[ 'list', 'listy', 'listů', 'listu' ],
	[ 'stonek', 'stonky', 'stonků', 'stonku' ],
	[ 'kulička', 'kuličky', 'kuliček', 'kuličky' ],
	[ 'proužek', 'proužky', 'proužků', 'proužku' ],
	[ 'svazek', 'svazky', 'svazků', 'svazku' ],
	[ 'plechovka', 'plechovky', 'plechovek', 'plechovky' ],
	[ 'lahev', 'lahve', 'lahví', 'lahve', 'láhev' ],
	[ 'řapík', 'řapíky', 'řapíků', 'řapíku' ],
	[ 'lusk', 'lusky', 'lusků', 'lusku' ],
	[ 'klas', 'klasy', 'klasů', 'klasu' ],
	[ 'hlávka', 'hlávky', 'hlávek', 'hlávky' ],
	[ 'hlavička', 'hlavičky', 'hlaviček', 'hlavičky' ],
	[ 'hlava', 'hlavy', 'hlav', 'hlavy' ],
	[ 'kousek', 'kousky', 'kousků', 'kousku' ],
	[ 'pár', 'páry', 'párů', 'páru' ],
	[ 'plát', 'pláty', 'plátů', 'plátu' ],
	[ 'kilogram', 'kilogramy', 'kilogramů', 'kilogramu' ],
	[ 'gram', 'gramy', 'gramů', 'gramu' ],
	[ 'mililitr', 'mililitry', 'mililitrů', 'mililitru' ],
	[ 'litr', 'litry', 'litrů', 'litru' ],
];
const SV_METRIC = /^(g|gramů|gramy|gramu|gram|kg|kilogram\w*|kilo|ml|mililitr\w*|l|litr\w*|litry|dl)(?![\p{L}])/u;
const SV_NOSCALE = /^\s*(cm|mm|%|°|oz|"|palc|-?palcov|dílnými)/u;
const SV_NUM = String.raw`(?:\d+\s+a\s+\d+\/\d+|\d+\s+\d+\/\d+|\d+\/\d+|\d*\s*[½¼¾⅓⅔⅛]|\d+(?:[.,]\d+)?)`;
const SV_QTY = new RegExp( `(${ SV_NUM })(?:(\\s*(?:-|–|až)\\s*)(${ SV_NUM }))?`, 'gu' );

function svVal( s, next ) {
	s = s.trim();
	let m;
	if ( ( m = s.match( /^(\d+)\s+(?:a\s+)?(\d+)\/(\d+)$/ ) ) ) return +m[ 1 ] + m[ 2 ] / m[ 3 ];
	if ( ( m = s.match( /^(\d+)\/(\d+)$/ ) ) ) return m[ 1 ] / m[ 2 ];
	if ( ( m = s.match( /^(\d*)\s*([½¼¾⅓⅔⅛])$/u ) ) ) return ( +m[ 1 ] || 0 ) + SV_FRAC[ m[ 2 ] ];
	// „1.4 šálku“ = ¼ šálku (zlomek poškozený při importu); jen u šálků a lžic
	if ( ( m = s.match( /^(\d)\.(\d)$/ ) ) && +m[ 1 ] < +m[ 2 ] && /^\s*(šál|hrn|lžič|lžic|lží|čajov|polévk)/u.test( next ) ) return m[ 1 ] / m[ 2 ];
	return parseFloat( s.replace( ',', '.' ) );
}
function svFmtMetric( v, unit ) {
	if ( /^(kg|kilo|l$|litr|dl)/u.test( unit ) ) v = Math.round( v * 100 ) / 100;
	else if ( v >= 100 ) v = Math.round( v / 5 ) * 5;
	else if ( v >= 10 ) v = Math.round( v );
	else if ( v >= 1 ) v = Math.round( v * 10 ) / 10;
	else v = Math.round( v * 100 ) / 100;
	return String( v ).replace( '.', ',' );
}
function svFmtFrac( v ) {
	if ( v >= 10 ) return String( Math.round( v ) );
	let whole = Math.floor( v ), f = v - whole, best = 0, sym = '';
	for ( const [ s, x ] of [ [ '', 0 ], [ '⅛', 0.125 ], [ '¼', 0.25 ], [ '⅓', 1 / 3 ], [ '½', 0.5 ], [ '⅔', 2 / 3 ], [ '¾', 0.75 ], [ '', 1 ] ] ) {
		if ( Math.abs( f - x ) < Math.abs( f - best ) ) { best = x; sym = s; }
	}
	if ( best === 1 ) { whole++; sym = ''; }
	if ( ! whole && ! sym ) sym = '⅛';
	return whole ? ( sym ? whole + ' ' + sym : String( whole ) ) : sym;
}
function svShown( s ) {
	const m = s.match( /^(\d+)?\s*([½¼¾⅓⅔⅛])?$/u );
	if ( m && ( m[ 1 ] || m[ 2 ] ) ) return ( +m[ 1 ] || 0 ) + ( m[ 2 ] ? SV_FRAC[ m[ 2 ] ] : 0 );
	return parseFloat( s.replace( ',', '.' ) );
}
function svForm( v ) {
	if ( Math.abs( v - Math.round( v ) ) > 1e-9 ) return 3;
	return v === 1 ? 0 : v >= 2 && v <= 4 ? 1 : 2;
}
const SV_FORMS = SV_UNITS.flatMap( ( forms ) => forms.map( ( f ) => [ f, forms ] ) ).sort( ( x, y ) => y[ 0 ].length - x[ 0 ].length );
// Vrátí [nový text jednotky, počet spotřebovaných znaků] nebo null.
function svInflect( after, v ) {
	const pad = after.match( /^\s*/ )[ 0 ];
	const low = after.slice( pad.length ).toLowerCase();
	for ( const [ f, forms ] of SV_FORMS ) {
		if ( low.startsWith( f ) && ! /\p{L}/u.test( low.charAt( f.length ) ) ) {
			return [ pad + forms[ svForm( v ) ], pad.length + f.length ];
		}
	}
	return null;
}
function svScale( text, k ) {
	if ( ! text || k === 1 ) return text;
	const stop = text.search( /\b(každ[ýáé]|cca\s+\d+\s*(?:cm|mm))/u );
	const head = stop > 0 ? text.slice( 0, stop ) : text;
	const tail = stop > 0 ? text.slice( stop ) : '';
	let out = '', last = 0, m, unitDone = false;
	SV_QTY.lastIndex = 0;
	while ( ( m = SV_QTY.exec( head ) ) ) {
		if ( ! /\d|[½¼¾⅓⅔⅛]/u.test( m[ 1 ] ) ) continue;
		const after = head.slice( m.index + m[ 0 ].length );
		const prev = head.slice( 0, m.index );
		if ( SV_NOSCALE.test( after ) || /[\p{L}\d]$|oz\/$/u.test( prev ) ) continue;
		const a = svVal( m[ 1 ], after ) * k;
		const b = m[ 3 ] ? svVal( m[ 3 ], after ) * k : null;
		if ( ! isFinite( a ) ) continue;
		const unit = after.replace( /^\s+/, '' );
		const metric = SV_METRIC.test( unit );
		const fmt = ( x ) => ( metric ? svFmtMetric( x, unit ) : svFmtFrac( x ) );
		const fa = fmt( a ), fb = b !== null ? fmt( b ) : null;
		out += head.slice( last, m.index ) + fa + ( fb !== null ? m[ 2 ] + fb : '' );
		last = m.index + m[ 0 ].length;
		const inf = svInflect( after, svShown( fb !== null ? fb : fa ) );
		if ( inf ) {
			out += inf[ 0 ];
			last += inf[ 1 ];
		}
		unitDone = true;
	}
	return unitDone ? out + head.slice( last ) + tail : text;
}
/* SV-SCALE-END */

const num = ( n ) => ( Math.round( n * 10 ) / 10 ).toString().replace( '.', ',' );
const clock = ( s ) => Math.floor( s / 3600 ) + ':' + String( Math.floor( ( s % 3600 ) / 60 ) ).padStart( 2, '0' ) + ':' + String( s % 60 ).padStart( 2, '0' );
const timers = new Map();
let wakeLock = null;
let cookOpener = null; // prvek, na který se po zavření režimu vaření vrátí fokus
const cookFocusables = () => [ ...document.querySelectorAll( '.sv-cook button:not([disabled])' ) ].filter( ( b ) => b.offsetParent !== null );

const { state, actions } = store( 'sousvide/recipe', {
	state: {
		get amount() {
			const c = getContext();
			return svScale( c.t, c.base ? c.servings / c.base : 1 );
		},
		get timerLabel() {
			const c = getContext();
			if ( c.done ) return '✓ hotovo';
			if ( ! c.running && c.left === c.secs ) return '⏱ ' + c.label;
			return ( c.running ? '⏸ ' : '▶ ' ) + clock( c.left );
		},
		get isCurrent() {
			const c = getContext();
			return c.step === c.i;
		},
		get isFirst() {
			return getContext().step === 0;
		},
		get nextLabel() {
			const c = getContext();
			return c.step >= c.steps - 1 ? 'Dobrou chuť ✓' : 'Další krok →';
		},
		get lockLabel() {
			const c = getContext();
			if ( c.lockOk === true ) return '☀ Displej zůstane rozsvícený';
			if ( c.lockOk === false ) return 'Tento prohlížeč neumí držet displej rozsvícený';
			return '';
		},
		get copyLabel() {
			return getContext().copied ? '✓ Zkopírováno' : 'Kopírovat nákupní seznam';
		},
	},
	actions: {
		more() {
			getContext().servings++;
		},
		less() {
			const c = getContext();
			if ( c.servings > 1 ) c.servings--;
		},
		toggleTimer() {
			const c = getContext();
			if ( c.done ) {
				c.done = false;
				c.left = c.secs;
				return;
			}
			if ( c.running ) {
				clearInterval( timers.get( c.id ) );
				c.running = false;
				return;
			}
			c.running = true;
			timers.set( c.id, setInterval( withScope( () => {
				c.left--;
				if ( c.left <= 0 ) {
					clearInterval( timers.get( c.id ) );
					c.running = false;
					c.done = true;
					navigator.vibrate?.( [ 300, 150, 300 ] );
				}
			} ), 1000 ) );
		},
		*openCook() {
			const c = getContext();
			cookOpener = document.activeElement;
			c.step = 0;
			c.cook = true;
			document.documentElement.style.overflow = 'hidden';
			setTimeout( () => document.querySelector( '.sv-cook .sv-cook-top button' )?.focus(), 0 );
			try {
				wakeLock = yield navigator.wakeLock.request( 'screen' );
				c.lockOk = true;
			} catch ( e ) {
				c.lockOk = false;
			}
		},
		closeCook() {
			const c = getContext();
			c.cook = false;
			document.documentElement.style.overflow = '';
			wakeLock?.release();
			wakeLock = null;
			cookOpener?.focus?.();
			cookOpener = null;
		},
		next() {
			const c = getContext();
			if ( c.step < c.steps - 1 ) c.step++;
			else actions.closeCook();
		},
		prev() {
			const c = getContext();
			if ( c.step > 0 ) c.step--;
		},
		onKey( event ) {
			const c = getContext();
			if ( ! c.cook ) return;
			if ( event.key === 'ArrowRight' ) actions.next();
			if ( event.key === 'ArrowLeft' ) actions.prev();
			if ( event.key === 'Escape' ) actions.closeCook();
			if ( event.key === 'Tab' ) {
				// Fokus zůstává uvnitř dialogu.
				const f = cookFocusables();
				if ( ! f.length ) return;
				const i = f.indexOf( document.activeElement );
				if ( event.shiftKey && i <= 0 ) {
					event.preventDefault();
					f[ f.length - 1 ].focus();
				} else if ( ! event.shiftKey && ( i === -1 || i === f.length - 1 ) ) {
					event.preventDefault();
					f[ 0 ].focus();
				}
			}
		},
		print() {
			window.print();
		},
		*share() {
			const data = { title: document.title, url: location.href.split( '#' )[ 0 ] };
			try {
				if ( navigator.share ) yield navigator.share( data );
				else yield navigator.clipboard.writeText( data.url );
			} catch ( e ) {}
		},
		*like() {
			// Srdíčko: přidat / odebrat. Stránka je v cache, proto vrácený počet přepíše ten zobrazený.
			const c = getContext();
			const action = c.liked ? 'unvote' : 'vote';
			c.liked = ! c.liked;
			c.likes += c.liked ? 1 : -1;
			try {
				const res = yield fetch( c.likeUrl + '?action=' + action, { method: 'POST', credentials: 'same-origin' } );
				const data = yield res.json();
				if ( typeof data.count === 'number' ) {
					c.likes = data.count;
					c.liked = !! data.liked;
				}
			} catch ( e ) {}
		},
		*copyList() {
			const c = getContext();
			const { ref } = getElement();
			const lines = [ ...ref.closest( '.sv-ing' ).querySelectorAll( 'li' ) ].map( ( li ) =>
				li.classList.contains( 'sep' ) ? '\n' + li.textContent.trim().toUpperCase() : '☐ ' + li.innerText.replace( /\s+/g, ' ' ).trim()
			);
			try {
				yield navigator.clipboard.writeText( document.title + '\n' + lines.join( '\n' ) );
				c.copied = true;
				setTimeout( withScope( () => ( c.copied = false ) ), 2500 );
			} catch ( e ) {}
		},
	},
	callbacks: {
		initLike() {
			const c = getContext();
			c.liked = document.cookie.split( '; ' ).some( ( x ) => x.startsWith( 'osetin_vote_' + c.likeId + '=' ) );
		},
		watchBody() {
			const c = getContext();
			const body = document.getElementById( 'postup' );
			if ( ! body || ! ( 'IntersectionObserver' in window ) ) return;
			const io = new IntersectionObserver( withScope( ( [ e ] ) => {
				c.bodyVisible = e.isIntersecting || e.boundingClientRect.top < 0;
			} ) );
			io.observe( body );
			return () => io.disconnect();
		},
	},
} );

document.addEventListener( 'visibilitychange', async () => {
	// Wake Lock se po přepnutí aplikace uvolní – při návratu ho obnovíme.
	if ( wakeLock !== null && document.visibilityState === 'visible' ) {
		try {
			wakeLock = await navigator.wakeLock.request( 'screen' );
		} catch ( e ) {}
	}
} );

/**
 * Interaktivita receptu (WordPress Interactivity API):
 * přepočet porcí, časovače u kroků, režim vaření s rozsvíceným displejem (Screen Wake Lock API).
 */
import { store, getContext, getElement, withScope } from '@wordpress/interactivity';

const num = ( n ) => ( Math.round( n * 10 ) / 10 ).toString().replace( '.', ',' );
const clock = ( s ) => Math.floor( s / 3600 ) + ':' + String( Math.floor( ( s % 3600 ) / 60 ) ).padStart( 2, '0' ) + ':' + String( s % 60 ).padStart( 2, '0' );
const timers = new Map();
let wakeLock = null;

const { state, actions } = store( 'sousvide/recipe', {
	state: {
		get amount() {
			const c = getContext();
			const k = c.base ? c.servings / c.base : 1;
			return num( c.a * k ) + ( c.b !== null && c.b !== undefined ? '–' + num( c.b * k ) : '' ) + c.rest;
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
			c.step = 0;
			c.cook = true;
			document.documentElement.style.overflow = 'hidden';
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

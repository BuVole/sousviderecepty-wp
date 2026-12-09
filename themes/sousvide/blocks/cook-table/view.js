/** Tabulka teplot a časů: filtrování a řazení řádků vykreslených na serveru. */
import { store, getContext, getElement } from '@wordpress/interactivity';

const norm = ( s ) => s.normalize( 'NFD' ).replace( /\p{M}/gu, '' ).toLowerCase().trim();

const match = ( r, c ) =>
	( c.cat < 0 || r.c === c.cat ) &&
	( ! c.deg || r.d === c.deg ) &&
	( ! c.star || r.st ) &&
	( ! c.temp || ( c.temp >= r.t0 - 1 && c.temp <= r.t1 + 1 ) ) &&
	( ! c.q || norm( c.q ).split( /\s+/ ).every( ( w ) => r.s.includes( w ) ) );

const { state } = store( 'sousvide/cook-table', {
	state: {
		get visible() {
			const c = getContext();
			return match( state.rows[ c.i ], c );
		},
		get order() {
			const c = getContext();
			return String( c.o[ c.sort ] );
		},
		get count() {
			const c = getContext();
			return state.rows.filter( ( r ) => match( r, c ) ).length;
		},
		get filtered() {
			const c = getContext();
			return !! ( c.q || c.cat >= 0 || c.deg || c.star || c.temp );
		},
		get catOn() {
			const c = getContext();
			return c.cat === c.v;
		},
		get degOff() {
			// Stupeň propečení, který ve vybrané kategorii nemá žádnou položku (zelenina, vejce, dezerty).
			const c = getContext();
			return ! state.rows.some( ( r ) => ( c.cat < 0 || r.c === c.cat ) && r.d === c.v );
		},
		get degOn() {
			const c = getContext();
			return c.deg === c.v;
		},
		get tip() {
			const c = getContext();
			return c.cat >= 0 ? state.tips[ c.cat ] : '';
		},
		get tempLabel() {
			const t = getContext().temp;
			return t ? t + ' °C' : 'jakoukoli teplotu';
		},
	},
	actions: {
		setQuery() {
			getContext().q = getElement().ref.value;
		},
		setCat() {
			const c = getContext();
			c.cat = c.v;
			// Filtry, se kterými by kategorie zůstala prázdná, se zruší (např. Medium u zeleniny).
			const any = () => state.rows.some( ( r ) => match( r, c ) );
			if ( ! any() && c.deg ) c.deg = '';
			if ( ! any() && c.temp ) {
				c.temp = 0;
				const t = document.getElementById( 'sv-ct-t' );
				if ( t ) t.value = 40;
			}
			if ( ! any() && c.star ) c.star = false;
		},
		setDeg() {
			const c = getContext();
			c.deg = c.deg === c.v ? '' : c.v;
		},
		toggleStar() {
			const c = getContext();
			c.star = ! c.star;
		},
		setTemp() {
			const v = parseInt( getElement().ref.value, 10 );
			getContext().temp = v > 40 ? v : 0;
		},
		clearTemp() {
			getContext().temp = 0;
			const r = document.getElementById( 'sv-ct-t' );
			if ( r ) r.value = 40;
		},
		setSort() {
			getContext().sort = getElement().ref.value;
		},
		reset() {
			const c = getContext();
			Object.assign( c, { q: '', cat: -1, deg: '', star: false, temp: 0 } );
			const root = getElement().ref.closest( '.sv-ct' );
			root.querySelector( 'input[type=search]' ).value = '';
			root.querySelector( '#sv-ct-t' ).value = 40;
		},
	},
} );

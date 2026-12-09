/** Hlavička: rozbalovací panel Recepty, mobilní menu, přepínač světlý / tmavý režim. */
import { store, getContext, getElement } from '@wordpress/interactivity';

const hover = matchMedia( '(hover: hover) and (pointer: fine)' );
let closeTimer;

store( 'sousvide/nav', {
	actions: {
		toggleMega() {
			const c = getContext();
			c.mega = ! c.mega;
		},
		hoverOpen() {
			if ( ! hover.matches ) return;
			clearTimeout( closeTimer );
			getContext().mega = true;
		},
		hoverClose() {
			if ( ! hover.matches ) return;
			const c = getContext();
			closeTimer = setTimeout( () => ( c.mega = false ), 180 );
		},
		toggleDrawer() {
			const c = getContext();
			c.drawer = ! c.drawer;
			document.documentElement.classList.toggle( 'sv-drawer-open', c.drawer );
		},
		onKey( e ) {
			if ( e.key !== 'Escape' ) return;
			const c = getContext();
			c.mega = false;
			c.drawer = false;
			document.documentElement.classList.remove( 'sv-drawer-open' );
		},
		outside( e ) {
			const { ref } = getElement();
			if ( ! ref.contains( e.target ) ) getContext().mega = false;
		},
		toggleTheme() {
			const d = document.documentElement;
			const cur = d.dataset.theme || ( matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light' );
			const next = cur === 'dark' ? 'light' : 'dark';
			d.dataset.theme = next;
			try {
				localStorage.setItem( 'sv-theme', next );
			} catch ( err ) {}
		},
	},
} );

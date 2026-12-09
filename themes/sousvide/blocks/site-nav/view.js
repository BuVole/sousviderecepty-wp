/** Hlavička: rozbalovací panel Recepty, mobilní menu, přepínač světlý / tmavý režim. */
import { store, getContext, getElement } from '@wordpress/interactivity';

const hover = matchMedia( '(hover: hover) and (pointer: fine)' );
let closeTimer;
let hoverOpenedAt = 0;

store( 'sousvide/nav', {
	actions: {
		toggleMega() {
			const c = getContext();
			// Myš už panel otevřela najetím – klik ho nesmí hned zase zavřít.
			if ( c.mega && hover.matches && Date.now() - hoverOpenedAt < 600 ) return;
			c.mega = ! c.mega;
		},
		hoverOpen() {
			if ( ! hover.matches ) return;
			clearTimeout( closeTimer );
			const c = getContext();
			if ( ! c.mega ) hoverOpenedAt = Date.now();
			c.mega = true;
		},
		hoverClose() {
			if ( ! hover.matches ) return;
			const c = getContext();
			closeTimer = setTimeout( () => ( c.mega = false ), 180 );
		},
		searchBtn( e ) {
			// Prázdné pole: tlačítko lupy jen otevře/zaměří hledání, neodesílá.
			const i = e.target.closest( 'form' ).querySelector( 'input' );
			if ( ! i.value.trim() ) {
				e.preventDefault();
				i.focus();
			}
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

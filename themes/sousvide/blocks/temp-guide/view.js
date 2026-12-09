import { store, getContext, getElement } from '@wordpress/interactivity';

store( 'sousvide/temp-guide', {
	state: {
		get tempLabel() {
			return String( getContext().temp ).replace( '.', ',' );
		},
		get band() {
			const c = getContext();
			return c.bands.find( ( b ) => c.temp >= b.from && c.temp < b.to ) || c.bands[ c.bands.length - 1 ];
		},
		get listUrl() {
			const c = getContext();
			const u = new URL( c.archive, location.href );
			u.searchParams.set( 'teplota', Math.ceil( c.temp ) );
			return u.toString();
		},
	},
	actions: {
		setTemp() {
			const { ref } = getElement();
			getContext().temp = parseFloat( ref.value );
		},
	},
} );

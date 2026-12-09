import { store, getContext } from '@wordpress/interactivity';

store( 'sousvide/related', {
	state: {
		get isActive() {
			const c = getContext();
			return c.tab === c.i;
		},
	},
	actions: {
		select() {
			const c = getContext();
			c.tab = c.i;
		},
	},
} );

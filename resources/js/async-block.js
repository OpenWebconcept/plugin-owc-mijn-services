/**
 * Plain fetch on purpose: @wordpress/api-fetch adds '_locale=user' to every request, which makes
 * the blocks render their editor placeholder.
 */
( () => {
	// Longer than the usual 60 second limit of a web server.
	const TIMEOUT = 90000;
	const LOADED_EVENT = 'owcms:content-loaded';

	const init = () => {
		document
			.querySelectorAll( '.js-owc-async-block' )
			.forEach( ( block ) => {
				block
					.querySelector( 'button' )
					?.addEventListener( 'click', () => retry( block ) );

				load( block );
			} );
	};

	const retry = ( block ) => {
		// The button is about to be hidden, which would drop the keyboard focus.
		block.tabIndex = -1;
		block.focus();

		load( block );
	};

	const load = async ( block ) => {
		const stopMessages = cycleMessages( block );

		showState( block, 'loading' );

		try {
			const response = await request( block );

			if ( 401 === response.status ) {
				showState( block, 'expired' );

				return;
			}

			showContent( block, await parse( response ) );
		} catch {
			showState( block, 'error' );
		} finally {
			stopMessages();
		}
	};

	const cycleMessages = ( block ) => {
		const messages = [ ...block.querySelectorAll( '[data-after]' ) ];

		const timers = messages.map( ( message ) =>
			setTimeout( () => {
				messages.forEach( ( other ) => {
					other.hidden = other !== message;
				} );
			}, message.dataset.after * 1000 )
		);

		return () => timers.forEach( clearTimeout );
	};

	const showState = ( block, state ) => {
		block.setAttribute( 'aria-busy', String( 'loading' === state ) );

		block.querySelectorAll( '[data-state]' ).forEach( ( element ) => {
			element.hidden = element.dataset.state !== state;
		} );
	};

	const request = async ( block ) => {
		const controller = new AbortController();
		const timer = setTimeout( () => controller.abort(), TIMEOUT );

		try {
			return await fetch( block.dataset.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: block.dataset.body,
				signal: controller.signal,
			} );
		} finally {
			clearTimeout( timer );
		}
	};

	const parse = async ( response ) => {
		const data = response.ok ? await response.json() : {};

		if ( 'string' !== typeof data.html ) {
			throw new Error( `Unexpected response (${ response.status })` );
		}

		return data;
	};

	// The placeholder is removed, so the theme styles the content as it does without this script.
	const showContent = ( block, { html, title = '' } ) => {
		const hadFocus = block.contains( document.activeElement );

		block.innerHTML = html;
		block.dispatchEvent(
			new CustomEvent( LOADED_EVENT, {
				bubbles: true,
				detail: { title },
			} )
		);

		const elements = [ ...block.children ];

		block.replaceWith( ...block.childNodes );
		reveal( elements );

		if ( hadFocus && elements.length ) {
			elements[ 0 ].tabIndex = -1;
			elements[ 0 ].focus();
		}
	};

	// Animated from here and not with a class, so the markup stays untouched.
	const reveal = ( elements ) => {
		elements.forEach( ( element ) =>
			element.animate?.(
				{ opacity: [ 0, 1 ] },
				{ duration: 200, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' }
			)
		);
	};

	if ( 'loading' === document.readyState ) {
		// Not sooner: the scripts that listen for the event have to be there first.
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();

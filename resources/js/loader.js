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
			.querySelectorAll( '.js-owc-mijn-services-loader' )
			.forEach( ( loader ) => {
				loader
					.querySelector( '.js-owc-mijn-services-loader-retry' )
					?.addEventListener( 'click', () => retry( loader ) );

				load( loader );
			} );
	};

	const retry = ( loader ) => {
		// The button is about to be hidden, which would drop the keyboard focus.
		loader.tabIndex = -1;
		loader.focus();

		load( loader );
	};

	const load = async ( loader ) => {
		const stopMessages = cycleMessages( loader );

		showState( loader, 'loading' );

		try {
			const response = await request( loader );

			if ( 401 === response.status ) {
				showState( loader, 'expired' );

				return;
			}

			showContent( loader, await parse( response ) );
		} catch {
			showState( loader, 'error' );
		} finally {
			stopMessages();
		}
	};

	const cycleMessages = ( loader ) => {
		const messages = [
			...loader.querySelectorAll( '[data-after-seconds]' ),
		];

		const timers = messages.map( ( message ) =>
			setTimeout( () => {
				messages.forEach( ( other ) => {
					other.hidden = other !== message;
				} );
			}, message.dataset.afterSeconds * 1000 )
		);

		return () => timers.forEach( clearTimeout );
	};

	const showState = ( loader, state ) => {
		loader.setAttribute( 'aria-busy', String( 'loading' === state ) );

		loader.querySelectorAll( '[data-state]' ).forEach( ( element ) => {
			element.hidden = element.dataset.state !== state;
		} );
	};

	const request = async ( loader ) => {
		const controller = new AbortController();
		const timer = setTimeout( () => controller.abort(), TIMEOUT );

		try {
			return await fetch( loader.dataset.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: loader.dataset.body,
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
	const showContent = ( loader, { html, title = '' } ) => {
		const hadFocus = loader.contains( document.activeElement );

		loader.innerHTML = html;
		loader.dispatchEvent(
			new CustomEvent( LOADED_EVENT, {
				bubbles: true,
				detail: { title },
			} )
		);

		const elements = [ ...loader.children ];

		loader.replaceWith( ...loader.childNodes );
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

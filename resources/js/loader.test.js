const PLACEHOLDER = `
	<main>
		<div class="js-owc-mijn-services-loader" data-endpoint="/wp-json/owc-mijn-services/v1/zaak" data-body='{"config":"signed"}'>
			<div data-state="loading" hidden>
				<p data-after-seconds="0">Loading</p>
				<p data-after-seconds="3" hidden>Slow</p>
				<p data-after-seconds="10" hidden>Very slow</p>
			</div>
			<div data-state="error" hidden><button class="js-owc-mijn-services-loader-retry" type="button">Retry</button></div>
			<div data-state="expired" hidden>Expired</div>
		</div>
	</main>`;

const response = ( status, body ) => ( {
	ok: status >= 200 && status < 300,
	status,
	json: async () => body,
} );

const visible = () =>
	[ ...document.querySelectorAll( '[data-state]:not([hidden])' ) ].map(
		( element ) => element.dataset.state
	);

const message = () =>
	document.querySelector( '[data-after-seconds]:not([hidden])' ).textContent;

const start = ( fetch ) => {
	document.body.innerHTML = PLACEHOLDER;
	global.fetch = fetch;

	jest.isolateModules( () => require( './loader' ) );
};

beforeEach( () => jest.useFakeTimers() );

describe( 'loader', () => {
	it( 'changes the message while the request is pending', async () => {
		start( jest.fn( () => new Promise( () => {} ) ) );
		await jest.advanceTimersByTimeAsync( 0 );

		expect( visible() ).toEqual( [ 'loading' ] );
		expect( message() ).toBe( 'Loading' );

		await jest.advanceTimersByTimeAsync( 3000 );
		expect( message() ).toBe( 'Slow' );

		await jest.advanceTimersByTimeAsync( 7000 );
		expect( message() ).toBe( 'Very slow' );
	} );

	it( 'sends the body as is, without the query args api-fetch would add', async () => {
		const fetch = jest.fn( () => new Promise( () => {} ) );

		start( fetch );
		await jest.advanceTimersByTimeAsync( 0 );

		expect( fetch ).toHaveBeenCalledWith(
			'/wp-json/owc-mijn-services/v1/zaak',
			expect.objectContaining( {
				method: 'POST',
				body: '{"config":"signed"}',
			} )
		);
	} );

	it( 'replaces the placeholder with the content and passes the title in the event', async () => {
		const loaded = jest.fn( ( event ) => ( {
			title: event.detail.title,
			html: event.target.innerHTML,
		} ) );

		const animate = jest.fn();

		Element.prototype.animate = animate;
		document.addEventListener( 'owcms:content-loaded', loaded, {
			once: true,
		} );
		start(
			jest.fn( async () =>
				response( 200, {
					html: '<h1>Zaak</h1><p>Details</p>',
					title: 'Zaak',
				} )
			)
		);
		await jest.advanceTimersByTimeAsync( 0 );

		expect( loaded.mock.results[ 0 ].value ).toEqual( {
			title: 'Zaak',
			html: '<h1>Zaak</h1><p>Details</p>',
		} );
		expect( document.querySelector( 'main' ).innerHTML.trim() ).toBe(
			'<h1>Zaak</h1><p>Details</p>'
		);
		expect( animate ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'shows the error with a retry button, also after the time-out', async () => {
		const fetch = jest
			.fn()
			.mockImplementationOnce( async () => response( 500, {} ) )
			.mockImplementationOnce(
				( url, { signal } ) =>
					new Promise( ( resolve, reject ) =>
						signal.addEventListener( 'abort', () =>
							reject( new Error( 'aborted' ) )
						)
					)
			)
			.mockImplementationOnce( async () =>
				response( 200, { html: '<p>Zaken</p>' } )
			);

		start( fetch );
		await jest.advanceTimersByTimeAsync( 0 );
		expect( visible() ).toEqual( [ 'error' ] );

		document.querySelector( 'button' ).click();
		await jest.advanceTimersByTimeAsync( 89000 );
		expect( visible() ).toEqual( [ 'loading' ] );

		await jest.advanceTimersByTimeAsync( 1000 );
		expect( visible() ).toEqual( [ 'error' ] );

		document.querySelector( 'button' ).click();
		await jest.advanceTimersByTimeAsync( 0 );
		expect( document.querySelector( 'main' ).textContent.trim() ).toBe(
			'Zaken'
		);
		// The button that had the focus is gone, so the content gets it.
		expect( document.activeElement.textContent ).toBe( 'Zaken' );
	} );

	it( 'keeps the time-out running while the body is read', async () => {
		start(
			jest.fn( async ( url, { signal } ) => ( {
				...response( 200 ),
				json: () =>
					new Promise( ( resolve, reject ) =>
						signal.addEventListener( 'abort', () =>
							reject( new Error( 'aborted' ) )
						)
					),
			} ) )
		);
		await jest.advanceTimersByTimeAsync( 89000 );
		expect( visible() ).toEqual( [ 'loading' ] );

		await jest.advanceTimersByTimeAsync( 1000 );
		expect( visible() ).toEqual( [ 'error' ] );
	} );

	it( 'asks to reload on a 400 or 401, and treats a 200 without html as an error', async () => {
		for ( const status of [ 400, 401 ] ) {
			start( jest.fn( async () => response( status, {} ) ) );
			await jest.advanceTimersByTimeAsync( 0 );
			expect( visible() ).toEqual( [ 'expired' ] );
		}

		start( jest.fn( async () => response( 200, {} ) ) );
		await jest.advanceTimersByTimeAsync( 0 );
		expect( visible() ).toEqual( [ 'error' ] );
	} );
} );

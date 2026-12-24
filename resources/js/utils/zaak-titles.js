const STORAGE_KEY = 'owcms:zaak-titles';

export const rememberTitles = ( cards ) => {
	const titles = read();

	cards.forEach( ( { href, title } ) => {
		if ( href && title ) {
			titles[ pathOf( href ) ] = title;
		}
	} );

	write( titles );
};

export const recallTitle = () => read()[ pathOf( window.location.href ) ] ?? '';

// Session storage throws when the browser blocks it.
const read = () => {
	try {
		return JSON.parse( sessionStorage.getItem( STORAGE_KEY ) ) ?? {};
	} catch {
		return {};
	}
};

const write = ( titles ) => {
	try {
		sessionStorage.setItem( STORAGE_KEY, JSON.stringify( titles ) );
	} catch {}
};

const pathOf = ( href ) =>
	new URL( href, window.location.href ).pathname.replace( /\/+$/, '' );

import { recallTitle, rememberTitles } from './zaak-titles';

const visit = ( path ) => window.history.pushState( {}, '', path );

describe( 'zaak titles', () => {
	beforeEach( () => {
		sessionStorage.clear();
		visit( '/zaak/Z2026-000412/rxmission/' );
	} );

	it( 'recalls the title of the zaak that is open, whatever the trailing slash', () => {
		rememberTitles( [
			{
				href: 'http://localhost/zaak/Z2026-000412/rxmission',
				title: 'Omgevingsvergunning dakkapel',
			},
			{ href: '/zaak/Z2026-000398/rxmission/', title: 'Melding sloop' },
		] );

		expect( recallTitle() ).toBe( 'Omgevingsvergunning dakkapel' );
	} );

	it( 'keeps the titles of an earlier overview', () => {
		rememberTitles( [
			{ href: '/zaak/Z2026-000412/rxmission', title: 'Dakkapel' },
		] );
		rememberTitles( [
			{ href: '/zaak/Z2026-000398/rxmission', title: 'Sloop' },
		] );

		expect( recallTitle() ).toBe( 'Dakkapel' );
	} );

	it( 'recalls nothing for a zaak that was not in an overview', () => {
		rememberTitles( [ { href: '/zaak/other/rxmission', title: 'Other' } ] );

		expect( recallTitle() ).toBe( '' );
	} );

	it( 'recalls nothing when the stored value is not readable', () => {
		sessionStorage.setItem( 'owcms:zaak-titles', 'not json' );

		expect( recallTitle() ).toBe( '' );
	} );
} );

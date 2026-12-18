// Checks that the tabs script switches server-rendered tabs with clicks and with the keyboard.

const tab = ( id, selected ) =>
	`<div id="${ id }" role="tab" aria-controls="${ id }-panel" aria-selected="${ selected }" tabindex="${
		selected ? 0 : -1
	}" class="denhaag-tabs__tab"></div>`;

const panel = ( id, selected ) =>
	`<div id="${ id }-panel" role="tabpanel" class="denhaag-tabs__tab-panel"${
		selected ? '' : ' hidden'
	}></div>`;

const renderTabs = () => {
	document.body.innerHTML = `<div class="js-nlds-denhaag-tab-component">
		<div class="denhaag-tabs">
			<div role="tablist">${ tab( 'a', true ) }${ tab( 'b', false ) }</div>
			<div class="denhaag-tabs__tab-indicator"></div>
		</div>
		${ panel( 'a', true ) }${ panel( 'b', false ) }
	</div>`;

	require( './view' );
	document.dispatchEvent( new Event( 'DOMContentLoaded' ) );
};

// jsdom has no ResizeObserver, so this stand-in hands its callback to the tests.
let onResize;
global.ResizeObserver = class {
	constructor( callback ) {
		onResize = callback;
	}

	observe() {}
};

test( 'selects a tab on a click, and on Enter after the arrow keys moved the focus', () => {
	renderTabs();

	const [ first, second ] = document.querySelectorAll( '[role="tab"]' );
	const selected = () =>
		[ ...document.querySelectorAll( '[role="tab"]' ) ]
			.filter(
				( element ) =>
					element.getAttribute( 'aria-selected' ) === 'true' &&
					element.tabIndex === 0 &&
					! document.getElementById( `${ element.id }-panel` ).hidden
			)
			.map( ( element ) => element.id );
	const press = ( key ) =>
		document.activeElement.dispatchEvent(
			new window.KeyboardEvent( 'keydown', { key, bubbles: true } )
		);

	second.click();
	expect( selected() ).toEqual( [ 'b' ] );
	expect( document.activeElement ).toBe( second );
	expect( document.getElementById( 'a-panel' ).hidden ).toBe( true );

	// From the last tab the focus wraps around to the first, without selecting it.
	press( 'ArrowRight' );
	expect( document.activeElement ).toBe( first );
	expect( selected() ).toEqual( [ 'b' ] );

	press( 'Enter' );
	expect( selected() ).toEqual( [ 'a' ] );

	press( 'ArrowLeft' );
	expect( document.activeElement ).toBe( second );
} );

test( 'moves the indicator along when the size of the tabs changes', () => {
	renderTabs();

	const second = document.getElementById( 'b' );
	const indicator = document.querySelector( '.denhaag-tabs__tab-indicator' );
	const indicatorStyle = ( name ) =>
		indicator.style.getPropertyValue(
			`--_denhaag-tabs-tab-indicator-${ name }`
		);

	second.click();
	Object.defineProperty( second, 'offsetLeft', { value: 120 } );
	Object.defineProperty( second, 'offsetWidth', { value: 80 } );
	onResize();

	expect( indicatorStyle( 'inset-inline-start' ) ).toBe( '120px' );
	expect( indicatorStyle( 'size' ) ).toBe( '80px' );
} );

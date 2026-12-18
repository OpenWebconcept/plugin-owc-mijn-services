/**
 * Switches between the tabs of the overview, whose markup the server renders from the NL Design System tab components.
 */
const SELECTED_TAB = 'denhaag-tabs__tab--selected';
const ACTIVE_PANEL = 'denhaag-tabs__tab-panel--active';

const initTabs = ( container ) => {
	const tabs = [ ...container.querySelectorAll( '[role="tab"]' ) ];

	if ( ! tabs.length ) {
		return;
	}

	const indicator = container.querySelector( '.denhaag-tabs__tab-indicator' );
	let current;

	// The indicator is the line under the selected tab, which these two properties place.
	const placeIndicator = () => {
		indicator.style.setProperty(
			'--_denhaag-tabs-tab-indicator-inset-inline-start',
			`${ current.offsetLeft }px`
		);
		indicator.style.setProperty(
			'--_denhaag-tabs-tab-indicator-size',
			`${ current.offsetWidth }px`
		);
	};

	const select = ( selected ) => {
		current = selected;
		tabs.forEach( ( tab ) => {
			const isSelected = tab === selected;
			const panel = document.getElementById(
				tab.getAttribute( 'aria-controls' )
			);

			tab.classList.toggle( SELECTED_TAB, isSelected );
			tab.setAttribute( 'aria-selected', isSelected );
			tab.tabIndex = isSelected ? 0 : -1;
			panel.classList.toggle( ACTIVE_PANEL, isSelected );
			panel.hidden = ! isSelected;
		} );

		placeIndicator();
	};

	tabs.forEach( ( tab ) =>
		tab.addEventListener( 'click', () => {
			select( tab );
			tab.focus();
		} )
	);

	// The arrow keys move the focus along the tabs, and Enter selects the focused one.
	container
		.querySelector( '[role="tablist"]' )
		.addEventListener( 'keydown', ( event ) => {
			const focused = tabs.indexOf(
				container.ownerDocument.activeElement
			);

			if ( event.key === 'ArrowRight' || event.key === 'ArrowLeft' ) {
				const step = event.key === 'ArrowRight' ? 1 : -1;

				event.preventDefault();
				tabs.at( ( focused + step ) % tabs.length ).focus();
			} else if ( event.key === 'Enter' && focused !== -1 ) {
				select( tabs[ focused ] );
			}
		} );

	select(
		tabs.find(
			( tab ) => tab.getAttribute( 'aria-selected' ) === 'true'
		) ?? tabs[ 0 ]
	);

	// Zooming, the window width or a font that loads late can change the size of the tabs, so the indicator follows them, as in Den Haag's own Tabs.
	const resizeObserver = new ResizeObserver( placeIndicator );
	tabs.forEach( ( tab ) => resizeObserver.observe( tab ) );
};

document.addEventListener( 'DOMContentLoaded', () => {
	document
		.querySelectorAll( '.js-nlds-denhaag-tab-component' )
		.forEach( initTabs );
} );

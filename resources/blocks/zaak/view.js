import { createRoot } from '@wordpress/element';
import { datasetToProps } from './../../js/utils/dataset-to-props';
import { recallTitle } from './../../js/utils/zaak-titles';

import { DescriptionList } from './components/DescriptionList';
import { File } from './components/File';
import { Status } from './components/Status';

const LOADED_EVENT = 'owcms:content-loaded';

const components = {
	'.js-nlds-denhaag-description-list-component': DescriptionList,
	'.js-nlds-denhaag-file-component': File,
	'.js-nlds-denhaag-status-component': Status,
};

document.addEventListener( 'DOMContentLoaded', () => {
	mount( document );
	showRememberedTitle();
} );
document.addEventListener( LOADED_EVENT, ( event ) => mount( event.target ) );

const mount = ( container ) => {
	Object.entries( components ).forEach( ( [ selector, Component ] ) => {
		const elements = container.querySelectorAll( selector );

		elements.forEach( ( el ) => {
			const props = datasetToProps( el.dataset );
			const root = createRoot( el );
			root.render( <Component { ...props } /> );
		} );
	} );
};

// Shown above the placeholder until the zaak itself brings its title.
const showRememberedTitle = () => {
	const loader = document.querySelector(
		'.js-owc-mijn-services-loader[data-endpoint$="/zaak"]'
	);
	const title = recallTitle();

	if ( ! loader || ! title ) {
		return;
	}

	const heading = document.createElement( 'h1' );

	heading.className = 'nl-heading nl-heading--level-1';
	heading.textContent = title;
	loader.before( heading );
	loader.addEventListener(
		LOADED_EVENT,
		() => {
			const loadedHeading = loader.querySelector( 'h1' );

			heading.remove();

			// The loader fades the content in, which would make the title blink.
			requestAnimationFrame( () =>
				loadedHeading
					?.getAnimations()
					.forEach( ( animation ) => animation.cancel() )
			);
		},
		{ once: true }
	);
};

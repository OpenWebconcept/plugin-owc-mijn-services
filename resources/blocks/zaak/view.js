import { createRoot } from '@wordpress/element';
import { datasetToProps } from './../../js/utils/dataset-to-props';

import { DescriptionList } from './components/DescriptionList';
import { File } from './components/File';
import { Status } from './components/Status';

const components = {
	'.js-nlds-denhaag-description-list-component': DescriptionList,
	'.js-nlds-denhaag-file-component': File,
	'.js-nlds-denhaag-status-component': Status,
};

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

document.addEventListener( 'DOMContentLoaded', () => mount( document ) );
document.addEventListener( 'owcms:content-loaded', ( event ) =>
	mount( event.target )
);

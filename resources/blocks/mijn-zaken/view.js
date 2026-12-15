import { createRoot } from '@wordpress/element';
import { Tabs } from './components/Tabs';

const EmptyMessage = ( { message } ) => (
	<p className="nl-paragraph owc-zaken-empty">{ message }</p>
);

const renderTabPanel = ( tab ) => {
	if ( tab.html ) {
		return <div dangerouslySetInnerHTML={ { __html: tab.html } } />;
	}

	return <EmptyMessage message={ tab.emptyMessage } />;
};

document.addEventListener( 'DOMContentLoaded', () => {
	const mounts = document.querySelectorAll(
		'.js-nlds-denhaag-tab-component'
	);

	mounts.forEach( ( el ) => {
		const tabData = JSON.parse( el.dataset.tabs ).map( ( tab ) => ( {
			label: tab.label,
			panelContent: renderTabPanel( tab ),
		} ) );

		createRoot( el ).render( <Tabs tabData={ tabData } /> );
	} );
} );

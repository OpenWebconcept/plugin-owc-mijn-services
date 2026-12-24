import { createRoot } from '@wordpress/element';
import { Tabs } from './components/Tabs';
import { CaseCard } from './components/CaseCard';
import { rememberTitles } from './../../js/utils/zaak-titles';

document.addEventListener( 'DOMContentLoaded', () => mount( document ) );
document.addEventListener( 'owcms:content-loaded', ( event ) =>
	mount( event.target )
);

const mount = ( container ) => {
	const mounts = container.querySelectorAll(
		'.js-nlds-denhaag-tab-component'
	);

	mounts.forEach( ( el ) => {
		const tabsEnabled = JSON.parse( el.dataset.tabsEnabled ?? 'true' );
		const root = createRoot( el );

		if ( ! tabsEnabled ) {
			const cards = JSON.parse( el.dataset.cards ?? '[]' );

			rememberTitles( cards );
			root.render( <CardGroup cards={ cards } /> );

			return;
		}

		const tabs = JSON.parse( el.dataset.tabs );
		const tabData = tabs.map( ( tab ) => ( {
			label: tab.label,
			panelContent: renderTabPanel( tab ),
		} ) );

		rememberTitles( tabs.flatMap( ( tab ) => tab.cards ?? [] ) );

		root.render( <Tabs tabData={ tabData } /> );
	} );
};

const CardGroup = ( { cards } ) => (
	<div className="denhaag-card-group">
		{ cards.map( ( card, index ) => (
			<CaseCard key={ index } { ...card } />
		) ) }
	</div>
);

const EmptyMessage = ( { message } ) => (
	<p className="nl-paragraph owc-zaken-empty">{ message }</p>
);

const renderTabPanel = ( tab ) => {
	if ( tab.cards?.length ) {
		return <CardGroup cards={ tab.cards } />;
	}

	if ( tab.html ) {
		return <div dangerouslySetInnerHTML={ { __html: tab.html } } />;
	}

	return <EmptyMessage message={ tab.emptyMessage } />;
};

import { ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

export const ClientSideLoadingToggle = ( {
	clientSideLoading,
	setAttributes,
} ) => (
	<ToggleControl
		label={ __( 'Client-side laden', 'owc-mijn-services' ) }
		help={ __(
			'De pagina wordt direct getoond. De zaken worden daarna met een apart verzoek opgehaald.',
			'owc-mijn-services'
		) }
		checked={ clientSideLoading }
		onChange={ ( value ) => setAttributes( { clientSideLoading: value } ) }
	/>
);

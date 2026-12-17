@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}
@endphp

@if (isset($information_objects) && $information_objects->isNotEmpty())
	@include('partials.nlds.candidate.heading', ['level' => 2, 'text' => __('Documenten', 'owc-mijn-services')])

	@foreach ($information_objects as $document)
		@php
			$object = $document->informatieobject;

			$href = $object->downloadUrl($zaak->getValue('identificatie', ''), $zaak->getValue('supplier', ''));
			$name = $object->getValue('bestandsnaam', '');
			$id = $object->identification();
			$meta = $object->formattedMetaData();
			$extension = $object->formatType();
		@endphp

		@include('partials.components.file', compact('extension', 'href', 'id', 'meta', 'name'))
	@endforeach
@endif

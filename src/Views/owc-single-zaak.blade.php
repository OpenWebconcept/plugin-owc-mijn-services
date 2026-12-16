@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	use AchttienVijftien\Erling\Component;

	// The headings and paragraphs of a zaak are written by hand, with the classes of these two stylesheets.
	Component::style('@nl-design-system-candidate/heading-css');
	Component::style('@nl-design-system-candidate/paragraph-css');
@endphp

@if (isset($zaak) && $zaak instanceof \OWC\ZGW\Entities\Zaak)
	<h1 class="nl-heading nl-heading--level-1">{{ $zaak->title() ?: __('Zaakomschrijving ontbreekt', 'owc-mijn-services') }}</h1>

	@include('partials.owc-single-zaak-details', ['zaak' => $zaak])

	@include('partials.owc-single-zaak-documents', [
		'zaak' => $zaak,
		'information_objects' => $information_objects,
	])

	@include('partials.owc-single-zaak-status', [
		'zaak' => $zaak,
		'steps' => $steps,
		'hideStatusStepsWithoutDate' => $hide_status_steps_without_date ?? false,
		'hideVolgnummers' => $hide_volgnummers ?? false,
	])

	@include('partials.owc-single-zaak-result', [
		'zaak' => $zaak,
		'endDate' => $endDate ?? null,
	])

	@include('partials.owc-single-zaak-original-application', [
		'zaak' => $zaak,
		'confidential_information_objects' => $confidential_information_objects,
	])
@else
	<h1>{{ __('Zaak niet gevonden.', 'owc-mijn-services') }}</h1>
@endif

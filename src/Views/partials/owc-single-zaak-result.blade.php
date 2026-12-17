@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$result = $zaak->result();
	$endDate = $endDate ?? null;
@endphp

@if (isset($endDate))
	@include('partials.nlds.candidate.heading', ['level' => 2, 'text' => __('Zaak resultaat', 'owc-mijn-services')])
	@include('partials.nlds.candidate.paragraph', ['text' => $result])
@endif

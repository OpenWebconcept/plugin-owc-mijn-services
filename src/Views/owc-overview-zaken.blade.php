@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$show_tabs = $show_tabs ?? true;
	$all_zaken = $all_zaken ?? [];

	// The cards are rendered here, and the tabs script puts that HTML in its panels.
	$card_group = fn(array $cards) => $cards ? $this->runChild('partials.nlds.denhaag.card-group', ['cards' => $cards]) : '';

	$tabs = [
	    [
	        'label' => __('Lopende zaken', 'owc-mijn-services'),
	        'html' => $card_group($current_zaken),
	        'emptyMessage' => __('U heeft op dit moment geen lopende zaken.', 'owc-mijn-services'),
	    ],
	    [
	        'label' => __('Afgeronde zaken', 'owc-mijn-services'),
	        'html' => $card_group($completed_zaken),
	        'emptyMessage' => __('U heeft nog geen afgeronde zaken.', 'owc-mijn-services'),
	    ],
	];
@endphp

@if ($show_tabs)
	<div class="js-nlds-denhaag-tab-component" data-tabs='@json($tabs)'></div>
@else
	@include('partials.nlds.denhaag.card-group', ['cards' => $all_zaken])
@endif

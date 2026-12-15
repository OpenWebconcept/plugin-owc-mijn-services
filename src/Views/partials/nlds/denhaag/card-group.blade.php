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

	$cards ??= [];

	// The card group is a package of css only, so its markup is written here and Erling adds the stylesheet.
	Component::style('@gemeente-denhaag/card-group');
@endphp

<div class="denhaag-card-group">
	@foreach ($cards as $card)
		@include('partials.nlds.denhaag.card', $card)
	@endforeach
</div>

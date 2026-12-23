@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$messages = [
	    0 => __('We halen uw gegevens op.', 'owc-mijn-services'),
	    5 => __('Dit duurt iets langer dan normaal. Een moment geduld.', 'owc-mijn-services'),
	    15 => __('We zijn nog bezig. U hoeft de pagina niet te verversen.', 'owc-mijn-services'),
	];
@endphp

<div class="owc-mijn-services owc-async-block js-owc-async-block" data-endpoint="{{ $endpoint }}" data-body="{{ wp_json_encode($body) }}">
	<div class="owc-async-block__state owc-async-block__loading" data-state="loading" hidden>
		<span class="owc-async-block__spinner" aria-hidden="true"></span>
		<div class="owc-async-block__messages" role="status">
			@foreach ($messages as $seconds => $message)
				<p class="nl-paragraph owc-async-block__text owc-async-block__message" data-after="{{ $seconds }}" @if ($seconds > 0) hidden @endif>{{ $message }}</p>
			@endforeach
		</div>
	</div>
	<div class="owc-async-block__state owc-async-block__error" data-state="error" role="alert" hidden>
		<p class="nl-paragraph owc-async-block__text">{{ __('Uw gegevens konden niet worden opgehaald.', 'owc-mijn-services') }}</p>
		<div class="wp-block-button">
			<button class="wp-block-button__link wp-element-button" type="button">{{ __('Opnieuw proberen', 'owc-mijn-services') }}</button>
		</div>
	</div>
	<div class="owc-async-block__state" data-state="expired" role="alert" hidden>
		<p class="nl-paragraph owc-async-block__text">{{ __('Uw sessie is verlopen.', 'owc-mijn-services') }} <a href="">{{ __('Log opnieuw in', 'owc-mijn-services') }}</a></p>
	</div>
	<noscript>
		<p class="nl-paragraph owc-async-block__text">{{ __('Schakel JavaScript in om uw gegevens te bekijken.', 'owc-mijn-services') }}</p>
	</noscript>
</div>

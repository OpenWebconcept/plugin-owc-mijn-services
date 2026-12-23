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

<div class="owc-mijn-services-loader js-owc-mijn-services-loader" data-endpoint="{{ $endpoint }}" data-body="{{ wp_json_encode($body) }}">
	<div class="owc-mijn-services-loader__state owc-mijn-services-loader__state--loading" data-state="loading" hidden>
		<span class="owc-mijn-services-loader__spinner" aria-hidden="true"></span>
		<div class="owc-mijn-services-loader__messages" role="status">
			@foreach ($messages as $seconds => $message)
				<p class="nl-paragraph owc-mijn-services-loader__text owc-mijn-services-loader__message" data-after-seconds="{{ $seconds }}" @if ($seconds > 0) hidden @endif>{{ $message }}</p>
			@endforeach
		</div>
	</div>
	<div class="owc-mijn-services-loader__state owc-mijn-services-loader__state--error" data-state="error" role="alert" hidden>
		<p class="nl-paragraph owc-mijn-services-loader__text">{{ __('Uw gegevens konden niet worden opgehaald.', 'owc-mijn-services') }}</p>
		<div class="wp-block-button owc-mijn-services-loader__button">
			<button class="wp-block-button__link wp-element-button js-owc-mijn-services-loader-retry" type="button">{{ __('Opnieuw proberen', 'owc-mijn-services') }}</button>
		</div>
	</div>
	<div class="owc-mijn-services-loader__state owc-mijn-services-loader__state--expired" data-state="expired" role="alert" hidden>
		<p class="nl-paragraph owc-mijn-services-loader__text">{{ __('Uw sessie is verlopen.', 'owc-mijn-services') }} <a class="owc-mijn-services-loader__link" href="">{{ __('Herlaad de pagina', 'owc-mijn-services') }}</a></p>
	</div>
	<noscript>
		<p class="nl-paragraph owc-mijn-services-loader__text">{{ __('Schakel JavaScript in om uw gegevens te bekijken.', 'owc-mijn-services') }}</p>
	</noscript>
</div>

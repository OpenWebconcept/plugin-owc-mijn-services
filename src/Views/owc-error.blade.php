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

	$header_text = $header_text ?? __('Mijn zaken', 'owc-mijn-services');
	$message = $message ?? __('Er is een onbekende fout opgetreden. Probeer het later opnieuw.', 'owc-mijn-services');
@endphp

@if (isset($message))
	<div class="owc-mijn-services owc-error">
		@php
			Component::render('@gemeente-denhaag/alert/Alert', [
				'variant' => Component::enum(['error', 'info'], $variant ?? 'error'),
				'title' => fn() => $header_text,
				'text' => fn() => $message,
			]);
		@endphp
	</div>
@endif

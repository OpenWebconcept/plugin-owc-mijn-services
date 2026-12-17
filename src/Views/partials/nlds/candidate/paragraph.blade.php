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

	$text ??= '';

	Component::render('@nl-design-system-candidate/paragraph-react/Paragraph', [
		'children' => fn() => $text,
	]);
@endphp

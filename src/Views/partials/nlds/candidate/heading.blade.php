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

	Component::render('@nl-design-system-candidate/heading-react/Heading', [
		'level' => Component::enum([2, 1, 3, 4, 5, 6], $level ?? 2),
		'children' => fn() => $text,
	]);
@endphp

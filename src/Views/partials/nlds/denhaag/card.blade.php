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

	$title = ($title ?? '') ?: __('Zaakomschrijving ontbreekt', 'owc-mijn-services');
	$subTitle ??= '';
	$context ??= '';
	$href ??= '';

	Component::render('@gemeente-denhaag/card/CaseCard', [
		'title' => fn() => $title,
		'subTitle' => fn() => $subTitle,
		'context' => fn() => $context,
		'href' => fn() => esc_url_raw($href),
	]);
@endphp

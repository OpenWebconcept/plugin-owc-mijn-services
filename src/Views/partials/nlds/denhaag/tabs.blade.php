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

	// The build compiles the number of tabs into the part, so there are always two.
	[$first, $second] = array_values($tabs);

	$panel = function (array $tab): void {
		if (($tab['html'] ?? '') !== '') {
			// The view that made the tabs has rendered and escaped this markup.
			echo $tab['html'];
			return;
		}

		Component::render('@nl-design-system-candidate/paragraph-react/Paragraph', [
			'className' => 'owc-zaken-empty',
			'children' => fn() => $tab['emptyMessage'] ?? '',
		]);
	};

	Component::render('@gemeente-denhaag/tab/Tabs', [
		'tabData' => [
			['label' => fn() => $first['label'], 'panelContent' => Component::slot(fn() => $panel($first))],
			['label' => fn() => $second['label'], 'panelContent' => Component::slot(fn() => $panel($second))],
		],
	]);
@endphp

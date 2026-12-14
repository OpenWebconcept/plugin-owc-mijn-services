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

	$items ??= [];

	Component::render('@gemeente-denhaag/descriptionlist/DescriptionListContainer', [
		'children' => ['@gemeente-denhaag/descriptionlist/DescriptionListBase', [], Component::slot(function () use ($items) {
			foreach ($items as $item) {
				Component::render('@gemeente-denhaag/descriptionlist/DescriptionListItem', [
					'children' => [
						['@gemeente-denhaag/descriptionlist/DescriptionListTitle', [], fn() => $item['title']],
						['@gemeente-denhaag/descriptionlist/DescriptionListDetail', [], fn() => $item['detail']],
					],
				]);
			}
		})],
	]);
@endphp

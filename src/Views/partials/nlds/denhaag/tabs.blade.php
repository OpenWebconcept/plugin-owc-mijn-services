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

	// A tab and its panel refer to each other by id, which has to stay unique when a page holds several sets of tabs.
	$tabs = array_map(fn(array $tab) => $tab + ['id' => wp_unique_id('owc-tab-')], array_values($tabs ?? []));
@endphp

{{-- The script of the block switches between the tabs inside this element. --}}
<div class="js-nlds-denhaag-tab-component">
	@php
		Component::render('@gemeente-denhaag/tab/TabsContainer', [
			'children' => [
				['@gemeente-denhaag/tab/TabList', ['tabIndex' => -1], Component::slot(function () use ($tabs) {
					foreach ($tabs as $index => $tab) {
						Component::render('@gemeente-denhaag/tab/Tab', [
							'id' => fn() => $tab['id'],
							'aria-controls' => fn() => "{$tab['id']}-panel",
							...Component::when($index === 0, ['selected' => true, 'tabIndex' => 0], ['selected' => false, 'tabIndex' => -1]),
							'children' => ['@gemeente-denhaag/tab/TabText', [], fn() => $tab['label']],
						]);
					}
				})],
				// The script sets the place and size of the indicator once it can measure the selected tab.
				['@gemeente-denhaag/tab/TabIndicator', ['style' => ['--_denhaag-tabs-tab-indicator-inset-inline-start' => '0px', '--_denhaag-tabs-tab-indicator-size' => '0px']]],
			],
		]);

		foreach ($tabs as $index => $tab) {
			Component::render('@gemeente-denhaag/tab/TabPanel', [
				'id' => fn() => "{$tab['id']}-panel",
				'aria-labelledby' => fn() => $tab['id'],
				'tabIndex' => 0,
				...Component::when($index === 0, ['selected' => true, 'hidden' => false], ['selected' => false, 'hidden' => true]),
				'children' => Component::slot(function () use ($tab) {
					if (($tab['html'] ?? '') !== '') {
						// The view that made the tabs has rendered and escaped this markup.
						echo $tab['html'];
						return;
					}

					Component::render('@nl-design-system-candidate/paragraph-react/Paragraph', [
						'className' => 'owc-zaken-empty',
						'children' => fn() => $tab['emptyMessage'] ?? '',
					]);
				}),
			]);
		}
	@endphp
</div>
